(function (wp) {
	var __ = wp.i18n.__;
	var el = wp.element.createElement;
	var Fragment = wp.element.Fragment;
	var useState = wp.element.useState;
	var registerBlockType = wp.blocks.registerBlockType;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var BlockControls = wp.blockEditor.BlockControls;
	var MediaUpload = wp.blockEditor.MediaUpload;
	var MediaUploadCheck = wp.blockEditor.MediaUploadCheck;
	var PanelBody = wp.components.PanelBody;
	var ToggleControl = wp.components.ToggleControl;
	var RangeControl = wp.components.RangeControl;
	var SelectControl = wp.components.SelectControl;
	var TextControl = wp.components.TextControl;
	var FocalPointPicker = wp.components.FocalPointPicker;
	var ToolbarGroup = wp.components.ToolbarGroup;
	var ToolbarButton = wp.components.ToolbarButton;
	var Button = wp.components.Button;
	var Placeholder = wp.components.Placeholder;

	registerBlockType('orbital/slider', {
		title: __('Slider / Carrusel', 'hostinger-affiliate-theme'),
		description: __('Sube o selecciona 2 o más imágenes (2:1 en PC, 1:1 en móvil) con encuadre por foto.', 'hostinger-affiliate-theme'),
		icon: 'images-alt2',
		category: 'orbital',
		attributes: {
			images: { type: 'array', default: [] },
			autoplay: { type: 'boolean', default: true },
			interval: { type: 'number', default: 4500 },
			ratio: { type: 'string', default: 'responsive' },
			showDots: { type: 'boolean', default: true }
		},

		edit: function (props) {
			var attributes = props.attributes;
			var setAttributes = props.setAttributes;
			var isSelected = props.isSelected;
			var images = attributes.images || [];

			var activeState = useState(0);
			var activeIndex = activeState[0];
			var setActiveIndex = activeState[1];

			var previewModeState = useState('desktop'); // 'desktop' (2:1) | 'mobile' (1:1)
			var previewMode = previewModeState[0];
			var setPreviewMode = previewModeState[1];

			var showCropperState = useState(false);
			var showCropper = showCropperState[0];
			var setShowCropper = showCropperState[1];

			if (images.length > 0 && activeIndex >= images.length) {
				activeIndex = images.length - 1;
			}

			function onSelectImages(selected) {
				var existingById = {};
				images.forEach(function (item) {
					if (item.id) existingById[item.id] = item;
				});

				var mapped = selected.map(function (img) {
					var prev = existingById[img.id];
					return {
						id: img.id,
						url: img.url,
						alt: img.alt || img.title || '',
						caption: prev && typeof prev.caption === 'string' ? prev.caption : (img.caption || ''),
						focalPoint: prev && prev.focalPoint ? prev.focalPoint : { x: 0.5, y: 0.5 }
					};
				});
				setAttributes({ images: mapped });
				setActiveIndex(0);
			}

			function onReplaceSingleImage(index, img) {
				var copy = images.slice();
				var prev = copy[index] || {};
				copy[index] = {
					id: img.id,
					url: img.url,
					alt: img.alt || img.title || '',
					caption: prev.caption || img.caption || '',
					focalPoint: { x: 0.5, y: 0.5 }
				};
				setAttributes({ images: copy });
			}

			function updateCaption(index, value) {
				var copy = images.slice();
				copy[index] = Object.assign({}, copy[index], { caption: value });
				setAttributes({ images: copy });
			}

			function updateFocalPoint(index, focal) {
				var fx = parseFloat(focal && focal.x);
				var fy = parseFloat(focal && focal.y);
				if (isNaN(fx)) fx = 0.5;
				if (isNaN(fy)) fy = 0.5;
				fx = Math.max(0, Math.min(1, fx));
				fy = Math.max(0, Math.min(1, fy));
				var copy = images.slice();
				copy[index] = Object.assign({}, copy[index], {
					focalPoint: { x: fx, y: fy }
				});
				setAttributes({ images: copy });
			}

			function moveImage(index, dir) {
				var next = index + dir;
				if (next < 0 || next >= images.length) return;
				var copy = images.slice();
				var temp = copy[index];
				copy[index] = copy[next];
				copy[next] = temp;
				setAttributes({ images: copy });
				setActiveIndex(next);
			}

			function removeImage(index) {
				var copy = images.slice();
				copy.splice(index, 1);
				setAttributes({ images: copy });
				setActiveIndex(Math.max(0, Math.min(index, copy.length - 1)));
			}

			function goSlide(delta) {
				if (!images.length) return;
				setActiveIndex((activeIndex + delta + images.length) % images.length);
			}

			var currentImg = images[activeIndex] || images[0] || null;
			var currentFocal = (currentImg && currentImg.focalPoint) ? currentImg.focalPoint : { x: 0.5, y: 0.5 };

			var inspector = el(
				InspectorControls,
				null,
				currentImg && FocalPointPicker && el(
					PanelBody,
					{ title: __('Encuadre de la foto ' + (activeIndex + 1), 'hostinger-affiliate-theme'), initialOpen: true },
					el(FocalPointPicker, {
						label: __('Arrastra para elegir qué zona se verá', 'hostinger-affiliate-theme'),
						url: currentImg.url,
						value: currentFocal,
						onChange: function (val) { updateFocalPoint(activeIndex, val); }
					}),
					el(
						'div',
						{ style: { marginTop: '8px', display: 'flex', justifyContent: 'space-between', alignItems: 'center' } },
						el('span', { style: { fontSize: '12px', color: '#64748b' } },
							Math.round(currentFocal.x * 100) + '% X · ' + Math.round(currentFocal.y * 100) + '% Y'
						),
						el(Button, {
							isSmall: true,
							variant: 'secondary',
							onClick: function () { updateFocalPoint(activeIndex, { x: 0.5, y: 0.5 }); }
						}, __('Centrar', 'hostinger-affiliate-theme'))
					)
				),
				el(
					PanelBody,
					{ title: __('Configuración del Carrusel', 'hostinger-affiliate-theme'), initialOpen: !currentImg },
					el(SelectControl, {
						label: __('Proporción (Aspect Ratio)', 'hostinger-affiliate-theme'),
						value: attributes.ratio || 'responsive',
						options: [
							{ label: 'Automático (2:1 PC / 1:1 Móvil)', value: 'responsive' },
							{ label: '2:1 (Panorámico fijo)', value: '2/1' },
							{ label: '16:9 (Cine estándar)', value: '16/9' },
							{ label: '1:1 (Cuadrado fijo)', value: '1/1' },
							{ label: '4:3 (Clásico)', value: '4/3' },
							{ label: '2:3 (Póster)', value: '2/3' }
						],
						onChange: function (val) { setAttributes({ ratio: val }); }
					}),
					el(ToggleControl, {
						label: __('Reproducción automática', 'hostinger-affiliate-theme'),
						checked: attributes.autoplay,
						onChange: function (val) { setAttributes({ autoplay: val }); }
					}),
					attributes.autoplay && el(RangeControl, {
						label: __('Intervalo (ms)', 'hostinger-affiliate-theme'),
						value: attributes.interval,
						min: 2000,
						max: 10000,
						step: 500,
						onChange: function (val) { setAttributes({ interval: val }); }
					}),
					el(ToggleControl, {
						label: __('Mostrar indicadores (puntos)', 'hostinger-affiliate-theme'),
						checked: attributes.showDots,
						onChange: function (val) { setAttributes({ showDots: val }); }
					})
				)
			);

			var galleryButton = el(
				MediaUploadCheck,
				null,
				el(MediaUpload, {
					onSelect: onSelectImages,
					allowedTypes: ['image'],
					multiple: true,
					gallery: true,
					value: images.map(function (i) { return i.id; }),
					render: function (obj) {
						return el(
							Button,
							{ variant: 'primary', onClick: obj.open },
							images.length > 0
								? __('Editar / Agregar Fotos (' + images.length + ')', 'hostinger-affiliate-theme')
								: __('Seleccionar o Subir Fotos', 'hostinger-affiliate-theme')
						);
					}
				})
			);

			if (!images.length) {
				return el(
					Fragment,
					null,
					inspector,
					el(
						Placeholder,
						{
							icon: 'images-alt2',
							label: __('Slider / Carrusel (2:1 PC · 1:1 Móvil)', 'hostinger-affiliate-theme'),
							instructions: __('Sube o selecciona 2 o más fotos. Luego podrás encuadrar qué parte de cada imagen se muestra.', 'hostinger-affiliate-theme')
						},
						galleryButton
					)
				);
			}

			var effectiveRatio = (attributes.ratio && attributes.ratio !== 'responsive')
				? attributes.ratio
				: (previewMode === 'mobile' ? '1/1' : '2/1');

			var blockToolbar = el(
				BlockControls,
				null,
				el(
					ToolbarGroup,
					null,
					el(MediaUploadCheck, null, el(MediaUpload, {
						onSelect: function (img) { onReplaceSingleImage(activeIndex, img); },
						allowedTypes: ['image'],
						value: currentImg.id,
						render: function (obj) {
							return el(ToolbarButton, {
								icon: 'format-image',
								label: __('Cambiar esta imagen', 'hostinger-affiliate-theme'),
								onClick: obj.open
							});
						}
					})),
					el(ToolbarButton, {
						icon: 'image-crop',
						label: __('Encuadrar fragmento visible', 'hostinger-affiliate-theme'),
						isPressed: showCropper,
						onClick: function () { setShowCropper(!showCropper); }
					}),
					el(ToolbarButton, {
						icon: 'arrow-left-alt2',
						label: __('Mover diapositiva a la izquierda', 'hostinger-affiliate-theme'),
						disabled: activeIndex === 0,
						onClick: function () { moveImage(activeIndex, -1); }
					}),
					el(ToolbarButton, {
						icon: 'arrow-right-alt2',
						label: __('Mover diapositiva a la derecha', 'hostinger-affiliate-theme'),
						disabled: activeIndex === images.length - 1,
						onClick: function () { moveImage(activeIndex, 1); }
					}),
					el(ToolbarButton, {
						icon: 'trash',
						label: __('Eliminar esta imagen', 'hostinger-affiliate-theme'),
						onClick: function () { removeImage(activeIndex); }
					})
				),
				el(
					ToolbarGroup,
					null,
					el(ToolbarButton, {
						icon: 'desktop',
						label: __('Vista previa PC (2:1)', 'hostinger-affiliate-theme'),
						isPressed: previewMode === 'desktop',
						onClick: function () { setPreviewMode('desktop'); }
					}),
					el(ToolbarButton, {
						icon: 'smartphone',
						label: __('Vista previa Móvil (1:1)', 'hostinger-affiliate-theme'),
						isPressed: previewMode === 'mobile',
						onClick: function () { setPreviewMode('mobile'); }
					})
				)
			);

			return el(
				Fragment,
				null,
				inspector,
				blockToolbar,
				el(
					'div',
					{ className: 'hitv-slider-editor-wrap' },
					el(
						'div',
						{
							className: 'hitv-slider hitv-slider-editor-preview' + (previewMode === 'mobile' ? ' is-mobile-preview' : ''),
							style: { '--slider-ratio': effectiveRatio }
						},
						el(
							'div',
							{
								className: 'hitv-slider-track',
								style: { transform: 'translateX(-' + (activeIndex * 100) + '%)' }
							},
							images.map(function (img, idx) {
								var fp = img.focalPoint || { x: 0.5, y: 0.5 };
								var fx = isNaN(parseFloat(fp.x)) ? 50 : Math.round(parseFloat(fp.x) * 100);
								var fy = isNaN(parseFloat(fp.y)) ? 50 : Math.round(parseFloat(fp.y) * 100);
								var pos = fx + '% ' + fy + '%';
								return el(
									'figure',
									{ key: img.id || idx, className: 'hitv-slide' + (idx === activeIndex ? ' is-active' : '') },
									el('img', {
										src: img.url,
										alt: img.alt || '',
										className: 'hitv-slide-img',
										style: { objectPosition: pos, width: '100%', height: '100%', objectFit: 'cover' }
									}),
									img.caption && el('figcaption', { className: 'hitv-slide-caption' }, img.caption)
								);
							})
						),
						isSelected && el(
							'div',
							{ className: 'hitv-editor-floating-bar', onClick: function (e) { e.stopPropagation(); } },
							el(Button, {
								isSmall: true,
								variant: showCropper ? 'primary' : 'secondary',
								icon: 'image-crop',
								onClick: function () { setShowCropper(!showCropper); }
							}, __('Encuadrar', 'hostinger-affiliate-theme')),
							el(MediaUploadCheck, null, el(MediaUpload, {
								onSelect: function (img) { onReplaceSingleImage(activeIndex, img); },
								allowedTypes: ['image'],
								value: currentImg.id,
								render: function (obj) {
									return el(Button, {
										isSmall: true,
										icon: 'edit',
										onClick: obj.open
									}, __('Cambiar', 'hostinger-affiliate-theme'));
								}
							})),
							el(Button, {
								isSmall: true,
								isDestructive: true,
								icon: 'trash',
								onClick: function () { removeImage(activeIndex); }
							}, __('Eliminar', 'hostinger-affiliate-theme'))
						),
						images.length > 1 && el(
							Fragment,
							null,
							el('button', {
								type: 'button',
								className: 'hitv-slider-btn hitv-slider-prev',
								onClick: function (e) { e.stopPropagation(); goSlide(-1); }
							}, '‹'),
							el('button', {
								type: 'button',
								className: 'hitv-slider-btn hitv-slider-next',
								onClick: function (e) { e.stopPropagation(); goSlide(1); }
							}, '›'),
							attributes.showDots && el(
								'div',
								{ className: 'hitv-slider-dots', onClick: function (e) { e.stopPropagation(); } },
								images.map(function (img, idx) {
									return el('button', {
										key: idx,
										type: 'button',
										className: 'hitv-slider-dot' + (idx === activeIndex ? ' is-active' : ''),
										onClick: function () { setActiveIndex(idx); }
									});
								})
							)
						)
					),
					isSelected && showCropper && FocalPointPicker && el(
						'div',
						{ className: 'hitv-editor-focal-panel' },
						el('div', { style: { display: 'flex', justifyContent: 'space-between', alignItems: 'center', marginBottom: '8px' } },
							el('strong', null, __('Ajustar fragmento visible — Foto ' + (activeIndex + 1) + ' (' + (previewMode === 'mobile' ? 'Móvil 1:1' : 'PC 2:1') + ')', 'hostinger-affiliate-theme')),
							el('div', { style: { display: 'flex', gap: '6px' } },
								el(Button, { isSmall: true, variant: previewMode === 'desktop' ? 'primary' : 'secondary', onClick: function () { setPreviewMode('desktop'); } }, 'PC 2:1'),
								el(Button, { isSmall: true, variant: previewMode === 'mobile' ? 'primary' : 'secondary', onClick: function () { setPreviewMode('mobile'); } }, 'Móvil 1:1'),
								el(Button, { isSmall: true, variant: 'secondary', onClick: function () { updateFocalPoint(activeIndex, { x: 0.5, y: 0.5 }); } }, 'Centrar')
							)
						),
						el(FocalPointPicker, {
							url: currentImg.url,
							value: currentFocal,
							onChange: function (val) { updateFocalPoint(activeIndex, val); }
						})
					),
					isSelected && el(
						'div',
						{ className: 'hitv-editor-footer-controls' },
						el('div', { className: 'hitv-editor-caption-field' },
							el(TextControl, {
								label: __('Texto / Leyenda de la foto ' + (activeIndex + 1) + ' de ' + images.length, 'hostinger-affiliate-theme'),
								value: currentImg.caption || '',
								placeholder: __('Opcional: escribe un título o descripción...', 'hostinger-affiliate-theme'),
								onChange: function (val) { updateCaption(activeIndex, val); }
							})
						),
						el('div', { className: 'hitv-editor-thumbs' },
							images.map(function (img, idx) {
								return el(
									'button',
									{
										key: img.id || idx,
										type: 'button',
										className: 'hitv-editor-thumb' + (idx === activeIndex ? ' is-active' : ''),
										onClick: function () { setActiveIndex(idx); }
									},
									el('img', { src: img.url, alt: img.alt || '' })
								);
							}),
							galleryButton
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
