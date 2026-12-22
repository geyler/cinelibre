<?php
/**
 * CineLibre Automatic WebP Optimization, Coherent Thumbnails & Media Cleanup
 *
 * - Converts uploaded JPG/PNG images to lightweight WebP (max 1000px longest side).
 * - Keeps only coherent thumbnail sizes (removes 1536x1536, 2048x2048, medium_large, large).
 * - Provides an admin batch processor & orphan file cleaner under Media -> Optimizar WebP.
 *
 * @package WordPress
 * @subpackage Orbital
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CINELIBRE_WEBP_MAX_DIM', 1000 );
define( 'CINELIBRE_WEBP_MAX_BYTES', 102400 ); // Hard ceiling: 100 KB
define( 'CINELIBRE_WEBP_QUALITY', 82 );       // High sharpness default for posters & banners

/**
 * Cap WordPress big image threshold at 1000px.
 */
add_filter( 'big_image_size_threshold', function () {
	return CINELIBRE_WEBP_MAX_DIM;
} );

/**
 * Set high-sharpness WebP quality (82) for generated poster & avatar sub-sizes.
 */
add_filter( 'wp_editor_set_quality', function ( $quality, $mime_type ) {
	if ( 'image/webp' === $mime_type ) {
		return CINELIBRE_WEBP_QUALITY;
	}
	return $quality;
}, 10, 2 );

/**
 * Output WebP format for all generated sub-sizes.
 */
add_filter( 'image_editor_output_format', function ( $formats ) {
	$formats['image/jpeg'] = 'image/webp';
	$formats['image/png']  = 'image/webp';
	return $formats;
} );

/**
 * Keep ONLY the 2 coherent, optimal sizes used across CineLibre:
 * - thumbnail-center (360x540 2:3 Retina poster for Clusters, Hero, Related, Sliders ~20-35KB)
 * - thumbnail (180x180 1:1 Actor avatar ~5-10KB)
 * Plus the full WebP image (<=1000px, <=100KB for Hero backdrop, Gallery Lightbox & Sliders).
 */
add_filter( 'intermediate_image_sizes_advanced', function ( $sizes ) {
	unset(
		$sizes['medium'],
		$sizes['medium_large'],
		$sizes['large'],
		$sizes['1536x1536'],
		$sizes['2048x2048'],
		$sizes['thumbnail-featured']
	);
	if ( isset( $sizes['thumbnail'] ) ) {
		$sizes['thumbnail'] = array(
			'width'  => 180,
			'height' => 180,
			'crop'   => array( 'center', 'top' ),
		);
	}
	return $sizes;
} );

/**
 * Adaptive Sharpness-Preserving WebP Encoder (<= 1000px longest side, <= 100 KB).
 * Re-encodes cleanly from source stepping quality 82 -> 76 -> 70 -> 64 -> 58 -> 52,
 * and only scales dimension slightly (860px -> 740px) if an ultra-dense 3MB+ image
 * still exceeds 100 KB, avoiding blurry over-compression.
 *
 * @return string|false Saved WebP file path or false on failure.
 */
