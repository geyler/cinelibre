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
		{ key: 'nombre_artistico', label: 'Nombre artístico', placeholder: 'Ej: Ryo Yoshizawa' },
		{ key: 'nombre_real', label: 'Nombre real', placeholder: 'Ej: Ryo Yoshizawa' },
		{ key: 'nombre_original', label: 'Nombre original', placeholder: 'Ej: 吉沢 亮' },
		{ key: 'nombre_internacional', label: 'Nombre internacional', placeholder: 'Ej: Ryo Yoshizawa' },
		{ key: 'fecha_nacimiento', label: 'Fecha de nacimiento', placeholder: 'Ej: 1 de febrero de 1994' },
		{ key: 'edad', label: 'Edad', placeholder: 'Ej: 32 años' },
		{ key: 'lugar_nacimiento', label: 'Lugar de nacimiento', placeholder: 'Ej: Tokio, Japón' },
		{ key: 'nacionalidad', label: 'Nacionalidad', placeholder: 'Ej: Japonesa' },
		{ key: 'estatura', label: 'Estatura', placeholder: 'Ej: 1,71 m' },
		{ key: 'profesion', label: 'Profesión', placeholder: 'Ej: Actor' },
		{ key: 'signo_zodiacal', label: 'Signo zodiacal', placeholder: 'Ej: Acuario' },
		{ key: 'estado_civil', label: 'Estado civil', placeholder: 'Ej: Soltero' },
		{ key: 'pareja', label: 'Pareja', placeholder: 'Ej: No pública' },
		{ key: 'hijos', label: 'Hijos', placeholder: 'Ej: Sin hijos conocidos' },
		{ key: 'agencia', label: 'Agencia', placeholder: 'Ej: Amuse' },
		{ key: 'anios_actividad', label: 'Años de actividad', placeholder: 'Ej: 2009–presente' }
	];

	function normalizeKey(str) {
		return (str || '')
			.toLowerCase()
			.normalize('NFD')
			.replace(/[\u0300-\u036f]/g, '')
			.replace(/[:|]+$/g, '')
			.trim();
	}

	var LABEL_MAP = {
		'nombre artistico': 'nombre_artistico',
		'nombre': 'nombre_artistico',
		'nombre real': 'nombre_real',
		'nombre completo': 'nombre_real',
		'nombre original': 'nombre_original',
		'nombre internacional': 'nombre_internacional',
		'fecha de nacimiento': 'fecha_nacimiento',
		'nacimiento': 'fecha_nacimiento',
		'edad': 'edad',
		'lugar de nacimiento': 'lugar_nacimiento',
		'origen': 'lugar_nacimiento',
		'nacionalidad': 'nacionalidad',
		'pais': 'nacionalidad',
		'estatura': 'estatura',
		'altura': 'estatura',
		'profesion': 'profesion',
		'ocupacion': 'profesion',
		'signo zodiacal': 'signo_zodiacal',
		'signo': 'signo_zodiacal',
		'estado civil': 'estado_civil',
		'pareja': 'pareja',
		'hijos': 'hijos',
		'agencia': 'agencia',
		'anos de actividad': 'anios_actividad',
		'años de actividad': 'anios_actividad',
		'actividad': 'anios_actividad'
	};

	var blockAttrs = { heading: { type: 'string', default: 'Ficha biográfica' } };
	FIELDS.forEach(function (f) {
		blockAttrs[f.key] = { type: 'string', default: '' };
	});

	registerBlockType('orbital/actor-details', {
		title: __('Ficha Biográfica (Actor)', 'hostinger-affiliate-theme'),
		description: __('Tarjeta clave-valor para actores (16 campos opcionales + pegado rápido Campo| Valor o Campo: Valor).', 'hostinger-affiliate-theme'),
		icon: 'id',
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
						el('span', { className: 'cl-details-icon cl-details-icon--actor' }, '👤'),
						el('h2', { className: 'cl-details-title' }, attributes.heading || 'Ficha biográfica'),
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
							placeholder: 'Nombre artístico: Ryo Yoshizawa\nNacionalidad: Japonesa\nEstatura: 1,71 m\n(Acepta Campo: Valor o Campo| Valor)',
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
