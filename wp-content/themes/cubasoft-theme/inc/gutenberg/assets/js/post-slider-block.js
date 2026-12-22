(function (wp) {
	var __ = wp.i18n.__;
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var TextControl = wp.components.TextControl;
	var RangeControl = wp.components.RangeControl;
	var ToggleControl = wp.components.ToggleControl;
	var Button = wp.components.Button;
	var Spinner = wp.components.Spinner;
	var apiFetch = wp.apiFetch;

	var CATEGORIES = (window.cinelibrePostSliderConfig && window.cinelibrePostSliderConfig.categories) || [
		{ label: 'Todas las categorías', value: 0 }
	];

	registerBlockType('orbital/post-slider', {
		title: __('Hero Slider de Posts (Cluster Slider)', 'hostinger-affiliate-theme'),
		description: __('Slider de posts estilo Hero (aplastado en PC, cuadrado 1:1 en móvil) con categoría, título, descripción y botón Más detalles.', 'hostinger-affiliate-theme'),
		icon: 'slides',
		category: 'orbital',
		attributes: {
			mode: { type: 'string', default: 'manual' },
			categoryId: { type: 'number', default: 0 },
			postType: { type: 'string', default: 'all' },
			count: { type: 'number', default: 5 },
			ctaLabel: { type: 'string', default: 'Más detalles' },
			autoplay: { type: 'boolean', default: true },
			interval: { type: 'number', default: 5500 },
			posts: { type: 'array', default: [] }
		},

		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var isSelected = props.isSelected;
			var posts = Array.isArray(attributes.posts) ? attributes.posts : [];

			var activeIdxState = useState(0);
			var activeIdx = activeIdxState[0];
			var setActiveIdx = activeIdxState[1];

			var queryState = useState('');
			var query = queryState[0];
			var setQuery = queryState[1];

			var resultsState = useState([]);
			var results = resultsState[0];
			var setResults = resultsState[1];

			var loadingState = useState(false);
			var loading = loadingState[0];
			var setLoading = loadingState[1];

			useEffect(function () {
				if (attributes.mode !== 'manual') return;
				var active = true;
				var timer = setTimeout(function () {
					if (!isSelected && posts.length > 0) return;
					setLoading(true);
					apiFetch({
						path: '/cinelibre/v1/post-slider/search?q=' + encodeURIComponent(query.trim())
					}).then(function (res) {
						if (!active) return;
						setResults((res && res.results) || []);
						setLoading(false);
					}).catch(function () {
						if (!active) return;
						setLoading(false);
					});
				}, 250);
				return function () { active = false; clearTimeout(timer); };
			}, [query, isSelected, attributes.mode]);

			function addPost(item) {
				if (posts.some(function (p) { return Number(p.id) === Number(item.id); })) return;
				var next = posts.concat([item]);
				setAttributes({ posts: next });
				setActiveIdx(next.length - 1);
				setQuery('');
			}

			function removePost(idx) {
				var next = posts.filter(function (_, i) { return i !== idx; });
				setAttributes({ posts: next });
				if (activeIdx >= next.length) setActiveIdx(Math.max(0, next.length - 1));
			}

			function movePost(idx, dir) {
				var target = idx + dir;
				if (target < 0 || target >= posts.length) return;
				var copy = posts.slice();
				var tmp = copy[idx];
				copy[idx] = copy[target];
				copy[target] = tmp;
				setAttributes({ posts: copy });
				setActiveIdx(target);
			}

			var safeIdx = Math.min(activeIdx, Math.max(0, posts.length - 1));
			var currentSlide = posts[safeIdx] || null;

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __('Configuración del Hero Slider', 'hostinger-affiliate-theme'), initialOpen: true },
						el(SelectControl, {
							label: __('Origen de los posts', 'hostinger-affiliate-theme'),
							value: attributes.mode,
							options: [
								{ label: 'Selección manual (tipo Cluster)', value: 'manual' },
								{ label: 'Automático (Últimos / Categoría)', value: 'auto' }
							],
							onChange: function (val) { setAttributes({ mode: val }); }
						}),
						attributes.mode === 'auto' && el(SelectControl, {
							label: __('Tipo de contenido', 'hostinger-affiliate-theme'),
							value: attributes.postType,
							options: [
								{ label: 'Series y Películas', value: 'all' },
								{ label: 'Solo Series', value: 'serie' },
								{ label: 'Solo Películas', value: 'pelicula' },
								{ label: 'Solo Actores', value: 'actor' }
							],
							onChange: function (val) { setAttributes({ postType: val }); }
						}),
						attributes.mode === 'auto' && el(SelectControl, {
							label: __('Categoría', 'hostinger-affiliate-theme'),
							value: String(attributes.categoryId || 0),
							options: CATEGORIES.map(function (c) { return { label: c.label, value: String(c.value) }; }),
							onChange: function (val) { setAttributes({ categoryId: parseInt(val, 10) || 0 }); }
						}),
						attributes.mode === 'auto' && el(RangeControl, {
							label: __('Cantidad de slides', 'hostinger-affiliate-theme'),
							value: attributes.count,
							min: 2,
							max: 12,
							onChange: function (val) { setAttributes({ count: val }); }
						}),
						el(TextControl, {
							label: __('Texto del botón', 'hostinger-affiliate-theme'),
							value: attributes.ctaLabel,
							onChange: function (val) { setAttributes({ ctaLabel: val }); }
						}),
						el(ToggleControl, {
							label: __('Reproducción automática', 'hostinger-affiliate-theme'),
							checked: !!attributes.autoplay,
							onChange: function (val) { setAttributes({ autoplay: val }); }
						})
					)
				),

				el(
					'div',
					{ style: { background: '#fff', border: '1px solid #e2e8f0', borderRadius: '14px', padding: '14px' } },

					// Live Hero Preview
					attributes.mode === 'auto'
						? el(
							'div',
							{ style: { padding: '26px 20px', borderRadius: '12px', background: 'linear-gradient(135deg,#0f172a,#1e293b)', color: '#fff', textAlign: 'center' } },
							el('div', { style: { fontSize: '12px', fontWeight: 700, color: '#4599FF', textTransform: 'uppercase', marginBottom: '6px' } }, 'Hero Slider Automático'),
							el('div', { style: { fontSize: '16px', fontWeight: 700 } },
								'Mostrará los últimos ' + attributes.count + ' títulos (' + attributes.postType + ') con botón "' + (attributes.ctaLabel || 'Más detalles') + '".'
							)
						)
						: (currentSlide
							? el(
								'div',
								{ className: 'cl-post-slider' },
								el(
									'div',
									{ className: 'cl-ps-viewport', style: { aspectRatio: '2.45 / 1', minHeight: '260px' } },
									el(
										'div',
										{
											className: 'cl-ps-slide',
											style: { backgroundImage: 'url("' + currentSlide.cover + '")' }
										},
										el('div', { className: 'cl-ps-scrim' }),
										el(
											'div',
											{ className: 'cl-ps-inner' },
											el(
												'div',
												{ className: 'cl-ps-content' },
												currentSlide.category && el('span', { className: 'cl-ps-badge' }, currentSlide.category),
												el('h3', { className: 'cl-ps-title' }, currentSlide.title),
												currentSlide.desc && el('p', { className: 'cl-ps-desc' }, currentSlide.desc),
												el(
													'div',
													{ className: 'cl-ps-actions' },
													el('span', { className: 'cl-ps-cta' }, (attributes.ctaLabel || 'Más detalles') + ' →')
												)
											),
											el(
												'div',
												{ className: 'cl-ps-poster-col' },
												el('div', { className: 'cl-ps-poster-card' },
													el('img', { src: currentSlide.poster, alt: currentSlide.title })
												)
											)
										)
									),
									posts.length > 1 && el(
										'div',
										{ className: 'cl-ps-dots' },
										posts.map(function (_, i) {
											return el('button', {
												key: i,
												type: 'button',
												className: 'cl-ps-dot' + (i === safeIdx ? ' is-active' : ''),
												onClick: function () { setActiveIdx(i); }
											});
										})
									)
								)
							)
							: el(
								'div',
								{ style: { padding: '26px', borderRadius: '12px', background: '#f8fafc', border: '1px dashed #cbd5e1', textAlign: 'center', color: '#475569' } },
								__('Busca y añade 2 o más series/películas abajo para armar tu Hero Slider.', 'hostinger-affiliate-theme')
							)
						),

					// Selected slides strip + reorder controls
					attributes.mode === 'manual' && posts.length > 0 && el(
						'div',
						{ style: { display: 'flex', flexWrap: 'wrap', gap: '8px', marginTop: '12px' } },
						posts.map(function (p, idx) {
							return el(
								'div',
								{
									key: p.id,
									onClick: function () { setActiveIdx(idx); },
									style: {
										display: 'inline-flex', alignItems: 'center', gap: '6px', padding: '5px 8px',
										borderRadius: '8px', cursor: 'pointer', fontSize: '12px', fontWeight: 600,
										background: idx === safeIdx ? '#E7F3FF' : '#f8fafc',
										border: idx === safeIdx ? '1px solid #1877F2' : '1px solid #e2e8f0',
										color: '#0f172a'
									}
								},
								el('img', { src: p.poster, alt: '', style: { width: '20px', height: '30px', objectFit: 'cover', borderRadius: '3px' } }),
								el('span', null, (idx + 1) + '. ' + p.title),
								el('button', { type: 'button', onClick: function (e) { e.stopPropagation(); movePost(idx, -1); }, style: { border: 0, background: 'none', cursor: 'pointer', padding: '0 2px' } }, '←'),
								el('button', { type: 'button', onClick: function (e) { e.stopPropagation(); movePost(idx, 1); }, style: { border: 0, background: 'none', cursor: 'pointer', padding: '0 2px' } }, '→'),
								el('button', { type: 'button', onClick: function (e) { e.stopPropagation(); removePost(idx); }, style: { border: 0, background: 'none', color: '#dc2626', cursor: 'pointer', padding: '0 2px', fontWeight: 700 } }, '×')
							);
						})
					),

					// Manual Post Picker
					attributes.mode === 'manual' && (isSelected || posts.length === 0) && el(
						'div',
						{ style: { marginTop: '12px', paddingTop: '12px', borderTop: '1px solid #f1f5f9' } },
						el('input', {
							type: 'search',
							value: query,
							placeholder: __('Buscar serie, película o actor para añadir al Hero Slider...', 'hostinger-affiliate-theme'),
							style: { width: '100%', padding: '8px 12px', borderRadius: '8px', border: '1px solid #cbd5e1', fontSize: '13px', boxSizing: 'border-box' },
							onChange: function (e) { setQuery(e.target.value); }
						}),
						loading && el('div', { style: { marginTop: '8px' } }, el(Spinner, null)),
						results.length > 0 && el(
							'div',
							{ style: { marginTop: '8px', maxHeight: '220px', overflowY: 'auto', border: '1px solid #e2e8f0', borderRadius: '8px' } },
							results.map(function (r) {
								var added = posts.some(function (p) { return Number(p.id) === Number(r.id); });
								return el(
									'div',
									{
										key: r.id,
										onClick: function () { if (!added) addPost(r); },
										style: {
											display: 'flex', alignItems: 'center', gap: '10px', padding: '7px 10px',
											borderBottom: '1px solid #f1f5f9', cursor: added ? 'default' : 'pointer',
											opacity: added ? 0.5 : 1, background: '#fff'
										}
									},
									el('img', { src: r.poster, alt: '', style: { width: '28px', height: '42px', objectFit: 'cover', borderRadius: '4px' } }),
									el('div', { style: { flex: 1, minWidth: 0 } },
										el('div', { style: { fontWeight: 700, fontSize: '13px', color: '#0f172a' } }, r.title),
										el('div', { style: { fontSize: '11px', color: '#64748b' } }, r.category || r.post_type)
									),
									el(Button, { isSmall: true, variant: 'secondary', disabled: added }, added ? 'Añadido' : '+ Añadir')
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
