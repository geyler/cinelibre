(function (wp) {
	var __ = wp.i18n.__;
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useRef = wp.element.useRef;
	var useEffect = wp.element.useEffect;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var SelectControl = wp.components.SelectControl;
	var TextControl = wp.components.TextControl;
	var useSelect = wp.data.useSelect;

	function htmlToEditableText(val) {
		if (!val) return '';
		var str = String(val);
		if (str.indexOf('<p') === -1 && str.indexOf('<br') === -1) {
			return str;
		}
		return str
			.replace(/<\/p>\s*<p[^>]*>/gi, '\n\n')
			.replace(/<br\s*\/?>/gi, '\n')
			.replace(/<\/?p[^>]*>/gi, '')
			.trim();
	}

	registerBlockType('orbital/synopsis', {
		title: __('Sinopsis / Biografía', 'hostinger-affiliate-theme'),
		description: __('Tarjeta de Sinopsis para series/películas o Biografía automática cuando se usa en un Actor.', 'hostinger-affiliate-theme'),
		icon: 'book-alt',
		category: 'orbital',
		attributes: {
			title: { type: 'string', default: '' },
			content: { type: 'string', default: '' },
			mode: { type: 'string', default: 'auto' }
		},

		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var textareaRef = useRef(null);

			var postType = useSelect(function (select) {
				var editor = select('core/editor');
				return editor && editor.getCurrentPostType ? editor.getCurrentPostType() : 'post';
			}, []);

			var isActor = attributes.mode === 'biography' || (attributes.mode === 'auto' && postType === 'actor');
			var defaultTitle = isActor ? __('Biografía', 'hostinger-affiliate-theme') : __('Sinopsis', 'hostinger-affiliate-theme');
			var editableVal = htmlToEditableText(attributes.content);

			useEffect(function () {
				var ta = textareaRef.current;
				if (!ta) return;
				ta.style.height = 'auto';
				ta.style.height = Math.max(110, ta.scrollHeight + 4) + 'px';
			}, [editableVal]);

			var inspector = el(
				InspectorControls,
				null,
				el(
					PanelBody,
					{ title: __('Configuración', 'hostinger-affiliate-theme'), initialOpen: true },
					el(SelectControl, {
						label: __('Modo de tarjeta', 'hostinger-affiliate-theme'),
						value: attributes.mode,
						options: [
							{ label: 'Automático (según tipo de entrada)', value: 'auto' },
							{ label: 'Sinopsis (Serie / Película)', value: 'synopsis' },
							{ label: 'Biografía (Actor)', value: 'biography' }
						],
						onChange: function (val) { setAttributes({ mode: val }); }
					}),
					el(TextControl, {
						label: __('Título personalizado (opcional)', 'hostinger-affiliate-theme'),
						value: attributes.title,
						placeholder: defaultTitle,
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
					{ className: 'cl-details-card' },
					el(
						'div',
						{ className: 'cl-details-header', style: { display: 'flex', alignItems: 'center', gap: '8px' } },
						el('span', { className: 'cl-details-icon' + (isActor ? ' cl-details-icon--actor' : '') }, isActor ? '★' : '📖'),
						el('h2', { className: 'cl-details-title', style: { margin: 0, padding: 0, border: 0, position: 'static' } }, attributes.title || defaultTitle)
					),
					el(
						'div',
						{ className: 'cl-synopsis-body' },
						el('textarea', {
							ref: textareaRef,
							value: editableVal,
							rows: 5,
							placeholder: isActor
								? __('Escribe aquí la biografía, trayectoria y datos destacados del actor...', 'hostinger-affiliate-theme')
								: __('Escribe aquí la sinopsis de la serie o película...', 'hostinger-affiliate-theme'),
							style: {
								width: '100%',
								minHeight: '110px',
								padding: '10px 12px',
								border: '1px solid #e2e8f0',
								borderRadius: '8px',
								background: '#f8fafc',
								color: '#1e293b',
								fontSize: '0.96rem',
								lineHeight: '1.7',
								fontFamily: 'inherit',
								resize: 'vertical',
								boxSizing: 'border-box'
							},
							onChange: function (e) {
								setAttributes({ content: e.target.value });
							}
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