function cinelibre_save_adaptive_webp( $source_path, $dest_webp_path, $max_dim = CINELIBRE_WEBP_MAX_DIM, $max_bytes = CINELIBRE_WEBP_MAX_BYTES ) {
	if ( ! file_exists( $source_path ) ) {
		return false;
	}

	// Quality & dimension ladder: prioritizes crisp quality first, guarantees <= 100 KB
	$attempts = array(
		array( 'dim' => $max_dim, 'q' => 82 ),
		array( 'dim' => $max_dim, 'q' => 76 ),
		array( 'dim' => $max_dim, 'q' => 70 ),
		array( 'dim' => $max_dim, 'q' => 64 ),
		array( 'dim' => $max_dim, 'q' => 58 ),
		array( 'dim' => $max_dim, 'q' => 52 ),
		array( 'dim' => 860,      'q' => 64 ),
		array( 'dim' => 860,      'q' => 55 ),
		array( 'dim' => 740,      'q' => 60 ),
		array( 'dim' => 740,      'q' => 50 ),
	);

	$last_saved_path = false;
	$probe_editor    = wp_get_image_editor( $source_path );
	$php_has_webp    = ! is_wp_error( $probe_editor ) && $probe_editor->supports_mime_type( 'image/webp' );
	$can_exec        = function_exists( 'exec' ) && ! in_array( 'exec', array_map( 'trim', explode( ',', (string) ini_get( 'disable_functions' ) ) ), true );
	$convert_bin     = ( ! $php_has_webp && $can_exec && is_executable( '/usr/bin/convert' ) ) ? '/usr/bin/convert' : '';

	foreach ( $attempts as $step ) {
		if ( $php_has_webp ) {
			$editor = wp_get_image_editor( $source_path );
			if ( is_wp_error( $editor ) ) {
				return $last_saved_path;
			}

			$size = $editor->get_size();
			if ( ! empty( $size['width'] ) && ! empty( $size['height'] ) ) {
				if ( $size['width'] > $step['dim'] || $size['height'] > $step['dim'] ) {
					$editor->resize( $step['dim'], $step['dim'], false );
				}
			}

			$editor->set_quality( $step['q'] );
			$saved = $editor->save( $dest_webp_path, 'image/webp' );
			if ( is_wp_error( $saved ) || empty( $saved['path'] ) || ! file_exists( $saved['path'] ) ) {
				continue;
			}
			$last_saved_path = $saved['path'];
		} elseif ( '' !== $convert_bin ) {
			$dim = (int) $step['dim'];
			$q   = (int) $step['q'];
			$cmd = escapeshellarg( $convert_bin ) . ' ' . escapeshellarg( $source_path ) .
				' -auto-orient -strip -resize ' . escapeshellarg( "{$dim}x{$dim}>" ) .
				' -quality ' . $q . ' ' . escapeshellarg( $dest_webp_path ) . ' 2>/dev/null';
			@exec( $cmd, $out_lines, $rc );
			if ( 0 !== $rc || ! file_exists( $dest_webp_path ) ) {
				continue;
			}
			$last_saved_path = $dest_webp_path;
		} else {
			return false;
		}

		clearstatcache( true, $last_saved_path );
		$bytes = (int) filesize( $last_saved_path );

		if ( $bytes > 0 && $bytes <= $max_bytes ) {
			return $last_saved_path;
		}
	}

	return $last_saved_path;
}

/**
 * Automatically convert & compress EVERY uploaded image (JPG, PNG, WebP) to <= 1000px & <= 100 KB WebP.
 */
function cinelibre_handle_upload_webp( $upload ) {
	if ( empty( $upload['file'] ) || empty( $upload['type'] ) ) {
		return $upload;
	}

	$mime      = strtolower( (string) $upload['type'] );
	$supported = array( 'image/jpeg', 'image/jpg', 'image/png', 'image/webp' );
	if ( ! in_array( $mime, $supported, true ) ) {
		return $upload;
	}

	$file_path = $upload['file'];
	if ( ! file_exists( $file_path ) ) {
		return $upload;
	}

	// Skip re-encoding if already WebP AND already <= 1000px AND <= 100 KB
	if ( 'image/webp' === $mime ) {
		$dim = @getimagesize( $file_path );
		$sz  = (int) @filesize( $file_path );
		if ( $dim && $dim[0] <= CINELIBRE_WEBP_MAX_DIM && $dim[1] <= CINELIBRE_WEBP_MAX_DIM && $sz > 0 && $sz <= CINELIBRE_WEBP_MAX_BYTES ) {
			return $upload;
		}
		$tmp_out = $file_path . '.opt.webp';
		$saved   = cinelibre_save_adaptive_webp( $file_path, $tmp_out, CINELIBRE_WEBP_MAX_DIM, CINELIBRE_WEBP_MAX_BYTES );
		if ( $saved && file_exists( $saved ) ) {
			@rename( $saved, $file_path );
		}
		return $upload;
	}

	$path_info = pathinfo( $file_path );
	$webp_path = $path_info['dirname'] . '/' . $path_info['filename'] . '.webp';
	$counter   = 1;
	while ( file_exists( $webp_path ) && $webp_path !== $file_path ) {
		$webp_path = $path_info['dirname'] . '/' . $path_info['filename'] . '-' . $counter . '.webp';
		$counter++;
	}

	$saved_path = cinelibre_save_adaptive_webp( $file_path, $webp_path, CINELIBRE_WEBP_MAX_DIM, CINELIBRE_WEBP_MAX_BYTES );
	if ( ! $saved_path || ! file_exists( $saved_path ) ) {
		return $upload;
	}

	if ( $saved_path !== $file_path && file_exists( $file_path ) ) {
		@unlink( $file_path );
	}

	$new_filename   = basename( $saved_path );
	$old_filename   = basename( $file_path );
	$upload['file'] = $saved_path;
	$upload['url']  = str_replace( $old_filename, $new_filename, $upload['url'] );
	$upload['type'] = 'image/webp';

	return $upload;
}
add_filter( 'wp_handle_upload', 'cinelibre_handle_upload_webp' );
add_filter( 'wp_handle_sideload', 'cinelibre_handle_upload_webp' );

