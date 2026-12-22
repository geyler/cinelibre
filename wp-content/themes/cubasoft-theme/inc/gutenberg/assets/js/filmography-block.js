(function (wp) {
	var __ = wp.i18n.__;
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var RichText = wp.blockEditor.RichText;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var Button = wp.components.Button;
	var Spinner = wp.components.Spinner;
	var apiFetch = wp.apiFetch;

	var PLACEHOLDER = (window.cinelibreFilmographyConfig && window.cinelibreFilmographyConfig.placeholderPoster) || '';

	function parseFilmographyLine(line) {
		var clean = (line || '').replace(/^[\s•\-\*]+/, '').trim();
		if (!clean) return null;

		var year = '';
		var title = '';
		var role = '';

		// Format 1: "En 2015, To Give a Dream."
		var mEn = clean.match(/^En\s+((?:19|20)\d{2})\s*[,:\-]\s*(.+?)\.?$/i);
		if (mEn) {
			year = mEn[1];
			title = mEn[2].trim();
			return { title: title, year: year, role: '' };
		}

		// Format 2: Pipe separated -> "2015 | Title | Role" OR "Title | 2015 | Role"
		if (clean.indexOf('|') !== -1) {
			var parts = clean.split('|').map(function (s) { return s.trim(); }).filter(Boolean);
			if (parts.length >= 2 && /^(19|20)\d{2}$/.test(parts[0])) {
				year = parts[0];
				title = parts[1];
				role = parts[2] || '';
			} else {
				title = parts[0] || '';
				if (parts[1] && /^(19|20)\d{2}$/.test(parts[1])) {
					year = parts[1];
					role = parts[2] || '';
				} else {
					role = parts[1] || '';
					year = parts[2] || '';
				}
			}
			return title ? { title: title, year: year, role: role } : null;
		}

		// Format 3: "2015 - Title" or "Title (2015)"
		var mLeadYear = clean.match(/^((?:19|20)\d{2})\s*[,:\-–]\s*(.+?)\.?$/);
		if (mLeadYear) {
			return { title: mLeadYear[2].trim(), year: mLeadYear[1], role: '' };
		}
		var mParenYear = clean.match(/^(.+?)\s*\(((?:19|20)\d{2})\)\.?$/);
		if (mParenYear) {
			return { title: mParenYear[1].trim(), year: mParenYear[2], role: '' };
		}

		return { title: clean.replace(/\.$/, ''), year: '', role: '' };
	}

	registerBlockType('orbital/filmography', {
		title: __('Filmografía (Cluster Series/Películas)', 'hostinger-affiliate-theme'),
		description: __('Enlaza series o películas existentes con buscador inteligente anti-duplicados y crea borradores automáticamente para las que falten.', 'hostinger-affiliate-theme'),
		icon: 'video-alt3',
		category: 'orbital',
		attributes: {
			title: { type: 'string', default: 'Películas' },
			mediaType: { type: 'string', default: 'pelicula' },
			items: { type: 'array', default: [] }
		},

		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var items = Array.isArray(attributes.items) ? attributes.items : [];
			var mediaType = attributes.mediaType || 'pelicula';

			var queryState = useState('');
			var query = queryState[0];
			var setQuery = queryState[1];

			var resultsState = useState([]);
			var results = resultsState[0];
			var setResults = resultsState[1];

			var loadingState = useState(false);
			var loading = loadingState[0];
			var setLoading = loadingState[1];

			var pasteOpenState = useState(false);
			var pasteOpen = pasteOpenState[0];
			var setPasteOpen = pasteOpenState[1];

			var pasteTextState = useState('');
			var pasteText = pasteTextState[0];
			var setPasteText = pasteTextState[1];

			var statusMsgState = useState('');
			var statusMsg = statusMsgState[0];
			var setStatusMsg = statusMsgState[1];

			var busyState = useState(false);
			var busy = busyState[0];
			var setBusy = busyState[1];

			useEffect(function () {
				var active = true;
				var timer = setTimeout(function () {
					if (!query.trim()) {
						setResults([]);
						return;
					}
					setLoading(true);
					apiFetch({
						path: '/cinelibre/v1/filmography/search?type=' + encodeURIComponent(mediaType) + '&q=' + encodeURIComponent(query.trim())
					}).then(function (res) {
						if (!active) return;
						setResults((res && res.results) || []);
						setLoading(false);
					}).catch(function () {
						if (!active) return;
						setLoading(false);
					});
				}, 250);

				return function () {
					active = false;
					clearTimeout(timer);
				};
			}, [query, mediaType]);

			function addItemObj(obj, year, role) {
				var exists = items.some(function (it) { return Number(it.id) === Number(obj.id); });
				if (exists) {
					setStatusMsg('"' + obj.title + '" ya está en esta lista.');
					return;
				}
				var next = items.concat([{
					id: obj.id,
					title: obj.title,
					thumb: obj.thumb || PLACEHOLDER,
					status: obj.status || 'draft',
					edit_url: obj.edit_url || '',
					year: year || '',
					role: role || ''
				}]);
				setAttributes({ items: next });
				setQuery('');
				setResults([]);
			}

			function handleCreateOrResolveSingle() {
				var clean = query.trim();
				if (!clean) return;
				setBusy(true);
				setStatusMsg('');
				apiFetch({
					path: '/cinelibre/v1/filmography/resolve',
					method: 'POST',
					data: { title: clean, type: mediaType }
				}).then(function (res) {
					setBusy(false);
					if (!res || !res.id) return;
					addItemObj(res, '', '');
					if (res.resolution === 'fuzzy_matched') {
						setStatusMsg('Anti-duplicados: se enlazó a "' + res.title + '" (' + res.score + '% similar).');
					} else if (res.resolution === 'exact_matched') {
						setStatusMsg('Enlazado al post existente "' + res.title + '".');
					} else {
						setStatusMsg('Creado como borrador: "' + res.title + '".');
					}
				}).catch(function () {
					setBusy(false);
					setStatusMsg('No se pudo crear el borrador.');
				});
			}

			function handleBulkImport() {
				var lines = pasteText.split(/\r?\n/).map(parseFilmographyLine).filter(Boolean);
				if (!lines.length) return;

				setBusy(true);
				setStatusMsg('Procesando ' + lines.length + ' títulos con anti-duplicados...');

				var current = items.slice();
				var stats = { exact: 0, fuzzy: 0, draft: 0 };

				var chain = Promise.resolve();
				lines.forEach(function (entry) {
					chain = chain.then(function () {
						return apiFetch({
							path: '/cinelibre/v1/filmography/resolve',
							method: 'POST',
							data: { title: entry.title, type: mediaType }
						}).then(function (res) {
							if (!res || !res.id) return;
							if (res.resolution === 'fuzzy_matched') stats.fuzzy++;
							else if (res.resolution === 'exact_matched') stats.exact++;
							else stats.draft++;

							var already = current.some(function (it) { return Number(it.id) === Number(res.id); });
							if (!already) {
								current.push({
									id: res.id,
									title: res.title,
									thumb: res.thumb || PLACEHOLDER,
									status: res.status || 'draft',
									edit_url: res.edit_url || '',
									year: entry.year || '',
									role: entry.role || ''
								});
							}
						}).catch(function () {});
					});
				});

				chain.then(function () {
					setAttributes({ items: current });
					setPasteText('');
					setPasteOpen(false);
					setBusy(false);
					setStatusMsg(
						'Listo: ' + stats.exact + ' existentes, ' +
						stats.fuzzy + ' similares reutilizados, ' +
						stats.draft + ' borradores nuevos creados.'
					);
				});
			}

			function updateItemField(idx, field, val) {
				var next = items.map(function (it, i) {
					if (i !== idx) return it;
					var copy = Object.assign({}, it);
					copy[field] = val;
					return copy;
				});
				setAttributes({ items: next });
			}

			function removeItem(idx) {
				setAttributes({ items: items.filter(function (_, i) { return i !== idx; }) });
			}

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __('Configuración de Filmografía', 'hostinger-affiliate-theme'), initialOpen: true },
						el(SelectControl, {
							label: __('Tipo de contenido', 'hostinger-affiliate-theme'),
							value: mediaType,
							options: [
								{ label: 'Películas', value: 'pelicula' },
								{ label: 'Series', value: 'serie' }
							],
							onChange: function (val) { setAttributes({ mediaType: val }); }
						})
					)
				),
				el(
					'div',
					{ className: 'cl-details-card cl-details-card--editor' },
					el(
						'div',
						{ className: 'cl-details-header', style: { flexWrap: 'wrap' } },
						el('span', { className: 'cl-details-icon' }, mediaType === 'serie' ? '📺' : '🎬'),
						el(RichText, {
							tagName: 'h2',
							className: 'cl-details-title',
							value: attributes.title,
							allowedFormats: [],
							placeholder: mediaType === 'serie' ? 'Series de televisión...' : 'Películas...',
							onChange: function (val) { setAttributes({ title: val }); }
						}),
						el(
							'div',
							{ style: { marginLeft: 'auto', display: 'flex', gap: '8px', alignItems: 'center' } },
							el(
								Button,
								{
									isSmall: true,
									variant: pasteOpen ? 'secondary' : 'primary',
									onClick: function () { setPasteOpen(!pasteOpen); }
								},
								pasteOpen ? __('Cerrar pegado', 'hostinger-affiliate-theme') : __('Pegar lista masiva', 'hostinger-affiliate-theme')
							)
						)
					),

					// Bulk Paste Box
					pasteOpen && el(
						'div',
						{ className: 'cl-details-paste-box' },
						el('p', { style: { margin: '0 0 6px', fontSize: '12px', color: '#475569' } },
							'Pega una línea por título. Acepta "En 2015, To Give a Dream." o "Título | Año | Personaje". Los existentes (o similares ≥86%) se enlazan; los nuevos se crean como Borrador.'
						),
						el('textarea', {
							rows: 5,
							className: 'cl-details-paste-textarea',
							value: pasteText,
							placeholder: 'En 2013, Tadaima.\nEn 2014, The World of Kanako.\n2016 | Drowning Love | Natsume',
							onChange: function (e) { setPasteText(e.target.value); }
						}),
						el(
							Button,
							{ variant: 'primary', isSmall: true, disabled: busy, onClick: handleBulkImport, style: { marginTop: '8px' } },
							busy ? __('Procesando...', 'hostinger-affiliate-theme') : __('Enlazar / Crear Borradores', 'hostinger-affiliate-theme')
						)
					),

					// Live Search + Anti-duplicate suggestions
					el(
						'div',
						{ style: { display: 'flex', gap: '8px', marginBottom: '10px', flexWrap: 'wrap' } },
						el('input', {
							type: 'text',
							className: 'cl-details-input-field',
							style: { flex: '1 1 240px' },
							value: query,
							placeholder: mediaType === 'serie' ? 'Buscar serie existente o escribir título nuevo...' : 'Buscar película existente o escribir título nuevo...',
							onChange: function (e) { setQuery(e.target.value); }
						}),
						query.trim() && el(
							Button,
							{ variant: 'secondary', disabled: busy, onClick: handleCreateOrResolveSingle },
							'+ ' + (mediaType === 'serie' ? 'Crear borrador de serie' : 'Crear borrador de película')
						)
					),

					loading && el(Spinner, null),

					results.length > 0 && el(
						'div',
						{ style: { border: '1px solid #e2e8f0', borderRadius: '10px', marginBottom: '12px', overflow: 'hidden', background: '#f8fafc' } },
						results.map(function (r) {
							return el(
								'div',
								{
									key: r.id,
									onClick: function () { addItemObj(r, '', ''); },
									style: { display: 'flex', alignItems: 'center', gap: '10px', padding: '7px 10px', borderBottom: '1px solid #e2e8f0', cursor: 'pointer', background: '#fff' }
								},
								el('img', { src: r.thumb || PLACEHOLDER, alt: '', style: { width: '32px', height: '48px', objectFit: 'cover', borderRadius: '4px' } }),
								el(
									'div',
									{ style: { flex: 1, minWidth: 0 } },
									el('div', { style: { fontWeight: 700, fontSize: '13px', color: '#0f172a' } }, r.title),
									el('div', { style: { fontSize: '11px', color: '#64748b' } },
										(r.status === 'publish' ? 'Publicado' : 'Borrador') +
										(r.match === 'similar' || r.match === 'fuzzy' ? ' · Coincidencia similar (' + r.score + '%)' : '')
									)
								),
								el(Button, { isSmall: true, variant: 'secondary' }, __('Añadir', 'hostinger-affiliate-theme'))
							);
						})
					),

					statusMsg && el(
						'div',
						{ style: { marginBottom: '10px', padding: '7px 10px', borderRadius: '8px', background: '#E7F3FF', color: '#145DBF', fontSize: '12px', fontWeight: 600 } },
						statusMsg
					),

					// Selected Cards Grid (4 cols PC preview)
					items.length === 0
						? el('p', { style: { margin: '8px 0 0', fontSize: '13px', color: '#64748b' } },
							__('Aún no hay títulos añadidos. Usa el buscador o "Pegar lista masiva".', 'hostinger-affiliate-theme')
						)
						: el(
							'div',
							{ style: { display: 'grid', gridTemplateColumns: 'repeat(auto-fill, minmax(150px, 1fr))', gap: '12px', marginTop: '10px' } },
							items.map(function (it, idx) {
								return el(
									'div',
									{ key: it.id + '-' + idx, style: { border: '1px solid #e2e8f0', borderRadius: '10px', overflow: 'hidden', background: '#fff', display: 'flex', flexDirection: 'column' } },
									el(
										'div',
										{ style: { position: 'relative', aspectRatio: '2 / 3', background: '#f1f5f9', overflow: 'hidden' } },
										el('img', { src: it.thumb || PLACEHOLDER, alt: it.title, style: { width: '100%', height: '100%', objectFit: 'cover' } }),
										el('span', {
											style: {
												position: 'absolute', top: '6px', left: '6px', padding: '2px 6px', borderRadius: '5px',
												fontSize: '10px', fontWeight: 700,
												background: it.status === 'publish' ? '#1877F2' : '#f59e0b', color: '#fff'
											}
										}, it.status === 'publish' ? 'Publicado' : 'Borrador')
									),
									el(
										'div',
										{ style: { padding: '8px', display: 'flex', flexDirection: 'column', gap: '5px' } },
										el('div', { style: { fontWeight: 700, fontSize: '12.5px', color: '#0f172a', whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }, title: it.title }, it.title),
										el('input', {
											type: 'text',
											value: it.year || '',
											placeholder: 'Año (ej: 2016)',
											style: { width: '100%', fontSize: '11px', padding: '4px 6px', border: '1px solid #cbd5e1', borderRadius: '6px', boxSizing: 'border-box' },
											onChange: function (e) { updateItemField(idx, 'year', e.target.value); }
										}),
										el('input', {
											type: 'text',
											value: it.role || '',
											placeholder: 'Personaje (opcional)',
											style: { width: '100%', fontSize: '11px', padding: '4px 6px', border: '1px solid #cbd5e1', borderRadius: '6px', boxSizing: 'border-box' },
											onChange: function (e) { updateItemField(idx, 'role', e.target.value); }
										}),
										el(
											'div',
											{ style: { display: 'flex', justifyContent: 'space-between', marginTop: '4px' } },
											it.edit_url && el('a', { href: it.edit_url, target: '_blank', rel: 'noopener noreferrer', style: { fontSize: '11px', color: '#1877F2', fontWeight: 600 } }, 'Editar'),
											el('button', {
												type: 'button',
												onClick: function () { removeItem(idx); },
												style: { background: 'none', border: 0, color: '#dc2626', fontSize: '11px', cursor: 'pointer', padding: 0 }
											}, 'Quitar')
										)
									)
								);
							})
						)
				)
			);
		},

		save: function () {
			return null;
		}
	});
})(window.wp);
