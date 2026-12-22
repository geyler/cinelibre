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
	var RangeControl = wp.components.RangeControl;
	var ToggleControl = wp.components.ToggleControl;
	var Button = wp.components.Button;
	var Spinner = wp.components.Spinner;
	var apiFetch = wp.apiFetch;

	var CATEGORIES = (window.cinelibreCardSliderConfig && window.cinelibreCardSliderConfig.categories) || [
		{ label: 'Todas las categorías', value: 0 }
	];

	registerBlockType('orbital/card-slider', {
		title: __('Slider de Tarjetas (Carrusel 1 Fila)', 'hostinger-affiliate-theme'),
		description: __('Carrusel horizontal de tarjetas 2:3 (4 en PC / 3 tablet / 2 móvil) que avanza de 2 en 2 o 3 en 3 automáticamente, con flechas, dedo o mouse.', 'hostinger-affiliate-theme'),
		icon: 'columns',
		category: 'orbital',
		attributes: {
			title: { type: 'string', default: 'Recomendados' },
			mode: { type: 'string', default: 'auto' },
			categoryId: { type: 'number', default: 0 },
			postType: { type: 'string', default: 'all' },
			count: { type: 'number', default: 12 },
			step: { type: 'number', default: 2 },
			autoplay: { type: 'boolean', default: true },
			interval: { type: 'number', default: 4500 },
			posts: { type: 'array', default: [] }
		},

		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var isSelected = props.isSelected;
			var posts = Array.isArray(attributes.posts) ? attributes.posts : [];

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
				setAttributes({ posts: posts.concat([item]) });
				setQuery('');
			}

			function removePost(idx) {
				setAttributes({ posts: posts.filter(function (_, i) { return i !== idx; }) });
			}

			function movePost(idx, dir) {
				var target = idx + dir;
				if (target < 0 || target >= posts.length) return;
				var copy = posts.slice();
				var tmp = copy[idx];
				copy[idx] = copy[target];
				copy[target] = tmp;
				setAttributes({ posts: copy });
			}

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __('Configuración del Carrusel', 'hostinger-affiliate-theme'), initialOpen: true },
						el(SelectControl, {
							label: __('Origen de las tarjetas', 'hostinger-affiliate-theme'),
							value: attributes.mode,
							options: [
								{ label: 'Automático (Categoría / Últimos)', value: 'auto' },
								{ label: 'Selección manual', value: 'manual' }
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
							label: __('Total de tarjetas en el slider', 'hostinger-affiliate-theme'),
							value: attributes.count,
							min: 4,
							max: 24,
							onChange: function (val) { setAttributes({ count: val }); }
						}),
						el(RangeControl, {
							label: __('Avanzar de cuántas tarjetas (2 en 2, 3 en 3...)', 'hostinger-affiliate-theme'),
							value: attributes.step,
							min: 1,
							max: 4,
							onChange: function (val) { setAttributes({ step: val }); }
						}),
						el(ToggleControl, {
							label: __('Movimiento automático (Autoplay)', 'hostinger-affiliate-theme'),
							checked: !!attributes.autoplay,
							onChange: function (val) { setAttributes({ autoplay: val }); }
						})
					)
				),

				el(
					'div',
					{ style: { background: '#fff', border: '1px solid #e2e8f0', borderRadius: '14px', padding: '14px' } },
					el(
						'div',
						{ className: 'cl-cs-header' },
						el(RichText, {
							tagName: 'h2',
							className: 'cl-cs-heading',
							value: attributes.title,
							allowedFormats: [],
							placeholder: __('Título del carrusel (ej: K-Dramas Populares)...', 'hostinger-affiliate-theme'),
							onChange: function (val) { setAttributes({ title: val }); }
						}),
						el('span', { style: { fontSize: '11px', fontWeight: 700, padding: '3px 9px', borderRadius: '999px', background: '#E7F3FF', color: '#166FE5' } },
							'Avanza de ' + attributes.step + ' en ' + attributes.step + (attributes.autoplay ? ' · Auto' : '')
						)
					),

					attributes.mode === 'auto'
						? el(
							'div',
							{ style: { padding: '20px', borderRadius: '10px', background: '#f8fafc', border: '1px dashed #cbd5e1', textAlign: 'center', color: '#475569', fontSize: '13px' } },
							'Carrusel automático de ' + attributes.count + ' tarjetas publicadas (4 en PC / 3 tablet / 2 móvil). Deslizable con flechas, mouse o dedo.'
						)
						: el(
							Fragment,
							null,
							posts.length > 0
								? el(
									'div',
									{ style: { display: 'flex', gap: '12px', overflowX: 'auto', paddingBottom: '8px' } },
									posts.map(function (p, idx) {
										return el(
											'div',
											{ key: p.id, style: { flex: '0 0 135px', border: '1px solid #e2e8f0', borderRadius: '10px', overflow: 'hidden', background: '#fff' } },
											el('div', { style: { aspectRatio: '2 / 3', background: '#f1f5f9', overflow: 'hidden' } },
												el('img', { src: p.poster, alt: p.title, style: { width: '100%', height: '100%', objectFit: 'cover' } })
											),
											el('div', { style: { padding: '6px' } },
												el('div', { style: { fontSize: '12px', fontWeight: 700, whiteSpace: 'nowrap', overflow: 'hidden', textOverflow: 'ellipsis' }, title: p.title }, p.title),
												el('div', { style: { display: 'flex', justifyContent: 'space-between', marginTop: '4px' } },
													el('button', { type: 'button', onClick: function () { movePost(idx, -1); }, style: { border: 0, background: 'none', cursor: 'pointer', fontSize: '12px' } }, '←'),
													el('button', { type: 'button', onClick: function () { movePost(idx, 1); }, style: { border: 0, background: 'none', cursor: 'pointer', fontSize: '12px' } }, '→'),
													el('button', { type: 'button', onClick: function () { removePost(idx); }, style: { border: 0, background: 'none', color: '#dc2626', cursor: 'pointer', fontSize: '12px', fontWeight: 700 } }, '×')
												)
											)
										);
									})
								)
								: el('p', { style: { fontSize: '13px', color: '#64748b', margin: '4px 0 8px' } },
									__('Busca y añade posts publicados abajo para armar el carrusel manual.', 'hostinger-affiliate-theme')
								),

							(isSelected || posts.length === 0) && el(
								'div',
								{ style: { marginTop: '10px', paddingTop: '10px', borderTop: '1px solid #f1f5f9' } },
								el('input', {
									type: 'search',
									value: query,
									placeholder: __('Buscar serie, película o actor publicado...', 'hostinger-affiliate-theme'),
									style: { width: '100%', padding: '8px 12px', borderRadius: '8px', border: '1px solid #cbd5e1', fontSize: '13px', boxSizing: 'border-box' },
									onChange: function (e) { setQuery(e.target.value); }
								}),
								loading && el('div', { style: { marginTop: '6px' } }, el(Spinner, null)),
								results.length > 0 && el(
									'div',
									{ style: { marginTop: '8px', maxHeight: '200px', overflowY: 'auto', border: '1px solid #e2e8f0', borderRadius: '8px' } },
									results.map(function (r) {
										var added = posts.some(function (p) { return Number(p.id) === Number(r.id); });
										return el(
											'div',
											{
												key: r.id,
												onClick: function () { if (!added) addPost(r); },
												style: { display: 'flex', alignItems: 'center', gap: '10px', padding: '6px 10px', borderBottom: '1px solid #f1f5f9', cursor: added ? 'default' : 'pointer', opacity: added ? 0.5 : 1 }
											},
											el('img', { src: r.poster, alt: '', style: { width: '26px', height: '39px', objectFit: 'cover', borderRadius: '4px' } }),
											el('div', { style: { flex: 1, minWidth: 0 } },
												el('div', { style: { fontWeight: 700, fontSize: '12.5px', color: '#0f172a' } }, r.title),
												el('div', { style: { fontSize: '11px', color: '#64748b' } }, r.category || r.post_type)
											),
											el(Button, { isSmall: true, variant: 'secondary', disabled: added }, added ? 'Añadido' : '+ Añadir')
										);
									})
								)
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
