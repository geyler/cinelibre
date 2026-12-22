(function (wp) {
	var __ = wp.i18n.__;
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var MediaUpload = wp.blockEditor.MediaUpload;
	var MediaUploadCheck = wp.blockEditor.MediaUploadCheck;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var Button = wp.components.Button;
	var Spinner = wp.components.Spinner;
	var apiFetch = wp.apiFetch;
	var PLACEHOLDER_ACTOR = (window.cinelibreCastConfig && window.cinelibreCastConfig.placeholderActor) || '';

	function extractThumb(post) {
		try {
			var media = post._embedded && post._embedded['wp:featuredmedia'] && post._embedded['wp:featuredmedia'][0];
			if (media) {
				if (media.media_details && media.media_details.sizes && media.media_details.sizes.thumbnail) {
					return media.media_details.sizes.thumbnail.source_url;
				}
				return media.source_url || '';
			}
		} catch (e) {}
		return '';
	}

	function decodeTitle(html) {
		var div = document.createElement('div');
		div.innerHTML = html || '';
		return (div.textContent || div.innerText || '').trim();
	}

	function normName(s) {
		return (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/\s+/g, ' ').trim();
	}

	registerBlockType('orbital/cast', {
		title: __('Reparto (Actores)', 'hostinger-affiliate-theme'),
		description: __('Busca, pega en lote o crea actores con foto redonda, personaje y protagonistas.', 'hostinger-affiliate-theme'),
		icon: 'groups',
		category: 'orbital',
		attributes: {
			title: { type: 'string', default: 'Reparto' },
			members: { type: 'array', default: [] }
		},

		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var isSelected = props.isSelected;
			var members = attributes.members || [];

			var queryState = useState('');
			var searchQuery = queryState[0];
			var setSearchQuery = queryState[1];

			var resultsState = useState([]);
			var searchResults = resultsState[0];
			var setSearchResults = resultsState[1];

			var loadingState = useState(false);
			var loadingSearch = loadingState[0];
			var setLoadingSearch = loadingState[1];

			var createOpenState = useState(false);
			var createOpen = createOpenState[0];
			var setCreateOpen = createOpenState[1];

			var pasteOpenState = useState(false);
			var pasteOpen = pasteOpenState[0];
			var setPasteOpen = pasteOpenState[1];

			var pasteTextState = useState('');
			var pasteText = pasteTextState[0];
			var setPasteText = pasteTextState[1];

			var bulkBusyState = useState(false);
			var bulkBusy = bulkBusyState[0];
			var setBulkBusy = bulkBusyState[1];

			var bulkStatusState = useState('');
			var bulkStatus = bulkStatusState[0];
			var setBulkStatus = bulkStatusState[1];

			var newNameState = useState('');
			var newName = newNameState[0];
			var setNewName = newNameState[1];

			var newPhotoState = useState({ id: 0, url: '' });
			var newPhoto = newPhotoState[0];
			var setNewPhoto = newPhotoState[1];

			var creatingState = useState(false);
			var isCreating = creatingState[0];
			var setIsCreating = creatingState[1];

			var errorState = useState('');
			var errorMsg = errorState[0];
			var setErrorMsg = errorState[1];

			// Auto-hydrate any members missing name/avatar/status (including draft actors)
			var hydratedMapState = useState({});
			var hydratedMap = hydratedMapState[0];
			var setHydratedMap = hydratedMapState[1];

			useEffect(function () {
				var missingIds = members
					.filter(function (m) { return m && m.id && (!m.name || !hydratedMap[m.id]); })
					.map(function (m) { return m.id; });
				if (!missingIds.length) return;

				var active = true;
				apiFetch({
					path: '/cinelibre/v1/actors/hydrate?ids=' + missingIds.join(',')
				}).then(function (res) {
					if (!active || !res || !res.actors) return;
					setHydratedMap(function (prev) {
						return Object.assign({}, prev, res.actors);
					});
					// Persist real names into attributes if any member lacked a stored name
					var needsPatch = members.some(function (m) {
						return m && m.id && !m.name && res.actors[m.id] && res.actors[m.id].name;
					});
					if (needsPatch) {
						var patched = members.map(function (m) {
							var info = res.actors[m.id];
							if (!info) return m;
							return Object.assign({}, m, {
								name: m.name || info.name,
								avatar: m.avatar || info.avatar || ''
							});
						});
						setAttributes({ members: patched });
					}
				}).catch(function () {});

				return function () { active = false; };
			}, [members.length]);

			useEffect(function () {
				var active = true;
				var timer = setTimeout(function () {
					if (!isSelected && members.length > 0) return;
					setLoadingSearch(true);
					var path = '/wp/v2/actor?_embed&per_page=8&status=publish,draft,pending' + (searchQuery ? '&search=' + encodeURIComponent(searchQuery) : '');
					apiFetch({ path: path }).then(function (posts) {
						if (!active) return;
						setSearchResults(Array.isArray(posts) ? posts : []);
						setLoadingSearch(false);
					}).catch(function () {
						if (!active) return;
						setSearchResults([]);
						setLoadingSearch(false);
					});
				}, 250);

				return function () {
					active = false;
					clearTimeout(timer);
				};
			}, [searchQuery, isSelected]);

			function isAlreadyAdded(id) {
				return members.some(function (m) { return m.id === id; });
			}

			function addActor(actorObj) {
				if (isAlreadyAdded(actorObj.id)) return;
				var next = members.concat([{
					id: actorObj.id,
					name: actorObj.name,
					avatar: actorObj.avatar || '',
					isLead: false,
					role: actorObj.role || ''
				}]);
				setAttributes({ members: next });
			}

			function updateRole(index, val) {
				var copy = members.slice();
				copy[index] = Object.assign({}, copy[index], { role: val });
				setAttributes({ members: copy });
			}

			function updateActorPhoto(index, img) {
				var member = members[index];
				if (!member || !member.id || !img || !img.id) return;

				// Optimistic UI update
				var copy = members.slice();
				copy[index] = Object.assign({}, member, { avatar: img.url });
				setAttributes({ members: copy });

				// Persist featured_media on the Actor CPT
				apiFetch({
					path: '/wp/v2/actor/' + member.id,
					method: 'POST',
					data: { featured_media: img.id }
				}).catch(function () {});
			}

			function toggleLead(index) {
				var copy = members.slice();
				copy[index] = Object.assign({}, copy[index], { isLead: !copy[index].isLead });
				setAttributes({ members: copy });
			}

			function moveMember(index, dir) {
				var next = index + dir;
				if (next < 0 || next >= members.length) return;
				var copy = members.slice();
				var temp = copy[index];
				copy[index] = copy[next];
				copy[next] = temp;
				setAttributes({ members: copy });
			}

			function removeMember(index) {
				var copy = members.slice();
				copy.splice(index, 1);
				setAttributes({ members: copy });
			}

			function handleCreateActor() {
				var trimmed = newName.trim();
				if (!trimmed) {
					setErrorMsg(__('Escribe el nombre del actor.', 'hostinger-affiliate-theme'));
					return;
				}
				setErrorMsg('');
				setIsCreating(true);

				var payload = {
					title: trimmed,
					status: 'publish'
				};
				if (newPhoto.id) {
					payload.featured_media = newPhoto.id;
				}

				apiFetch({
					path: '/wp/v2/actor',
					method: 'POST',
					data: payload
				}).then(function (created) {
					addActor({
						id: created.id,
						name: trimmed,
						avatar: newPhoto.url || ''
					});
					setNewName('');
					setNewPhoto({ id: 0, url: '' });
					setCreateOpen(false);
					setIsCreating(false);
				}).catch(function () {
					setErrorMsg(__('No se pudo crear el actor. Verifica permisos.', 'hostinger-affiliate-theme'));
					setIsCreating(false);
				});
			}

			// Bulk paste: "Actor| Personaje" (finds existing actor or creates new without photo)
			function handleBulkPaste() {
				var lines = pasteText.split(/\r?\n/).map(function (l) { return l.trim(); }).filter(Boolean);
				if (!lines.length) return;

				setBulkBusy(true);
				setBulkStatus(__('Procesando reparto...', 'hostinger-affiliate-theme'));

				var currentList = members.slice();
				var chain = Promise.resolve();

				lines.forEach(function (line, i) {
					chain = chain.then(function () {
						var sep = line.indexOf('|') !== -1 ? '|' : (line.indexOf(':') !== -1 ? ':' : '');
						var actorName = sep ? line.slice(0, line.indexOf(sep)).trim() : line;
						var roleName = sep ? line.slice(line.indexOf(sep) + 1).trim() : '';
						if (!actorName) return;

						setBulkStatus(__('Procesando ' + (i + 1) + ' de ' + lines.length + ': ' + actorName, 'hostinger-affiliate-theme'));

						return apiFetch({
							path: '/wp/v2/actor?_embed&per_page=10&search=' + encodeURIComponent(actorName)
						}).then(function (found) {
							var targetNorm = normName(actorName);
							var exact = null;
							if (Array.isArray(found)) {
								for (var j = 0; j < found.length; j++) {
									if (normName(decodeTitle(found[j].title && found[j].title.rendered)) === targetNorm) {
										exact = found[j];
										break;
									}
								}
							}

							if (exact) {
								var existsIdx = -1;
								for (var k = 0; k < currentList.length; k++) {
									if (currentList[k].id === exact.id) {
										existsIdx = k;
										break;
									}
								}
								if (existsIdx === -1) {
									currentList.push({
										id: exact.id,
										name: decodeTitle(exact.title && exact.title.rendered),
										avatar: extractThumb(exact),
										isLead: false,
										role: roleName
									});
								} else if (roleName) {
									currentList[existsIdx] = Object.assign({}, currentList[existsIdx], { role: roleName });
								}
								return;
							}

							// Not found -> create new Actor CPT without photo
							return apiFetch({
								path: '/wp/v2/actor',
								method: 'POST',
								data: {
									title: actorName,
									status: 'publish'
								}
							}).then(function (created) {
								currentList.push({
									id: created.id,
									name: actorName,
									avatar: '',
									isLead: false,
									role: roleName
								});
							});
						}).catch(function () {});
					});
				});

				chain.then(function () {
					setAttributes({ members: currentList });
					setPasteText('');
					setPasteOpen(false);
					setBulkBusy(false);
					setBulkStatus('');
				});
			}

			var inspector = el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __('Configuración del Reparto', 'hostinger-affiliate-theme'), initialOpen: true },
					el(TextControl, {
						label: __('Título de la sección', 'hostinger-affiliate-theme'),
						value: attributes.title,
						onChange: function (val) { setAttributes({ title: val }); }
					})
				)
			);

			return el(
				Fragment,
				null,
				inspector,
				el(
					'div',
					{ className: 'cl-cast-editor-wrap' },

					attributes.title && el('h3', { className: 'cl-cast-editor-title' }, attributes.title),

					members.length > 0 && el(
						'div',
						{ className: 'cl-cast-grid cl-cast-grid--editor' },
						members.map(function (m, idx) {
							var avatarNode = el(
								'span',
								{ className: 'cl-cast-ring' + (m.isLead ? ' cl-cast-ring--lead' : '') },
								el(
									'span',
									{ className: 'cl-cast-avatar-inner' },
									m.avatar
										? el('img', { src: m.avatar, alt: m.name || '', className: 'cl-cast-avatar-img' })
										: el('span', { className: 'cl-cast-avatar-fallback' }, (m.name || '?').charAt(0).toUpperCase())
								)
							);

							var info = hydratedMap[m.id] || {};
							var displayName = m.name || info.name || ('Actor #' + m.id);
							var displayAvatar = m.avatar || info.avatar || PLACEHOLDER_ACTOR;
							var isDraft = info.status && info.status !== 'publish';

							return el(
								'div',
								{ key: m.id || idx, className: 'cl-cast-card' + (m.isLead ? ' is-lead' : '') },
								isSelected
									? el(MediaUploadCheck, null, el(MediaUpload, {
										onSelect: function (img) { updateActorPhoto(idx, img); },
										allowedTypes: ['image'],
										render: function (obj) {
											return el(
												'button',
												{
													type: 'button',
													className: 'cl-cast-avatar-btn',
													title: __('Clic para subir o cambiar la foto del actor', 'hostinger-affiliate-theme'),
													onClick: obj.open
												},
												displayAvatar
													? el('span', { className: 'cl-cast-ring' + (m.isLead ? ' cl-cast-ring--lead' : '') },
														el('span', { className: 'cl-cast-avatar-inner' },
															el('img', { src: displayAvatar, alt: displayName, className: 'cl-cast-avatar-img' })
														)
													)
													: avatarNode,
												el('span', { className: 'cl-cast-avatar-edit-badge' }, (m.avatar || info.avatar) ? '✎' : '+ Foto')
											);
										}
									}))
									: (displayAvatar
										? el('span', { className: 'cl-cast-ring' + (m.isLead ? ' cl-cast-ring--lead' : '') },
											el('span', { className: 'cl-cast-avatar-inner' },
												el('img', { src: displayAvatar, alt: displayName, className: 'cl-cast-avatar-img' })
											)
										)
										: avatarNode),
								el('span', { className: 'cl-cast-name' }, displayName),
								isDraft && el('span', {
									style: {
										display: 'inline-block', marginTop: '2px', padding: '1px 6px',
										borderRadius: '999px', fontSize: '9.5px', fontWeight: 700,
										background: '#fef3c7', color: '#92400e'
									}
								}, __('Borrador', 'hostinger-affiliate-theme')),
								!isSelected && m.role && el('span', { className: 'cl-cast-role' }, m.role),
								isSelected && el('input', {
									type: 'text',
									className: 'cl-cast-role-input',
									value: m.role || '',
									placeholder: __('Personaje...', 'hostinger-affiliate-theme'),
									onChange: function (e) { updateRole(idx, e.target.value); }
								}),
								m.isLead && el('span', { className: 'cl-cast-lead-badge' }, __('Protagonista', 'hostinger-affiliate-theme')),
								isSelected && el(
									'div',
									{ className: 'cl-cast-item-actions' },
									el(Button, {
										isSmall: true,
										variant: m.isLead ? 'primary' : 'secondary',
										label: __('Marcar como protagonista', 'hostinger-affiliate-theme'),
										onClick: function () { toggleLead(idx); }
									}, '★'),
									el(Button, {
										isSmall: true,
										variant: 'secondary',
										disabled: idx === 0,
										onClick: function () { moveMember(idx, -1); }
									}, '←'),
									el(Button, {
										isSmall: true,
										variant: 'secondary',
										disabled: idx === members.length - 1,
										onClick: function () { moveMember(idx, 1); }
									}, '→'),
									el(Button, {
										isSmall: true,
										isDestructive: true,
										onClick: function () { removeMember(idx); }
									}, '×')
								)
							);
						})
					),

					(isSelected || members.length === 0) && el(
						'div',
						{ className: 'cl-cast-picker' },
						el(
							'div',
							{ className: 'cl-cast-picker-top' },
							el('input', {
								type: 'search',
								className: 'cl-cast-search-input',
								value: searchQuery,
								placeholder: __('Buscar actor existente por nombre...', 'hostinger-affiliate-theme'),
								onChange: function (e) { setSearchQuery(e.target.value); }
							}),
							el(
								Button,
								{
									variant: pasteOpen ? 'secondary' : 'secondary',
									onClick: function () {
										setPasteOpen(!pasteOpen);
										if (!pasteOpen) setCreateOpen(false);
									}
								},
								pasteOpen ? __('Cerrar pegado', 'hostinger-affiliate-theme') : __('Pegar reparto (Actor| Personaje)', 'hostinger-affiliate-theme')
							),
							el(
								Button,
								{
									variant: createOpen ? 'secondary' : 'primary',
									onClick: function () {
										setCreateOpen(!createOpen);
										if (!createOpen) {
											setPasteOpen(false);
											if (searchQuery && !newName) setNewName(searchQuery);
										}
									}
								},
								createOpen ? __('Cancelar', 'hostinger-affiliate-theme') : __('+ Crear actor', 'hostinger-affiliate-theme')
							)
						),

						pasteOpen && el(
							'div',
							{ className: 'cl-cast-create-box' },
							el('strong', { style: { display: 'block', marginBottom: '6px' } }, __('Pegar lista de actores (Nombre real| Personaje)', 'hostinger-affiliate-theme')),
							el('textarea', {
								rows: 5,
								className: 'cl-cast-paste-textarea',
								value: pasteText,
								placeholder: 'Seohyun| Jung Ji-woo\nLee Jun-young| Jung Ji-hoo\nLee El| Hye-mi',
								onChange: function (e) { setPasteText(e.target.value); }
							}),
							el(
								'div',
								{ style: { display: 'flex', alignItems: 'center', gap: '10px', marginTop: '8px' } },
								el(
									Button,
									{
										variant: 'primary',
										isSmall: true,
										isBusy: bulkBusy,
										disabled: bulkBusy,
										onClick: handleBulkPaste
									},
									__('Procesar y agregar reparto', 'hostinger-affiliate-theme')
								),
								bulkStatus && el('span', { style: { fontSize: '12px', color: '#475569' } }, bulkStatus)
							)
						),

						createOpen && el(
							'div',
							{ className: 'cl-cast-create-box' },
							el('strong', { style: { display: 'block', marginBottom: '8px' } }, __('Crear nuevo perfil de actor', 'hostinger-affiliate-theme')),
							el(
								'div',
								{ className: 'cl-cast-create-row' },
								el(
									MediaUploadCheck,
									null,
									el(MediaUpload, {
										onSelect: function (img) { setNewPhoto({ id: img.id, url: img.url }); },
										allowedTypes: ['image'],
										value: newPhoto.id,
										render: function (obj) {
											return el(
												'button',
												{ type: 'button', className: 'cl-cast-photo-picker', onClick: obj.open },
												newPhoto.url
													? el('img', { src: newPhoto.url, alt: '' })
													: el('span', null, '+ Foto')
											);
										}
									})
								),
								el('input', {
									type: 'text',
									className: 'cl-cast-create-input',
									value: newName,
									placeholder: __('Nombre completo del actor...', 'hostinger-affiliate-theme'),
									onChange: function (e) { setNewName(e.target.value); }
								}),
								el(
									Button,
									{
										variant: 'primary',
										isBusy: isCreating,
										disabled: isCreating,
										onClick: handleCreateActor
									},
									__('Crear y agregar', 'hostinger-affiliate-theme')
								)
							),
							errorMsg && el('p', { style: { color: '#dc2626', fontSize: '12px', margin: '6px 0 0' } }, errorMsg)
						),

						el(
							'div',
							{ className: 'cl-cast-results' },
							loadingSearch && el(Spinner, null),
							!loadingSearch && searchResults.length === 0 && el(
								'p',
								{ className: 'cl-cast-empty-hint' },
								__('No se encontraron actores con ese nombre. Pulsa "+ Crear actor" o "Pegar reparto".', 'hostinger-affiliate-theme')
							),
							!loadingSearch && searchResults.map(function (actor) {
								var thumb = extractThumb(actor);
								var name = decodeTitle(actor.title && actor.title.rendered);
								var added = isAlreadyAdded(actor.id);
								return el(
									'button',
									{
										key: actor.id,
										type: 'button',
										className: 'cl-cast-result-pill' + (added ? ' is-added' : ''),
										disabled: added,
										onClick: function () { addActor({ id: actor.id, name: name, avatar: thumb }); }
									},
									thumb
										? el('img', { src: thumb, alt: name })
										: el('span', { className: 'cl-cast-mini-fallback' }, name.charAt(0).toUpperCase()),
									el('span', null, name),
									el('span', { className: 'cl-cast-result-plus' }, added ? '✓' : '+')
								);
							})
						)
					)
				)
			);
		},

		save: function () {
			return null;
		}
	});
})(window.wp);