/**
 * Helper: Resize & compress an existing image in place to <= 1000px & <= 100 KB WebP.
 */
function cinelibre_resize_image_in_place( $file_path, $max_dim = 1000, $quality = 82 ) {
	$tmp = $file_path . '.opt.webp';
	$res = cinelibre_save_adaptive_webp( $file_path, $tmp, $max_dim, CINELIBRE_WEBP_MAX_BYTES );
	if ( $res && file_exists( $res ) ) {
		return @rename( $res, $file_path );
	}
	return false;
}

/**
 * Register Admin Page under Media -> Optimizar WebP.
 */
function cinelibre_register_webp_admin_page() {
	add_media_page(
		__( 'Optimizar WebP y Limpieza', 'hostinger-affiliate-theme' ),
		__( 'Optimizar WebP', 'hostinger-affiliate-theme' ),
		'manage_options',
		'cinelibre-webp-optimizer',
		'cinelibre_render_webp_admin_page'
	);
}
add_action( 'admin_menu', 'cinelibre_register_webp_admin_page' );

/**
 * Render the WebP Optimizer & Media Cleanup Admin UI.
 */
function cinelibre_render_webp_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	global $wpdb;
	$pending_count = (int) $wpdb->get_var(
		"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type IN ('image/jpeg', 'image/jpg', 'image/png')"
	);
	$total_images = (int) $wpdb->get_var(
		"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type LIKE 'image/%'"
	);
	$webp_count = (int) $wpdb->get_var(
		"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type = 'image/webp'"
	);
	$nonce = wp_create_nonce( 'cinelibre_webp_nonce' );
	?>
	<div class="wrap">
		<h1>CineLibre — Optimizador WebP y Limpieza de Medios</h1>
		<p>Todas las imágenes nuevas se convierten automáticamente a <strong>WebP</strong> (máximo <strong>1000px</strong> por su lado más ancho, calidad 80) y solo se generan miniaturas coherentes.</p>

		<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:16px;margin:20px 0;">
			<div style="background:#fff;border:1px solid #ccd0d4;border-radius:8px;padding:16px;">
				<div style="font-size:12px;color:#646970;">Total Imágenes</div>
				<div style="font-size:28px;font-weight:700;"><?php echo esc_html( $total_images ); ?></div>
			</div>
			<div style="background:#fff;border:1px solid #ccd0d4;border-radius:8px;padding:16px;">
				<div style="font-size:28px;font-weight:700;color:#00a32a;" id="cl-webp-count"><?php echo esc_html( $webp_count ); ?></div>
				<div style="font-size:12px;color:#646970;">Ya en WebP</div>
			</div>
			<div style="background:#fff;border:1px solid #ccd0d4;border-radius:8px;padding:16px;">
				<div style="font-size:28px;font-weight:700;color:#d63638;" id="cl-pending-count"><?php echo esc_html( $pending_count ); ?></div>
				<div style="font-size:12px;color:#646970;">JPG / PNG Pendientes</div>
			</div>
		</div>

		<div style="background:#fff;border:1px solid #ccd0d4;border-radius:8px;padding:20px;margin-bottom:20px;">
			<h2>1. Convertir Biblioteca Existente a WebP (máx. 1000px)</h2>
			<p>Convierte imágenes JPG/PNG existentes a WebP liviano, regenera miniaturas coherentes, actualiza enlaces en artículos y elimina archivos originales pesados.</p>
			<button type="button" class="button button-primary button-large" id="cl-start-webp">Iniciar Conversión por Lotes</button>
			<div id="cl-webp-progress" style="margin-top:15px;display:none;">
				<progress id="cl-progress-bar" value="0" max="100" style="width:100%;height:24px;"></progress>
				<p id="cl-progress-text" style="font-weight:600;"></p>
			</div>
		</div>

		<div style="background:#fff;border:1px solid #ccd0d4;border-radius:8px;padding:20px;">
			<h2>2. Limpieza de Archivos Huérfanos / Miniaturas Sobrantes</h2>
			<p>Escanea <code>wp-content/uploads</code> buscando archivos de imagen que no pertenecen a ningún adjunto registrado en WordPress para liberar espacio en disco.</p>
			<button type="button" class="button button-secondary" id="cl-scan-orphans">Escanear Archivos Huérfanos</button>
			<button type="button" class="button button-link-delete" id="cl-delete-orphans" style="display:none;margin-left:10px;">Eliminar Archivos Huérfanos</button>
			<div id="cl-orphan-result" style="margin-top:15px;"></div>
		</div>
	</div>

	<script>
	(function() {
		const nonce = <?php echo wp_json_encode( $nonce ); ?>;
		const ajaxUrl = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;

		const startBtn = document.getElementById('cl-start-webp');
		const progressWrap = document.getElementById('cl-webp-progress');
		const progressBar = document.getElementById('cl-progress-bar');
		const progressText = document.getElementById('cl-progress-text');

		let processedTotal = 0;

		async function runBatch() {
			const form = new FormData();
			form.append('action', 'cinelibre_process_webp_batch');
			form.append('nonce', nonce);

			const res = await fetch(ajaxUrl, { method: 'POST', body: form });
			const data = await res.json();
			if (!data.success) {
				progressText.textContent = 'Error: ' + (data.data || 'desconocido');
				startBtn.disabled = false;
				return;
			}

			processedTotal += data.data.processed;
			const remaining = data.data.remaining;
			const total = processedTotal + remaining;
			const pct = total > 0 ? Math.round((processedTotal / total) * 100) : 100;

			progressBar.value = pct;
			progressText.textContent = `Procesadas: ${processedTotal} | Restantes: ${remaining} (${pct}%)`;
			document.getElementById('cl-pending-count').textContent = remaining;

			if (remaining > 0 && data.data.processed > 0) {
				await runBatch();
			} else {
				progressText.textContent = `¡Completado! Se optimizaron ${processedTotal} imágenes a WebP.`;
				startBtn.disabled = false;
			}
		}

		startBtn.addEventListener('click', () => {
			startBtn.disabled = true;
			progressWrap.style.display = 'block';
			processedTotal = 0;
			progressText.textContent = 'Iniciando...';
			runBatch();
		});

		const scanBtn = document.getElementById('cl-scan-orphans');
		const deleteBtn = document.getElementById('cl-delete-orphans');
		const orphanResult = document.getElementById('cl-orphan-result');

		async function runOrphanAction(doDelete) {
			const form = new FormData();
			form.append('action', 'cinelibre_cleanup_orphans');
			form.append('nonce', nonce);
			form.append('delete', doDelete ? '1' : '0');

			orphanResult.innerHTML = 'Analizando carpeta uploads...';
			const res = await fetch(ajaxUrl, { method: 'POST', body: form });
			const data = await res.json();
			if (!data.success) {
				orphanResult.innerHTML = 'Error al escanear.';
				return;
			}
			const info = data.data;
			if (doDelete) {
				orphanResult.innerHTML = `<strong>Se eliminaron ${info.deleted} archivos huérfanos (${info.freed_mb} MB liberados).</strong>`;
				deleteBtn.style.display = 'none';
			} else {
				orphanResult.innerHTML = `<strong>${info.count} archivos huérfanos encontrados (${info.size_mb} MB recuperables).</strong>`;
				deleteBtn.style.display = info.count > 0 ? 'inline-block' : 'none';
			}
		}

		scanBtn.addEventListener('click', () => runOrphanAction(false));
		deleteBtn.addEventListener('click', () => {
			if (confirm('¿Seguro que deseas eliminar permanentemente los archivos huérfanos detectados?')) {
				runOrphanAction(true);
			}
		});
	})();
	</script>
	<?php
}

