(function (wp) {
	var __ = wp.i18n.__;
	var el = wp.element.createElement;
	var useState = wp.element.useState;
	var registerBlockType = wp.blocks.registerBlockType;
	var MediaUpload = wp.blockEditor.MediaUpload;
	var MediaUploadCheck = wp.blockEditor.MediaUploadCheck;
	var Button = wp.components.Button;
	var useSelect = wp.data.useSelect;
	var useDispatch = wp.data.useDispatch;

	registerBlockType('orbital/post-hero', {
		title: __('Hero del Artículo (Foto, Título, CTA y Categorías)', 'hostinger-affiliate-theme'),
		description: __('Edita directamente la foto destacada, título, descripción, botón Ver ahora, categorías y etiquetas como se ven en la web.', 'hostinger-affiliate-theme'),
		icon: 'cover-image',
		category: 'orbital',
		supports: {
			multiple: false,
			html: false,
			align: ['full', 'wide']
		},

		edit: function () {
			var dispatchEditor = useDispatch('core/editor');
			var editPost = dispatchEditor.editPost;
			var openSidebar = useDispatch('core/edit-post') ? useDispatch('core/edit-post').openGeneralSidebar : null;

			var showCatsState = useState(false);
			var showCats = showCatsState[0];
			var setShowCats = showCatsState[1];

			var data = useSelect(function (select) {
				var editor = select('core/editor');
				var core = select('core');

				var title = editor.getEditedPostAttribute('title') || '';
				var excerpt = editor.getEditedPostAttribute('excerpt') || '';
				var featuredId = editor.getEditedPostAttribute('featured_media') || 0;
				var meta = editor.getEditedPostAttribute('meta') || {};
				var catIds = editor.getEditedPostAttribute('categories') || [];
				var tagIds = editor.getEditedPostAttribute('tags') || [];

				var media = featuredId ? core.getMedia(featuredId) : null;
				var allCats = core.getEntityRecords('taxonomy', 'category', { per_page: 50 }) || [];
				var postTags = tagIds.length
					? (core.getEntityRecords('taxonomy', 'post_tag', { include: tagIds, per_page: 20 }) || [])
					: [];

				return {
					title: title,
					excerpt: excerpt,
					featuredId: featuredId,
					featuredUrl: media ? media.source_url : '',
					meta: meta,
					catIds: catIds,
					allCats: allCats,
					postTags: postTags
				};
			}, []);

			var watchUrl = data.meta._cinelibre_watch_url || '';
			var watchLabel = data.meta._cinelibre_watch_label || 'Ver ahora';
			var shortTitle = data.meta._cinelibre_short_title || '';

			function updateMeta(key, value) {
				var nextMeta = Object.assign({}, data.meta);
				nextMeta[key] = value;
				editPost({ meta: nextMeta });
			}

			function toggleCategory(catId) {
				var current = data.catIds.slice();
				var idx = current.indexOf(catId);
				if (idx > -1) {
					current.splice(idx, 1);
				} else {
					current.push(catId);
				}
				editPost({ categories: current });
			}

			var selectedCats = data.allCats.filter(function (c) {
				return data.catIds.indexOf(c.id) !== -1;
			});

			var heroStyle = data.featuredUrl
				? { backgroundImage: 'url("' + data.featuredUrl + '")' }
				: {};

			return el(
				'div',
				{ className: 'cl-editor-post-hero' + (data.featuredUrl ? ' has-bg' : ''), style: heroStyle },
				el('div', { className: 'cl-editor-post-hero__scrim' }),
				el(
					'div',
					{ className: 'cl-editor-post-hero__inner' },

					// Top bar: Featured Image Picker + Category/Tag Pills
					el(
						'div',
						{ className: 'cl-editor-post-hero__top' },
						el(
							'div',
							{ className: 'cl-editor-post-hero__tax' },
							selectedCats.length > 0
								? selectedCats.map(function (c) {
									return el('span', { key: c.id, className: 'cl-hero-pill cl-hero-pill--cat' }, c.name);
								})
								: el('span', { className: 'cl-hero-pill cl-hero-pill--empty' }, __('Sin categoría', 'hostinger-affiliate-theme')),
							data.postTags.map(function (t) {
								return el('span', { key: t.id, className: 'cl-hero-pill cl-hero-pill--tag' }, '#' + t.name);
							}),
							el(
								'button',
								{
									type: 'button',
									className: 'cl-hero-pill cl-hero-pill--action',
									onClick: function () { setShowCats(!showCats); }
								},
								showCats ? '✕ Cerrar categorías' : '+ Categorías'
							),
							openSidebar && el(
								'button',
								{
									type: 'button',
									className: 'cl-hero-pill cl-hero-pill--action',
									onClick: function () { openSidebar('edit-post/document'); }
								},
								'+ Etiquetas'
							)
						),
						el(
							MediaUploadCheck,
							null,
							el(MediaUpload, {
								onSelect: function (img) { editPost({ featured_media: img.id }); },
								allowedTypes: ['image'],
								value: data.featuredId,
								render: function (obj) {
									return el(
										Button,
										{
											variant: 'secondary',
											className: 'cl-hero-media-btn',
											icon: 'format-image',
											onClick: obj.open
										},
										data.featuredUrl
											? __('Cambiar foto destacada', 'hostinger-affiliate-theme')
											: __('Subir foto destacada', 'hostinger-affiliate-theme')
									);
								}
							})
						)
					),

					// Inline Category Selector Drawer
					showCats && el(
						'div',
						{ className: 'cl-editor-post-hero__cat-drawer' },
						data.allCats.map(function (cat) {
							var active = data.catIds.indexOf(cat.id) !== -1;
							return el(
								'button',
								{
									key: cat.id,
									type: 'button',
									className: 'cl-cat-chip' + (active ? ' is-active' : ''),
									onClick: function () { toggleCategory(cat.id); }
								},
								(active ? '✓ ' : '+ ') + cat.name
							);
						})
					),

					// Short Series/Movie Name (used in clusters & cards)
					el(
						'div',
						{ className: 'cl-editor-post-hero__short-wrap' },
						el('span', { className: 'cl-editor-post-hero__short-badge' }, __('Nombre en clusters:', 'hostinger-affiliate-theme')),
						el('input', {
							type: 'text',
							className: 'cl-editor-post-hero__short-input',
							value: shortTitle,
							placeholder: __('Nombre de la serie o película (ej: Cuando encuentre la Luna)...', 'hostinger-affiliate-theme'),
							onChange: function (e) { updateMeta('_cinelibre_short_title', e.target.value); }
						})
					),

					// Direct H1 Title Input (syncs with WordPress Post Title)
					el('input', {
						type: 'text',
						className: 'cl-editor-post-hero__title',
						value: data.title,
						placeholder: __('Título SEO del post (H1)...', 'hostinger-affiliate-theme'),
						onChange: function (e) { editPost({ title: e.target.value }); }
					}),

					// Direct Short Description Input (syncs with WordPress Excerpt)
					el('textarea', {
						rows: 2,
						className: 'cl-editor-post-hero__desc',
						value: data.excerpt,
						placeholder: __('Breve descripción o sinopsis que aparecerá en el Hero...', 'hostinger-affiliate-theme'),
						onChange: function (e) { editPost({ excerpt: e.target.value }); }
					}),

					// Integrated CTA Button + Watch URL Input
					el(
						'div',
						{ className: 'cl-editor-post-hero__cta-row' },
						el(
							'span',
							{ className: 'cl-editor-post-hero__cta-preview' },
							el('span', null, '▶'),
							el('input', {
								type: 'text',
								className: 'cl-editor-post-hero__cta-label',
								value: watchLabel,
								onChange: function (e) { updateMeta('_cinelibre_watch_label', e.target.value); }
							})
						),
						el('input', {
							type: 'url',
							className: 'cl-editor-post-hero__cta-url',
							value: watchUrl,
							placeholder: __('Pega aquí el enlace de "Ver ahora" (abre en nueva pestaña)...', 'hostinger-affiliate-theme'),
							onChange: function (e) { updateMeta('_cinelibre_watch_url', e.target.value); }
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
