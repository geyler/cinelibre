(function ($) {
	$(document).ready(function () {
		var $box = $('.cl-seo-box');
		if (!$box.length) return;

		var baseCrumb = $box.data('base-crumb') || '';
		var defaults = $box.data('defaults') || {};

		// Tabs
		$box.on('click', '.cl-seo-tab', function () {
			var tab = $(this).data('tab');
			$box.find('.cl-seo-tab').removeClass('is-active');
			$(this).addClass('is-active');
			$box.find('.cl-seo-panel').removeClass('is-active');
			$box.find('.cl-seo-panel[data-panel="' + tab + '"]').addClass('is-active');
			if (tab === 'schema') {
				updateJsonPreview();
			}
		});

		// Desktop / Mobile SERP toggle
		$box.on('click', '.cl-serp-device-btn', function () {
			var dev = $(this).data('device');
			$box.find('.cl-serp-device-btn').removeClass('is-active');
			$(this).addClass('is-active');
			$('#cl-serp-preview').removeClass('is-desktop is-mobile').addClass('is-' + dev);
		});

		function updateMeter($input, $counter, $bar, max, idealMin) {
			var len = ($input.val() || '').length;
			$counter.text(len + ' / ' + max);
			var pct = Math.min(100, Math.round((len / max) * 100));
			var color = '#1877F2';
			if (len === 0 || len > max) color = '#dc2626';
			else if (len < idealMin) color = '#f59e0b';
			$bar.css({ width: pct + '%', backgroundColor: color });
		}

		function syncSerp() {
			var title = $('#cl-seo-title-input').val() || defaults.title || 'Título del artículo';
			var desc = $('#cl-seo-desc-input').val() || defaults.description || 'Añade una meta descripción para ver cómo aparecerá en Google...';
			var slug = ($('#cl-seo-slug-input').val() || 'tu-enlace').toLowerCase().replace(/[^a-z0-9-]+/g, '-');

			$('#cl-serp-title').text(title);
			$('#cl-serp-desc').text(desc);
			$('#cl-serp-url').text(baseCrumb + ' › ' + slug);

			updateMeter($('#cl-seo-title-input'), $('#cl-seo-title-counter'), $('#cl-seo-title-bar'), 60, 30);
			updateMeter($('#cl-seo-desc-input'), $('#cl-seo-desc-counter'), $('#cl-seo-desc-bar'), 160, 70);
		}

		$('#cl-seo-title-input, #cl-seo-desc-input, #cl-seo-slug-input').on('input', syncSerp);
		syncSerp();

		// Dedicated Google / Social Image Picker
		var frame;
		$('#cl-seo-pick-img').on('click', function (e) {
			e.preventDefault();
			if (frame) {
				frame.open();
				return;
			}
			frame = wp.media({
				title: 'Seleccionar imagen principal para Google / Redes',
				button: { text: 'Usar esta imagen' },
				multiple: false
			});
			frame.on('select', function () {
				var att = frame.state().get('selection').first().toJSON();
				var url = (att.sizes && att.sizes.medium) ? att.sizes.medium.url : att.url;
				$('#cl-seo-image-id').val(att.id);
				$('#cl-seo-img-preview-box').html('<img src="' + url + '" alt="" />');
				$('#cl-seo-clear-img').show();
				$('#cl-serp-thumb').attr('src', url);
				$('#cl-serp-thumb-wrap').removeClass('is-empty');
			});
			frame.open();
		});

		$('#cl-seo-clear-img').on('click', function () {
			$('#cl-seo-image-id').val('0');
			$('#cl-seo-img-preview-box').html('<span>Sin imagen</span>');
			$(this).hide();
			$('#cl-serp-thumb').attr('src', '');
			$('#cl-serp-thumb-wrap').addClass('is-empty');
		});

		// Schema Key-Value Editor
		function updateJsonPreview() {
			var obj = { '@context': 'https://schema.org' };
			$('#cl-schema-rows .cl-schema-row').each(function () {
				var k = $.trim($(this).find('.cl-schema-key').val());
				var v = $.trim($(this).find('.cl-schema-val').val());
				if (k && v) {
					obj[k] = v;
				}
			});
			$('#cl-schema-json-code').text(JSON.stringify(obj, null, 2));
		}

		function appendSchemaRow(k, v) {
			var $row = $(
				'<div class="cl-schema-row">' +
					'<input type="text" class="cl-schema-key" name="cinelibre_schema_key[]" placeholder="Clave (ej: director, genre...)" />' +
					'<input type="text" class="cl-schema-val" name="cinelibre_schema_val[]" placeholder="Valor..." />' +
					'<button type="button" class="button cl-schema-remove" aria-label="Eliminar fila">&times;</button>' +
				'</div>'
			);
			$row.find('.cl-schema-key').val(k || '');
			$row.find('.cl-schema-val').val(v || '');
			$('#cl-schema-rows').append($row);
		}

		$('#cl-schema-add').on('click', function () {
			appendSchemaRow('', '');
			updateJsonPreview();
		});

		$('#cl-schema-rows').on('click', '.cl-schema-remove', function () {
			$(this).closest('.cl-schema-row').remove();
			updateJsonPreview();
		});

		$('#cl-schema-rows').on('input', 'input', updateJsonPreview);

		$('#cl-schema-regen').on('click', function () {
			if (!defaults.schema || !defaults.schema.length) return;
			$('#cl-schema-rows').empty();
			defaults.schema.forEach(function (r) {
				appendSchemaRow(r.key, r.value);
			});
			updateJsonPreview();
		});

		updateJsonPreview();
	});
})(jQuery);