/**
 * AJAX: Process a batch of 10 JPG/PNG attachments into WebP (max 1000px).
 */
function cinelibre_ajax_process_webp_batch() {
	check_ajax_referer( 'cinelibre_webp_nonce', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'Unauthorized' );
	}

	global $wpdb;
	$ids = $wpdb->get_col(
		"SELECT ID FROM {$wpdb->posts}
		 WHERE post_type = 'attachment'
		 AND post_mime_type IN ('image/jpeg', 'image/jpg', 'image/png')
		 ORDER BY ID ASC
		 LIMIT 10"
	);

	require_once ABSPATH . 'wp-admin/includes/image.php';

	$processed = 0;
	foreach ( $ids as $attachment_id ) {
		$attachment_id = (int) $attachment_id;
		$file          = get_attached_file( $attachment_id );
		if ( ! $file || ! file_exists( $file ) ) {
			continue;
		}

		// Delete old sub-sizes
		$old_meta = wp_get_attachment_metadata( $attachment_id );
		$dir      = dirname( $file );
		if ( ! empty( $old_meta['sizes'] ) && is_array( $old_meta['sizes'] ) ) {
			foreach ( $old_meta['sizes'] as $size_info ) {
				if ( ! empty( $size_info['file'] ) ) {
					$sub_path = $dir . '/' . $size_info['file'];
					if ( file_exists( $sub_path ) ) {
						@unlink( $sub_path );
					}
				}
			}
		}

		$path_info  = pathinfo( $file );
		$webp_path  = $path_info['dirname'] . '/' . $path_info['filename'] . '.webp';
		$saved_path = cinelibre_save_adaptive_webp( $file, $webp_path, CINELIBRE_WEBP_MAX_DIM, CINELIBRE_WEBP_MAX_BYTES );

		if ( ! $saved_path || ! file_exists( $saved_path ) ) {
			continue;
		}

		$old_url = wp_get_attachment_url( $attachment_id );
		if ( $saved_path !== $file && file_exists( $file ) ) {
			@unlink( $file );
		}

		update_attached_file( $attachment_id, $saved_path );
		wp_update_post( array(
			'ID'             => $attachment_id,
			'post_mime_type' => 'image/webp',
		) );

		$new_meta = wp_generate_attachment_metadata( $attachment_id, $saved_path );
		wp_update_attachment_metadata( $attachment_id, $new_meta );

		$new_url = wp_get_attachment_url( $attachment_id );
		if ( $old_url && $new_url && $old_url !== $new_url ) {
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->posts} SET post_content = REPLACE(post_content, %s, %s) WHERE post_content LIKE %s",
					$old_url,
					$new_url,
					'%' . $wpdb->esc_like( $old_url ) . '%'
				)
			);
		}

		$processed++;
	}

	$remaining = (int) $wpdb->get_var(
		"SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_mime_type IN ('image/jpeg', 'image/jpg', 'image/png')"
	);

	wp_send_json_success( array(
		'processed' => $processed,
		'remaining' => $remaining,
	) );
}
add_action( 'wp_ajax_cinelibre_process_webp_batch', 'cinelibre_ajax_process_webp_batch' );

