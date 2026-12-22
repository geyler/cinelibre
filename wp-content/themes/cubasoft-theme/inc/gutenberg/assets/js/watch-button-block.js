(function (wp) {
	var __ = wp.i18n.__;
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var BlockControls = wp.blockEditor.BlockControls;
	var AlignmentToolbar = wp.blockEditor.AlignmentToolbar;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;

	registerBlockType('orbital/watch-button', {
		title: __('Enlace de Ver (Ver ahora)', 'hostinger-affiliate-theme'),
		description: __('Botón con icono de Play y texto "Ver ahora" que abre el enlace en una nueva pestaña (oculto en HTML).', 'hostinger-affiliate-theme'),
		icon: 'controls-play',
		category: 'orbital',
		attributes: {
			url: { type: 'string', default: '' },
			label: { type: 'string', default: 'Ver ahora' },
			title: { type: 'string', default: '' },
			align: { type: 'string', default: 'left' }
		},

		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var isSelected = props.isSelected;
			var alignClass = 'cl-watch-wrap--' + (attributes.align || 'left');

			var inspector = el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __('Opciones del Botón', 'hostinger-affiliate-theme'), initialOpen: true },
					el(TextControl, {
						label: __('Enlace del video / reproductor', 'hostinger-affiliate-theme'),
						type: 'url',
						value: attributes.url,
						placeholder: 'https://...',
						onChange: function (val) { setAttributes({ url: val }); }
					}),
					el(TextControl, {
						label: __('Texto del botón', 'hostinger-affiliate-theme'),
						value: attributes.label,
						onChange: function (val) { setAttributes({ label: val }); }
					}),
					el(TextControl, {
						label: __('Título en la modal (opcional)', 'hostinger-affiliate-theme'),
						value: attributes.title,
						placeholder: __('Por defecto usa el título del artículo', 'hostinger-affiliate-theme'),
						onChange: function (val) { setAttributes({ title: val }); }
					})
				)
			);

			var toolbar = el(
				BlockControls,
				null,
				el(AlignmentToolbar, {
					value: attributes.align,
					onChange: function (val) { setAttributes({ align: val || 'left' }); }
				})
			);

			return el(
				Fragment,
				null,
				inspector,
				toolbar,
				el(
					'div',
					{ className: 'cl-watch-editor-box' },
					el(
						'div',
						{ className: 'cl-watch-wrap ' + alignClass },
						el(
							'span',
							{ className: 'cl-watch-btn' },
							el('span', { className: 'cl-watch-icon' }, '▶'),
							el('span', null, attributes.label || 'Ver ahora')
						)
					),
					(isSelected || !attributes.url) && el(
						'div',
						{ className: 'cl-watch-editor-input' },
						el(TextControl, {
							label: __('Pega aquí el enlace para ver (abre en modal emergente)', 'hostinger-affiliate-theme'),
							type: 'url',
							value: attributes.url,
							placeholder: 'https://ejemplo.com/reproductor-o-video',
							onChange: function (val) { setAttributes({ url: val }); }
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
