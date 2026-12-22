(function (wp) {
	var __ = wp.i18n.__;
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var RichText = wp.blockEditor.RichText;
	var InnerBlocks = wp.blockEditor.InnerBlocks;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;

	var ICON_OPTIONS = [
		{ label: 'Información (i)', value: 'info' },
		{ label: 'Premios / Reconocimientos', value: 'award' },
		{ label: 'Curiosidades / Destacado', value: 'sparkles' },
		{ label: 'Filmografía / Cine', value: 'film' },
		{ label: 'Biografía / Texto', value: 'book' },
		{ label: 'Perfil / Actor', value: 'user' }
	];

	var ICON_EMOJI = {
		info: 'ℹ️',
		award: '🏆',
		sparkles: '✨',
		film: '🎬',
		book: '📖',
		user: '👤'
	};

	registerBlockType('orbital/custom-box', {
		title: __('Recuadro Personalizado', 'hostinger-affiliate-theme'),
		description: __('Recuadro limpio con titular editable (H2) y contenido libre debajo (párrafos, listas, premios, curiosidades, etc.).', 'hostinger-affiliate-theme'),
		icon: 'welcome-write-blog',
		category: 'orbital',
		attributes: {
			title: { type: 'string', default: 'Información destacada' },
			icon: { type: 'string', default: 'info' }
		},

		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var iconKey = attributes.icon || 'info';

			return el(
				Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __('Estilo del Recuadro', 'hostinger-affiliate-theme'), initialOpen: true },
						el(SelectControl, {
							label: __('Icono del titular', 'hostinger-affiliate-theme'),
							value: iconKey,
							options: ICON_OPTIONS,
							onChange: function (val) { setAttributes({ icon: val }); }
						})
					)
				),
				el(
					'div',
					{ className: 'cl-details-card cl-custom-box-card cl-details-card--editor' },
					el(
						'div',
						{ className: 'cl-details-header' },
						el(
							'span',
							{ className: 'cl-details-icon' + (iconKey === 'user' ? ' cl-details-icon--actor' : '') },
							ICON_EMOJI[iconKey] || 'ℹ️'
						),
						el(RichText, {
							tagName: 'h2',
							className: 'cl-details-title',
							value: attributes.title,
							allowedFormats: [],
							placeholder: __('Escribe el titular del recuadro...', 'hostinger-affiliate-theme'),
							onChange: function (val) { setAttributes({ title: val }); }
						})
					),
					el(
						'div',
						{ className: 'cl-synopsis-body cl-custom-box-body' },
						el(InnerBlocks, {
							template: [
								['core/paragraph', { placeholder: __('Escribe aquí el contenido libre (párrafos, listas, premios, curiosidades)...', 'hostinger-affiliate-theme') }]
							],
							templateLock: false
						})
					)
				)
			);
		},

		save: function () {
			return el(InnerBlocks.Content, null);
		}
	});
})(window.wp);