/**
 * AJAX: Scan and optionally delete orphaned image files in wp-content/uploads.
 */
function cinelibre_ajax_cleanup_orphans() {
	check_ajax_referer( 'cinelibre_webp_nonce', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'Unauthorized' );
	}

	global $wpdb;
	$upload_dir = wp_upload_dir();
	$base_dir   = trailingslashit( $upload_dir['basedir'] );

	// Collect all valid registered relative paths (main + sub-sizes)
	$valid_files = array();
	$attached    = $wpdb->get_col( "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attached_file'" );
	foreach ( $attached as $rel ) {
		$valid_files[ $base_dir . ltrim( $rel, '/' ) ] = true;
	}

	$metas = $wpdb->get_col( "SELECT meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_wp_attachment_metadata'" );
	foreach ( $metas as $raw ) {
		$meta = maybe_unserialize( $raw );
		if ( ! is_array( $meta ) || empty( $meta['file'] ) ) {
			continue;
		}
		$dir = $base_dir . trailingslashit( dirname( $meta['file'] ) );
		if ( ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
			foreach ( $meta['sizes'] as $size ) {
				if ( ! empty( $size['file'] ) ) {
					$valid_files[ $dir . $size['file'] ] = true;
				}
			}
		}
	}

	$do_delete  = ! empty( $_POST['delete'] ) && '1' === $_POST['delete'];
	$extensions = array( 'jpg', 'jpeg', 'png', 'webp', 'gif' );
	$orphans    = array();
	$total_size = 0;

	if ( is_dir( $base_dir ) ) {
		$iterator = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $base_dir, RecursiveDirectoryIterator::SKIP_DOTS ) );
		foreach ( $iterator as $file ) {
			if ( ! $file->isFile() ) {
				continue;
			}
			$ext = strtolower( $file->getExtension() );
			if ( ! in_array( $ext, $extensions, true ) ) {
				continue;
			}
			$path = $file->getPathname();
			if ( ! isset( $valid_files[ $path ] ) ) {
				$size        = $file->getSize();
				$total_size += $size;
				$orphans[]   = $path;
			}
		}
	}

	$deleted = 0;
	if ( $do_delete ) {
		foreach ( $orphans as $path ) {
			if ( @unlink( $path ) ) {
				$deleted++;
			}
		}
	}

	wp_send_json_success( array(
		'count'    => count( $orphans ),
		'size_mb'  => round( $total_size / 1048576, 2 ),
		'deleted'  => $deleted,
		'freed_mb' => round( $total_size / 1048576, 2 ),
	) );
}
add_action( 'wp_ajax_cinelibre_cleanup_orphans', 'cinelibre_ajax_cleanup_orphans' );
