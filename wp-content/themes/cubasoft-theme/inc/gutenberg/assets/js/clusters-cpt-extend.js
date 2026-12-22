(function (wp) {
	var __ = wp.i18n.__;
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var useEffect = wp.element.useEffect;
	var addFilter = wp.hooks.addFilter;
	var createHigherOrderComponent = wp.compose.createHigherOrderComponent;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var Button = wp.components.Button;
	var Spinner = wp.components.Spinner;
	var apiFetch = wp.apiFetch;

	var TAX_CFG = window.cinelibreClusterTaxConfig || { categories: [], tags: [] };

	// 1. Add postType, filterCategory, filterTag attributes to orbital/cluster
	addFilter(
		'blocks.registerBlockType',
		'cinelibre/cluster-cpt-attribute',
		function (settings, name) {
			if (name !== 'orbital/cluster') return settings;
			settings.attributes = Object.assign({}, settings.attributes, {
				postType: { type: 'string', default: 'all' },
				filterCategory: { type: 'number', default: 0 },
				filterTag: { type: 'number', default: 0 }
			});
			return settings;
		}
	);

	// 2. Extend orbital/cluster Editor with Series / Películas / Actores filter & manual picker
	var withCptControls = createHigherOrderComponent(function (BlockEdit) {
		return function (props) {
			if (props.name !== 'orbital/cluster') {
				return el(BlockEdit, props);
			}

			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var postType = attributes.postType || 'all';
			var display = attributes.display || '';
			var selectedIds = Array.isArray(attributes.display_setting) ? attributes.display_setting.map(Number) : [];

			var queryState = useState('');
			var query = queryState[0];
			var setQuery = queryState[1];

			var resultsState = useState([]);
			var results = resultsState[0];
			var setResults = resultsState[1];

			var loadingState = useState(false);
			var loading = loadingState[0];
			var setLoading = loadingState[1];

			var isCptMode = (display === 'serie' || display === 'pelicula' || display === 'actor');
			var activeEndpoint = isCptMode ? display : (postType !== 'all' ? postType : 'serie');

			useEffect(function () {
				if (!isCptMode && postType === 'all') return;
				if (!query.trim() && !isCptMode) return;

				var active = true;
				var timer = setTimeout(function () {
					setLoading(true);
					var path = '/wp/v2/' + activeEndpoint + '?per_page=8&status=publish' +
						(query.trim() ? '&search=' + encodeURIComponent(query.trim()) : '');
					apiFetch({ path: path }).then(function (items) {
						if (!active) return;
						setResults(Array.isArray(items) ? items : []);
						setLoading(false);
					}).catch(function () {
						if (!active) return;
						setResults([]);
						setLoading(false);
					});
				}, 250);

				return function () { active = false; clearTimeout(timer); };
			}, [query, activeEndpoint, isCptMode]);

			function decodeTitle(html) {
				var d = document.createElement('div');
				d.innerHTML = html || '';
				return (d.textContent || d.innerText || '').trim();
			}

			function toggleSelectedId(id) {
				var numId = Number(id);
				var next;
				if (selectedIds.indexOf(numId) !== -1) {
					next = selectedIds.filter(function (x) { return x !== numId; });
				} else {
					next = selectedIds.concat([numId]);
				}
				setAttributes({
					display: activeEndpoint,
					postType: activeEndpoint,
					display_setting: next,
					edit_mode: false
				});
			}

			function applyQuickCpt(typeKey) {
				if (typeKey === 'all') {
					setAttributes({ postType: 'all' });
					return;
				}
				// If cluster is currently showing by category/tag, keep category/tag and just filter by CPT!
				if (display === 'category' || display === 'tag') {
					setAttributes({ postType: typeKey });
				} else {
					setAttributes({
						display: typeKey,
						postType: typeKey,
						display_setting: [],
						edit_mode: false
					});
				}
			}

			var isSelected = props.isSelected;
			var activeType = isCptMode ? display : postType;

			return el(
				Fragment,
				null,
				isSelected && display !== 'custom-links' && el(
					'div',
					{
						style: {
							display: 'flex', flexWrap: 'wrap', alignItems: 'center', gap: '8px',
							padding: '10px 12px', marginBottom: '8px',
							background: '#f8fafc', border: '1px solid #cbd5e1', borderRadius: '10px',
							fontSize: '12px'
						}
					},
					el('strong', { style: { color: '#0f172a', marginRight: '4px' } }, 'Filtros CineLibre:'),
					el('select', {
						value: activeType,
						style: { padding: '4px 8px', borderRadius: '6px', border: '1px solid #cbd5e1', background: '#fff', fontSize: '12px' },
						onChange: function (e) { applyQuickCpt(e.target.value); }
					},
						el('option', { value: 'all' }, 'Tipo: Todos'),
						el('option', { value: 'serie' }, 'Tipo: Solo Series'),
						el('option', { value: 'pelicula' }, 'Tipo: Solo Películas'),
						el('option', { value: 'actor' }, 'Tipo: Solo Actores')
					),
					TAX_CFG.categories && TAX_CFG.categories.length > 0 && el('select', {
						value: String(attributes.filterCategory || 0),
						style: { padding: '4px 8px', borderRadius: '6px', border: '1px solid #cbd5e1', background: '#fff', fontSize: '12px' },
						onChange: function (e) {
							setAttributes({
								filterCategory: parseInt(e.target.value, 10) || 0,
								edit_mode: false
							});
						}
					},
						TAX_CFG.categories.map(function (c) {
							return el('option', { key: c.value, value: String(c.value) }, 'Cat: ' + c.label);
						})
					),
					TAX_CFG.tags && TAX_CFG.tags.length > 0 && el('select', {
						value: String(attributes.filterTag || 0),
						style: { padding: '4px 8px', borderRadius: '6px', border: '1px solid #cbd5e1', background: '#fff', fontSize: '12px' },
						onChange: function (e) {
							setAttributes({
								filterTag: parseInt(e.target.value, 10) || 0,
								edit_mode: false
							});
						}
					},
						TAX_CFG.tags.map(function (t) {
							return el('option', { key: t.value, value: String(t.value) }, 'Tag: ' + t.label);
						})
					)
				),
				el(BlockEdit, props),
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __('CineLibre: Series, Películas y Actores', 'hostinger-affiliate-theme'), initialOpen: true },
						el(SelectControl, {
							label: __('Tipo de contenido del Cluster', 'hostinger-affiliate-theme'),
							help: __('Combina el tipo (Series, Películas, Actores) con una Categoría o Etiqueta abajo para filtrar al máximo.', 'hostinger-affiliate-theme'),
							value: isCptMode ? display : postType,
							options: [
								{ label: 'Todos (Series, Películas, Actores, Posts)', value: 'all' },
								{ label: 'Solo Series', value: 'serie' },
								{ label: 'Solo Películas', value: 'pelicula' },
								{ label: 'Solo Actores', value: 'actor' }
							],
							onChange: applyQuickCpt
						}),

						TAX_CFG.categories && TAX_CFG.categories.length > 0 && el(SelectControl, {
							label: __('Filtrar además por Categoría', 'hostinger-affiliate-theme'),
							value: String(attributes.filterCategory || 0),
							options: TAX_CFG.categories.map(function (c) { return { label: c.label, value: String(c.value) }; }),
							onChange: function (val) { setAttributes({ filterCategory: parseInt(val, 10) || 0 }); }
						}),

						TAX_CFG.tags && TAX_CFG.tags.length > 0 && el(SelectControl, {
							label: __('Filtrar además por Etiqueta', 'hostinger-affiliate-theme'),
							value: String(attributes.filterTag || 0),
							options: TAX_CFG.tags.map(function (t) { return { label: t.label, value: String(t.value) }; }),
							onChange: function (val) { setAttributes({ filterTag: parseInt(val, 10) || 0 }); }
						}),

						(isCptMode || postType !== 'all') && display !== 'category' && display !== 'tag' && el(
							'div',
							{ style: { marginTop: '10px', paddingTop: '10px', borderTop: '1px solid #e2e8f0' } },
							el('label', { style: { display: 'block', fontWeight: 600, fontSize: '12px', marginBottom: '6px' } },
								__('Seleccionar títulos específicos (opcional)', 'hostinger-affiliate-theme')
							),
							el('input', {
								type: 'search',
								value: query,
								placeholder: 'Buscar ' + activeEndpoint + ' publicado...',
								style: { width: '100%', padding: '6px 8px', borderRadius: '6px', border: '1px solid #cbd5e1', fontSize: '12.5px', boxSizing: 'border-box' },
								onChange: function (e) { setQuery(e.target.value); }
							}),
							selectedIds.length > 0 && el(
								'div',
								{ style: { marginTop: '6px', display: 'flex', justifyContent: 'space-between', alignItems: 'center', fontSize: '11.5px', color: '#1877F2', fontWeight: 600 } },
								el('span', null, selectedIds.length + ' seleccionados'),
								el(Button, {
									isSmall: true,
									variant: 'link',
									isDestructive: true,
									onClick: function () { setAttributes({ display_setting: [] }); }
								}, __('Limpiar (mostrar últimos)', 'hostinger-affiliate-theme'))
							),
							loading && el('div', { style: { marginTop: '6px' } }, el(Spinner, null)),
							results.length > 0 && el(
								'div',
								{ style: { marginTop: '8px', maxHeight: '190px', overflowY: 'auto', border: '1px solid #e2e8f0', borderRadius: '6px' } },
								results.map(function (item) {
									var checked = selectedIds.indexOf(Number(item.id)) !== -1;
									var label = decodeTitle(item.title && item.title.rendered);
									return el(
										'label',
										{
											key: item.id,
											style: {
												display: 'flex', alignItems: 'center', gap: '8px', padding: '6px 8px',
												borderBottom: '1px solid #f1f5f9', fontSize: '12px', cursor: 'pointer',
												background: checked ? '#E7F3FF' : '#fff'
											}
										},
										el('input', {
											type: 'checkbox',
											checked: checked,
											onChange: function () { toggleSelectedId(item.id); }
										}),
										el('span', { style: { overflow: 'hidden', textOverflow: 'ellipsis', whiteSpace: 'nowrap' } }, label)
									);
								})
							)
						)
					)
				)
			);
		};
	}, 'withCptControls');

	addFilter('editor.BlockEdit', 'cinelibre/cluster-cpt-controls', withCptControls);
})(window.wp);
