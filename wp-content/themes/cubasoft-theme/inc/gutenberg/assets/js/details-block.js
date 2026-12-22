(function (wp) {
	var __ = wp.i18n.__;
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var Button = wp.components.Button;

	var FIELDS = [
		{ key: 'titulo', label: 'Título', placeholder: 'Ej: Amarrados al amor' },
		{ key: 'titulo_original', label: 'Título original', placeholder: 'Ej: 모럴센스 (Moreol Senseu)' },
		{ key: 'titulo_internacional', label: 'Título internacional', placeholder: 'Ej: Love and Leashes' },
		{ key: 'pais', label: 'País', placeholder: 'Ej: Corea del Sur' },
		{ key: 'anio', label: 'Año', placeholder: 'Ej: 2022' },
		{ key: 'genero', label: 'Género', placeholder: 'Ej: Romance, comedia, drama' },
		{ key: 'duracion', label: 'Duración', placeholder: 'Ej: 118 minutos' },
		{ key: 'director', label: 'Director', placeholder: 'Ej: Park Hyun-jin' },
		{ key: 'guionista', label: 'Guionista', placeholder: 'Ej: Lee Da-hye, Park Hyun-jin' },
		{ key: 'basada_en', label: 'Basada en', placeholder: 'Ej: El webtoon Moral Sense de Gyeoul' },
		{ key: 'productora', label: 'Productora', placeholder: 'Ej: Seed Film' },
		{ key: 'distribuidora', label: 'Distribuidora', placeholder: 'Ej: Netflix' },
		{ key: 'estado', label: 'Estado', placeholder: 'Ej: Finalizada / En emisión' },
		{ key: 'estreno', label: 'Estreno', placeholder: 'Ej: 11 de febrero de 2022' },
		{ key: 'idioma_original', label: 'Idioma original', placeholder: 'Ej: Coreano' }
	];

	function normalizeKey(str) {
		return (str || '')
			.toLowerCase()
			.normalize('NFD')
			.replace(/[\u0300-\u036f]/g, '')
			.trim();
	}

	var LABEL_MAP = {
		'titulo': 'titulo',
		'titulo original': 'titulo_original',
		'titulo internacional': 'titulo_internacional',
		'pais': 'pais',
		'ano': 'anio',
		'año': 'anio',
		'genero': 'genero',
		'duracion': 'duracion',
		'director': 'director',
		'guionista': 'guionista',
		'basada en': 'basada_en',
		'basado en': 'basada_en',
		'productora': 'productora',
		'distribuidora': 'distribuidora',
		'estado': 'estado',
		'estreno': 'estreno',
		'idioma original': 'idioma_original',
		'idioma': 'idioma_original'
	};

	var blockAttrs = { heading: { type: 'string', default: 'Ficha técnica' } };
	FIELDS.forEach(function (f) {
		blockAttrs[f.key] = { type: 'string', default: '' };
	});

	registerBlockType('orbital/details', {
		title: __('Ficha Técnica / Detalles', 'hostinger-affiliate-theme'),
		description: __('Tarjeta de detalles de serie o película (15 campos opcionales + pegado rápido Campo| Valor).', 'hostinger-affiliate-theme'),
		icon: 'list-view',
		category: 'orbital',
		attributes: blockAttrs,

		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var isSelected = props.isSelected;

			var pasteOpenState = useState(false);
			var pasteOpen = pasteOpenState[0];
			var setPasteOpen = pasteOpenState[1];

			var pasteTextState = useState('');
			var pasteText = pasteTextState[0];
			var setPasteText = pasteTextState[1];

			function handleParsePaste() {
				var lines = pasteText.split(/\r?\n/);
				var patch = {};
				lines.forEach(function (line) {
					var sep = line.indexOf('|') !== -1 ? '|' : ':';
					var idx = line.indexOf(sep);
					if (idx === -1) return;
					var rawLabel = normalizeKey(line.slice(0, idx));
					var rawVal = line.slice(idx + 1).trim();
					var mappedKey = LABEL_MAP[rawLabel];
					if (mappedKey && rawVal) {
						patch[mappedKey] = rawVal;
					}
				});
				if (Object.keys(patch).length > 0) {
					setAttributes(patch);
				}
				setPasteText('');
				setPasteOpen(false);
			}

			var filledFields = FIELDS.filter(function (f) {
				return attributes[f.key] && attributes[f.key].trim() !== '';
			});

			var inspector = el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __('Título de la Ficha', 'hostinger-affiliate-theme'), initialOpen: true },
					el(TextControl, {
						label: __('Encabezado', 'hostinger-affiliate-theme'),
						value: attributes.heading,
						onChange: function (val) { setAttributes({ heading: val }); }
					})
				)
			);

			return el(
				Fragment,
				null,
				inspector,
				el(
					'div',
					{ className: 'cl-details-card cl-details-card--editor' },
					el(
						'div',
						{ className: 'cl-details-header' },
						el('span', { className: 'cl-details-icon' }, '🎬'),
						el('h2', { className: 'cl-details-title' }, attributes.heading || 'Ficha técnica'),
						el(
							'div',
							{ style: { marginLeft: 'auto' } },
							el(
								Button,
								{
									isSmall: true,
									variant: pasteOpen ? 'secondary' : 'primary',
									onClick: function () { setPasteOpen(!pasteOpen); }
								},
								pasteOpen ? __('Cerrar pegado', 'hostinger-affiliate-theme') : __('Pegar ficha (Campo| Valor)', 'hostinger-affiliate-theme')
							)
						)
					),

					pasteOpen && el(
						'div',
						{ className: 'cl-details-paste-box' },
						el('textarea', {
							rows: 6,
							className: 'cl-details-paste-textarea',
							value: pasteText,
							placeholder: 'Título| Amarrados al amor\nPaís| Corea del Sur\nAño| 2022\n...',
							onChange: function (e) { setPasteText(e.target.value); }
						}),
						el(
							Button,
							{ variant: 'primary', isSmall: true, onClick: handleParsePaste, style: { marginTop: '8px' } },
							__('Rellenar campos automáticamente', 'hostinger-affiliate-theme')
						)
					),

					isSelected || filledFields.length === 0
						? el(
							'div',
							{ className: 'cl-details-editor-inputs' },
							FIELDS.map(function (f) {
								return el(
									'div',
									{ key: f.key, className: 'cl-details-input-row' },
									el('label', { className: 'cl-details-input-label' }, f.label),
									el('input', {
										type: 'text',
										className: 'cl-details-input-field',
										value: attributes[f.key] || '',
										placeholder: f.placeholder,
										onChange: function (e) {
											var obj = {};
											obj[f.key] = e.target.value;
											setAttributes(obj);
										}
									})
								);
							})
						)
						: el(
							'dl',
							{ className: 'cl-details-grid' },
							filledFields.map(function (f) {
								return el(
									'div',
									{ key: f.key, className: 'cl-details-item' },
									el('dt', { className: 'cl-details-dt' }, f.label),
									el('dd', { className: 'cl-details-dd' }, attributes[f.key])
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
