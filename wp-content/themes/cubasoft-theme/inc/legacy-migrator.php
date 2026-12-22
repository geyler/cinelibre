<?php
/**
 * CineLibre Legacy Post Migrator
 *
 * 1. Re-classifies legacy 'post' entries into CPTs: 'serie', 'pelicula', or 'actor'
 *    based on their existing categories and tags.
 * 2. Populates Hero metadata on existing posts:
 *    - First paragraph -> post_excerpt (if empty)
 *    - First button URL -> _cinelibre_watch_url (if empty)
 *    - Prepends <!-- wp:orbital/post-hero /--> so editing old posts shows the live Hero.
 *
 * Accessible under Tools -> Migrar Posts CineLibre.
 *
 * @package WordPress
 * @subpackage Orbital
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register Tools -> Migrar Posts CineLibre.
 */
function cinelibre_register_migrator_page() {
	add_management_page(
		__( 'Migrar Posts CineLibre', 'hostinger-affiliate-theme' ),
		__( 'Migrar Posts CineLibre', 'hostinger-affiliate-theme' ),
		'manage_options',
		'cinelibre-migrator',
		'cinelibre_render_migrator_page'
	);
}
add_action( 'admin_menu', 'cinelibre_register_migrator_page' );

/**
 * Render Migrator Admin UI.
 */
function cinelibre_render_migrator_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	global $wpdb;
	$counts = array(
		'post'     => (int) $wpdb->get_var( "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status IN ('publish','draft','pending')" ),
		'serie'    => (int) $wpdb->get_var( "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'serie' AND post_status IN ('publish','draft','pending')" ),
		'pelicula' => (int) $wpdb->get_var( "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'pelicula' AND post_status IN ('publish','draft','pending')" ),
		'actor'    => (int) $wpdb->get_var( "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'actor' AND post_status IN ('publish','draft','pending')" ),
	);
	$nonce = wp_create_nonce( 'cinelibre_migrator_nonce' );
	?>
	<div class="wrap">
		<h1>CineLibre — Migrador de Entradas Antiguas y Hero</h1>
		<p>Organiza automáticamente tus entradas antiguas en <strong>Series</strong>, <strong>Películas</strong> y <strong>Actores</strong> según sus categorías/etiquetas, y rellena el <strong>Hero visual</strong> (primer párrafo + enlace del primer botón en <em>Ver ahora</em>).</p>

		<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:14px;margin:20px 0;">
			<div style="background:#fff;border:1px solid #ccd0d4;border-radius:8px;padding:14px;">
				<div style="font-size:12px;color:#646970;">Entradas (post)</div>
				<div style="font-size:26px;font-weight:700;" id="cl-cnt-post"><?php echo esc_html( $counts['post'] ); ?></div>
			</div>
			<div style="background:#fff;border:1px solid #ccd0d4;border-radius:8px;padding:14px;">
				<div style="font-size:12px;color:#646970;">Series</div>
				<div style="font-size:26px;font-weight:700;color:#1877F2;" id="cl-cnt-serie"><?php echo esc_html( $counts['serie'] ); ?></div>
			</div>
			<div style="background:#fff;border:1px solid #ccd0d4;border-radius:8px;padding:14px;">
				<div style="font-size:12px;color:#646970;">Películas</div>
				<div style="font-size:26px;font-weight:700;color:#2563eb;" id="cl-cnt-pelicula"><?php echo esc_html( $counts['pelicula'] ); ?></div>
			</div>
			<div style="background:#fff;border:1px solid #ccd0d4;border-radius:8px;padding:14px;">
				<div style="font-size:12px;color:#646970;">Actores</div>
				<div style="font-size:26px;font-weight:700;color:#9333ea;" id="cl-cnt-actor"><?php echo esc_html( $counts['actor'] ); ?></div>
			</div>
		</div>

		<div style="background:#fff;border:1px solid #ccd0d4;border-radius:8px;padding:20px;margin-bottom:20px;">
			<h2>1. Clasificar Entradas Antiguas → Series, Películas y Actores</h2>
			<p>Mueve automáticamente cada entrada <code>post</code> a <strong>Series</strong>, <strong>Películas</strong> o <strong>Actores</strong> según sus categorías y etiquetas existentes (conservando intactas todas sus categorías, etiquetas, imágenes y URLs).</p>
			<button type="button" class="button button-primary button-large" id="cl-run-cpt">Clasificar Entradas Ahora</button>
			<p id="cl-cpt-status" style="margin-top:12px;font-weight:600;"></p>
		</div>

		<div style="background:#fff;border:1px solid #ccd0d4;border-radius:8px;padding:20px;">
			<h2>2. Rellenar Hero Completo en Todas las Entradas</h2>
			<p>Extrae el <strong>primer párrafo</strong> (descripción), busca el <strong>primer botón</strong> del artículo para guardarlo en <strong>Ver ahora</strong> y agrega el bloque <strong>Hero visual</strong> al inicio del editor para todos los posts existentes.</p>
			<button type="button" class="button button-primary button-large" id="cl-run-hero">Rellenar Heroes Ahora</button>
			<p id="cl-hero-status" style="margin-top:12px;font-weight:600;"></p>
		</div>
	</div>

	<script>
	(function() {
		const nonce = <?php echo wp_json_encode( $nonce ); ?>;
		const ajaxUrl = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;

		async function runLoop(action, statusEl, btn) {
			btn.disabled = true;
			let offset = 0;
			let totalUpdated = 0;
			statusEl.textContent = 'Procesando...';

			while (true) {
				const form = new FormData();
				form.append('action', action);
				form.append('nonce', nonce);
				form.append('offset', String(offset));

				const res = await fetch(ajaxUrl, { method: 'POST', body: form });
				const data = await res.json();
				if (!data.success) {
					statusEl.textContent = 'Error: ' + (data.data || 'desconocido');
					break;
				}

				totalUpdated += data.data.updated || 0;
				if (data.data.counts) {
					document.getElementById('cl-cnt-post').textContent = data.data.counts.post;
					document.getElementById('cl-cnt-serie').textContent = data.data.counts.serie;
					document.getElementById('cl-cnt-pelicula').textContent = data.data.counts.pelicula;
					document.getElementById('cl-cnt-actor').textContent = data.data.counts.actor;
				}

				statusEl.textContent = `Procesados: ${data.data.scanned} | Actualizados: ${totalUpdated}`;

				if (!data.data.has_more) {
					statusEl.textContent = `¡Completado! Total actualizados: ${totalUpdated}.`;
					break;
				}
				offset = data.data.next_offset;
			}
			btn.disabled = false;
		}

		document.getElementById('cl-run-cpt').addEventListener('click', function() {
			runLoop('cinelibre_migrate_cpts_batch', document.getElementById('cl-cpt-status'), this);
		});

		document.getElementById('cl-run-hero').addEventListener('click', function() {
			runLoop('cinelibre_migrate_hero_batch', document.getElementById('cl-hero-status'), this);
		});
	})();
	</script>
	<?php
}

/**
 * Helper: Return live post counts per type.
 */
function cinelibre_migrator_counts() {
	global $wpdb;
	return array(
		'post'     => (int) $wpdb->get_var( "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status IN ('publish','draft','pending')" ),
		'serie'    => (int) $wpdb->get_var( "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'serie' AND post_status IN ('publish','draft','pending')" ),
		'pelicula' => (int) $wpdb->get_var( "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'pelicula' AND post_status IN ('publish','draft','pending')" ),
		'actor'    => (int) $wpdb->get_var( "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'actor' AND post_status IN ('publish','draft','pending')" ),
	);
}

/**
 * Helper: Detect target CPT ('actor', 'pelicula', 'serie') prioritizing Categories over Tags.
 */
function cinelibre_detect_cpt_from_terms( $post_id ) {
	$cats = wp_get_post_terms( $post_id, 'category', array( 'fields' => 'all' ) );
	$cat_slugs = array();
	if ( is_array( $cats ) && ! is_wp_error( $cats ) ) {
		foreach ( $cats as $c ) {
			$cat_slugs[] = strtolower( remove_accents( $c->name . ' ' . $c->slug ) );
		}
	}
	$cat_haystack = implode( ' ', $cat_slugs );

	// 1. Check Categories FIRST (strict priority)
	if ( preg_match( '/\b(actor|actores|actriz|actrices)\b/', $cat_haystack ) ) {
		return 'actor';
	}
	if ( preg_match( '/\b(pelicula|peliculas|cine|film)\b/', $cat_haystack ) ) {
		return 'pelicula';
	}
	if ( preg_match( '/\b(serie|series|k-drama|kdrama|c-drama|cdrama|j-drama|jdrama|drama|coreanas|estrenos)\b/', $cat_haystack ) ) {
		return 'serie';
	}

	// 2. Fallback to Tags only if no category matched
	$tags = wp_get_post_terms( $post_id, 'post_tag', array( 'fields' => 'all' ) );
	$tag_slugs = array();
	if ( is_array( $tags ) && ! is_wp_error( $tags ) ) {
		foreach ( $tags as $t ) {
			$tag_slugs[] = strtolower( remove_accents( $t->name . ' ' . $t->slug ) );
		}
	}
	$tag_haystack = implode( ' ', $tag_slugs );

	if ( preg_match( '/\b(actor|actores|actriz|actrices)\b/', $tag_haystack ) ) {
		return 'actor';
	}
	if ( preg_match( '/\b(pelicula|peliculas|cine|film)\b/', $tag_haystack ) ) {
		return 'pelicula';
	}
	if ( preg_match( '/\b(serie|series|k-drama|kdrama|c-drama|cdrama|j-drama|jdrama|drama|coreanas|estrenos)\b/', $tag_haystack ) ) {
		return 'serie';
	}

	return '';
}

/**
 * Automatic one-time classification on first load so existing posts move immediately
 * into Series, Películas, and Actores without requiring manual intervention.
 */
function cinelibre_auto_classify_cpts_once() {
	if ( get_option( 'cinelibre_auto_classified_v2' ) === '1' ) {
		return;
	}

	global $wpdb;
	$post_ids = $wpdb->get_col(
		"SELECT ID FROM {$wpdb->posts} WHERE post_type IN ('post','serie','pelicula','actor') AND post_status IN ('publish','draft','pending')"
	);

	if ( ! empty( $post_ids ) ) {
		foreach ( $post_ids as $post_id ) {
			$post_id      = (int) $post_id;
			$current_type = get_post_type( $post_id );
			$target_type  = cinelibre_detect_cpt_from_terms( $post_id );
			if ( $target_type && $target_type !== $current_type ) {
				$wpdb->update(
					$wpdb->posts,
					array( 'post_type' => $target_type ),
					array( 'ID' => $post_id ),
					array( '%s' ),
					array( '%d' )
				);
				clean_post_cache( $post_id );
			}
		}
	}

	update_option( 'cinelibre_auto_classified_v2', '1' );
	flush_rewrite_rules( false );
}
add_action( 'init', 'cinelibre_auto_classify_cpts_once', 98 );

/**
 * Helper: Convert a legacy "Campo| Valor" paragraph into <!-- wp:orbital/details {...} /-->.
 */
function cinelibre_convert_pipe_details_to_block( $content ) {
	if ( false === strpos( $content, '|' ) || false !== strpos( $content, 'wp:orbital/details' ) ) {
		return $content;
	}

	$label_map = array(
		'titulo'               => 'titulo',
		'titulo original'      => 'titulo_original',
		'titulo internacional' => 'titulo_internacional',
		'pais'                 => 'pais',
		'ano'                  => 'anio',
		'genero'               => 'genero',
		'duracion'             => 'duracion',
		'director'             => 'director',
		'guionista'            => 'guionista',
		'basada en'            => 'basada_en',
		'basado en'            => 'basada_en',
		'productora'           => 'productora',
		'distribuidora'        => 'distribuidora',
		'estado'               => 'estado',
		'estreno'              => 'estreno',
		'idioma original'      => 'idioma_original',
		'idioma'               => 'idioma_original',
	);

	return preg_replace_callback(
		'/(?:<!--\s*wp:paragraph[^>]*-->\s*)?<p[^>]*>([\s\S]*?)<\/p>(?:\s*<!--\s*\/wp:paragraph\s*-->)?/i',
		function ( $m ) use ( $label_map ) {
			$inner = $m[1];
			if ( substr_count( $inner, '|' ) < 3 ) {
				return $m[0];
			}

			$plain = html_entity_decode( preg_replace( '/<br\s*\/?>/i', "\n", $inner ), ENT_QUOTES, 'UTF-8' );
			$plain = wp_strip_all_tags( $plain );
			$lines = preg_split( '/\r?\n/', $plain );
			$attrs = array();

			foreach ( $lines as $line ) {
				$pos = strpos( $line, '|' );
				if ( false === $pos ) {
					continue;
				}
				$k = strtolower( trim( remove_accents( substr( $line, 0, $pos ) ) ) );
				$v = trim( substr( $line, $pos + 1 ) );
				if ( isset( $label_map[ $k ] ) && '' !== $v ) {
					$attrs[ $label_map[ $k ] ] = $v;
				}
			}

			if ( count( $attrs ) < 3 ) {
				return $m[0];
			}

			return '<!-- wp:orbital/details ' . wp_json_encode( $attrs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ' /-->';
		},
		$content,
		1
	);
}

/**
 * Helper: Migrate a single post's Hero, watch button, excerpt, and pipe details block.
 */
function cinelibre_migrate_single_post_hero( $post ) {
	if ( ! $post || ! isset( $post->ID ) ) {
		return false;
	}

	$changed     = false;
	$update_data = array( 'ID' => $post->ID );
	$content     = $post->post_content;

	// 1. Extract first button URL into _cinelibre_watch_url & remove legacy button from content
	$watch_url = trim( (string) get_post_meta( $post->ID, '_cinelibre_watch_url', true ) );
	if ( empty( $watch_url ) && function_exists( 'cinelibre_extract_first_button_url' ) ) {
		$found_url = cinelibre_extract_first_button_url( $content );
		if ( ! empty( $found_url ) ) {
			$watch_url = $found_url;
			update_post_meta( $post->ID, '_cinelibre_watch_url', $watch_url );
			if ( '' === trim( (string) get_post_meta( $post->ID, '_cinelibre_watch_label', true ) ) ) {
				update_post_meta( $post->ID, '_cinelibre_watch_label', 'Ver ahora' );
			}
			$changed = true;
		}
	}

	if ( ! empty( $watch_url ) && function_exists( 'cinelibre_remove_button_by_url' ) ) {
		$cleaned = cinelibre_remove_button_by_url( $content, $watch_url );
		if ( $cleaned !== $content ) {
			$content                     = $cleaned;
			$update_data['post_content'] = $content;
			$changed                     = true;
		}
	}

	// 2. Convert legacy "Campo| Valor" paragraph into Ficha Técnica block
	$converted = cinelibre_convert_pipe_details_to_block( $content );
	if ( $converted !== $content ) {
		$content                     = $converted;
		$update_data['post_content'] = $content;
		$changed                     = true;
	}

	// 3. Populate post_excerpt from first real narrative paragraph if empty
	if ( '' === trim( (string) $post->post_excerpt ) && function_exists( 'cinelibre_extract_first_paragraph' ) ) {
		$first_p = cinelibre_extract_first_paragraph( $content );
		if ( ! empty( $first_p ) ) {
			$update_data['post_excerpt'] = $first_p;
			$changed                     = true;
		}
	}

	// 4. Prepend <!-- wp:orbital/post-hero /--> if not present
	if ( false === strpos( $content, 'wp:orbital/post-hero' ) ) {
		$content                     = "<!-- wp:orbital/post-hero /-->\n\n" . ltrim( $content );
		$update_data['post_content'] = $content;
		$changed                     = true;
	}

	if ( isset( $update_data['post_excerpt'] ) || isset( $update_data['post_content'] ) ) {
		wp_update_post( $update_data );
	}

	return $changed;
}

/**
 * Automatic one-time Hero & Details migration for all existing posts on next page load.
 */
function cinelibre_auto_migrate_heroes_once() {
	if ( get_option( 'cinelibre_auto_heroes_v1' ) === '1' ) {
		return;
	}

	$posts = get_posts( array(
		'post_type'      => array( 'post', 'serie', 'pelicula', 'actor' ),
		'post_status'    => array( 'publish', 'draft', 'pending' ),
		'posts_per_page' => -1,
		'orderby'        => 'ID',
		'order'          => 'ASC',
	) );

	foreach ( $posts as $post ) {
		cinelibre_migrate_single_post_hero( $post );
	}

	update_option( 'cinelibre_auto_heroes_v1', '1' );
}
add_action( 'init', 'cinelibre_auto_migrate_heroes_once', 99 );

/**
 * Helper: Convert legacy Actor post HTML into structured blocks:
 * - "Ficha biográfica" paragraph -> <!-- wp:orbital/actor-details {...} /-->
 * - "Biografía" section -> <!-- wp:orbital/synopsis {"mode":"biography",...} /-->
 * - Bold section headers (<p><strong>Series de televisión...</strong></p>) -> real <h2> headings for SEO.
 */
function cinelibre_convert_actor_post_content( $content ) {
	if ( empty( $content ) ) {
		return $content;
	}

	$actor_map = array(
		'nombre artistico'     => 'nombre_artistico',
		'nombre'               => 'nombre_artistico',
		'nombre real'          => 'nombre_real',
		'nombre completo'      => 'nombre_real',
		'nombre original'      => 'nombre_original',
		'nombre internacional' => 'nombre_internacional',
		'fecha de nacimiento'  => 'fecha_nacimiento',
		'nacimiento'           => 'fecha_nacimiento',
		'edad'                 => 'edad',
		'lugar de nacimiento'  => 'lugar_nacimiento',
		'nacionalidad'         => 'nacionalidad',
		'estatura'             => 'estatura',
		'altura'               => 'estatura',
		'profesion'            => 'profesion',
		'signo zodiacal'       => 'signo_zodiacal',
		'estado civil'         => 'estado_civil',
		'pareja'               => 'pareja',
		'hijos'                => 'hijos',
		'agencia'              => 'agencia',
		'anos de actividad'    => 'anios_actividad',
		'actividad'            => 'anios_actividad',
	);

	// 1. Convert "Ficha biográfica" heading + key:value paragraph into orbital/actor-details
	if ( false === strpos( $content, 'wp:orbital/actor-details' ) ) {
		$pattern_ficha = '/(?:<!--\s*wp:paragraph[^>]*-->\s*)?<p[^>]*>\s*<strong>\s*Ficha\s+biogr[áa]fica\s*<\/strong>\s*<\/p>(?:\s*<!--\s*\/wp:paragraph\s*-->)?\s*(?:<!--\s*wp:paragraph[^>]*-->\s*)?<p[^>]*>([\s\S]*?)<\/p>(?:\s*<!--\s*\/wp:paragraph\s*-->)?/iu';
		$content = preg_replace_callback( $pattern_ficha, function ( $m ) use ( $actor_map ) {
			$plain = html_entity_decode( preg_replace( '/<br\s*\/?>/i', "\n", $m[1] ), ENT_QUOTES, 'UTF-8' );
			$plain = wp_strip_all_tags( $plain );
			$lines = preg_split( '/\r?\n/', $plain );
			$attrs = array( 'heading' => 'Ficha biográfica' );

			foreach ( $lines as $line ) {
				$sep = false !== strpos( $line, '|' ) ? '|' : ':';
				$pos = strpos( $line, $sep );
				if ( false === $pos ) {
					continue;
				}
				$k = strtolower( trim( remove_accents( substr( $line, 0, $pos ) ) ) );
				$v = trim( substr( $line, $pos + 1 ) );
				if ( isset( $actor_map[ $k ] ) && '' !== $v ) {
					$attrs[ $actor_map[ $k ] ] = $v;
				}
			}

			if ( count( $attrs ) < 3 ) {
				return $m[0];
			}

			return '<!-- wp:orbital/actor-details ' . wp_json_encode( $attrs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ' /-->';
		}, $content, 1 );
	}

	// 2. Convert "<p><strong>Biografía</strong></p>" + following narrative paragraphs into orbital/synopsis
	if ( false === strpos( $content, 'wp:orbital/synopsis' ) ) {
		$pattern_bio = '/(?:<!--\s*wp:paragraph[^>]*-->\s*)?<p[^>]*>\s*<strong>\s*Biograf[íi]a\s*<\/strong>\s*<\/p>(?:\s*<!--\s*\/wp:paragraph\s*-->)?((?:\s*(?:<!--\s*wp:paragraph[^>]*-->\s*)?<p[^>]*>(?!\s*<strong>[^<]+<\/strong>\s*<\/p>)[\s\S]*?<\/p>(?:\s*<!--\s*\/wp:paragraph\s*-->)?)+)/iu';
		$content = preg_replace_callback( $pattern_bio, function ( $m ) {
			preg_match_all( '/<p[^>]*>([\s\S]*?)<\/p>/i', $m[1], $pm );
			$paras = array();
			if ( ! empty( $pm[1] ) ) {
				foreach ( $pm[1] as $raw_p ) {
					$clean_p = trim( wp_strip_all_tags( html_entity_decode( $raw_p, ENT_QUOTES, 'UTF-8' ) ) );
					if ( '' !== $clean_p ) {
						$paras[] = $clean_p;
					}
				}
			}
			if ( empty( $paras ) ) {
				return $m[0];
			}
			$attrs = array(
				'mode'    => 'biography',
				'title'   => 'Biografía',
				'content' => implode( "\n\n", $paras ),
			);
			return '<!-- wp:orbital/synopsis ' . wp_json_encode( $attrs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . ' /-->';
		}, $content, 1 );
	}

	// 3. Convert remaining standalone bold section titles into real <h2> headings for SEO & AI readability
	$pattern_h2 = '/(?:<!--\s*wp:paragraph[^>]*-->\s*)?<p[^>]*>\s*<strong>\s*((?:Series de televisi[óo]n|Pel[íi]culas|Trayectoria profesional|Vida personal|Premios y reconocimientos|Curiosidades|Filmograf[íi]a)[^<]{0,90})\s*<\/strong>\s*<\/p>(?:\s*<!--\s*\/wp:paragraph\s*-->)?/iu';
	$content = preg_replace_callback( $pattern_h2, function ( $m ) {
		$heading = trim( wp_strip_all_tags( $m[1] ) );
		return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html( $heading ) . "</h2>\n<!-- /wp:heading -->";
	}, $content );

	return $content;
}

/**
 * Automatic one-time Actor structure migration (Ficha Biográfica + Biografía + H2 headings).
 */
function cinelibre_auto_migrate_actors_once() {
	if ( get_option( 'cinelibre_auto_actors_v1' ) === '1' ) {
		return;
	}

	$actors = get_posts( array(
		'post_type'      => 'actor',
		'post_status'    => array( 'publish', 'draft', 'pending' ),
		'posts_per_page' => -1,
		'orderby'        => 'ID',
		'order'          => 'ASC',
	) );

	foreach ( $actors as $actor ) {
		$new_content = cinelibre_convert_actor_post_content( $actor->post_content );
		if ( $new_content !== $actor->post_content ) {
			wp_update_post( array(
				'ID'           => $actor->ID,
				'post_content' => $new_content,
			) );
		}
	}

	update_option( 'cinelibre_auto_actors_v1', '1' );
}
add_action( 'init', 'cinelibre_auto_migrate_actors_once', 100 );

/**
 * Automatic one-time SEO backfill: populates optimized Spanish SEO Title,
 * First-Paragraph Meta Description, Social Image, and JSON-LD Schema across all posts/pages/CPTs.
 */
function cinelibre_auto_seo_backfill_once() {
	if ( get_option( 'cinelibre_auto_seo_backfill_v1' ) === '1' ) {
		return;
	}
	if ( ! function_exists( 'cinelibre_build_default_seo_data' ) ) {
		return;
	}

	$items = get_posts( array(
		'post_type'      => array( 'post', 'page', 'serie', 'pelicula', 'actor' ),
		'post_status'    => array( 'publish', 'draft', 'pending' ),
		'posts_per_page' => -1,
		'fields'         => 'ids',
	) );

	foreach ( $items as $pid ) {
		$defaults = cinelibre_build_default_seo_data( $pid );
		if ( empty( $defaults ) ) {
			continue;
		}
		if ( '' === trim( (string) get_post_meta( $pid, '_cinelibre_seo_title', true ) ) && ! empty( $defaults['title'] ) ) {
			update_post_meta( $pid, '_cinelibre_seo_title', $defaults['title'] );
		}
		if ( '' === trim( (string) get_post_meta( $pid, '_cinelibre_seo_desc', true ) ) && ! empty( $defaults['description'] ) ) {
			update_post_meta( $pid, '_cinelibre_seo_desc', $defaults['description'] );
		}
		if ( ! (int) get_post_meta( $pid, '_cinelibre_seo_image_id', true ) && ! empty( $defaults['image_id'] ) ) {
			update_post_meta( $pid, '_cinelibre_seo_image_id', (int) $defaults['image_id'] );
		}
		$existing_schema = get_post_meta( $pid, '_cinelibre_seo_schema', true );
		if ( ( ! is_array( $existing_schema ) || empty( $existing_schema ) ) && ! empty( $defaults['schema'] ) ) {
			update_post_meta( $pid, '_cinelibre_seo_schema', $defaults['schema'] );
		}
	}

	update_option( 'cinelibre_auto_seo_backfill_v1', '1' );
}
add_action( 'init', 'cinelibre_auto_seo_backfill_once', 101 );

/**
 * One-time cleanup: replace Actor excerpts & SEO descriptions that accidentally
 * captured the old "Nombre artístico: ..." key-value block with their clean Biografía paragraph.
 */
function cinelibre_fix_actor_excerpts_once() {
	if ( get_option( 'cinelibre_fix_actor_excerpts_v1' ) === '1' ) {
		return;
	}

	$actors = get_posts( array(
		'post_type'      => 'actor',
		'post_status'    => array( 'publish', 'draft', 'pending' ),
		'posts_per_page' => -1,
	) );

	foreach ( $actors as $actor ) {
		$bad_excerpt = preg_match( '/Nombre\s+art[ií]stico\s*:/iu', (string) $actor->post_excerpt );
		$seo_desc    = (string) get_post_meta( $actor->ID, '_cinelibre_seo_desc', true );
		$bad_seo     = preg_match( '/Nombre\s+art[ií]stico\s*:/iu', $seo_desc );

		if ( ! $bad_excerpt && ! $bad_seo ) {
			continue;
		}

		$synopsis = function_exists( 'cinelibre_find_block_attrs' )
			? cinelibre_find_block_attrs( $actor->post_content, 'orbital/synopsis' )
			: array();

		$clean_bio = '';
		if ( ! empty( $synopsis['content'] ) ) {
			$clean_bio = wp_strip_all_tags( $synopsis['content'] );
		} elseif ( function_exists( 'cinelibre_extract_first_paragraph' ) ) {
			$clean_bio = cinelibre_extract_first_paragraph( $actor->post_content );
		}

		if ( '' !== trim( $clean_bio ) ) {
			$hero_bio = wp_trim_words( $clean_bio, 28, '...' );
			$meta_bio = function_exists( 'cinelibre_trim_seo_text' ) ? cinelibre_trim_seo_text( $clean_bio, 156 ) : $hero_bio;

			if ( $bad_excerpt ) {
				wp_update_post( array(
					'ID'           => $actor->ID,
					'post_excerpt' => $hero_bio,
				) );
			}
			if ( $bad_seo ) {
				update_post_meta( $actor->ID, '_cinelibre_seo_desc', $meta_bio );
			}
		}
	}

	update_option( 'cinelibre_fix_actor_excerpts_v1', '1' );
}
add_action( 'init', 'cinelibre_fix_actor_excerpts_once', 102 );

/**
 * AJAX: Classify all entries into 'actor', 'pelicula', or 'serie' (prioritizing Categories).
 */
function cinelibre_ajax_migrate_cpts_batch() {
	check_ajax_referer( 'cinelibre_migrator_nonce', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'Unauthorized' );
	}

	$offset = isset( $_POST['offset'] ) ? absint( $_POST['offset'] ) : 0;
	$batch  = 30;

	$posts = get_posts( array(
		'post_type'      => array( 'post', 'serie', 'pelicula', 'actor' ),
		'post_status'    => array( 'publish', 'draft', 'pending' ),
		'posts_per_page' => $batch,
		'offset'         => $offset,
		'orderby'        => 'ID',
		'order'          => 'ASC',
		'fields'         => 'ids',
	) );

	$updated = 0;

	foreach ( $posts as $post_id ) {
		$current_type = get_post_type( $post_id );
		$target_type  = cinelibre_detect_cpt_from_terms( $post_id );

		if ( $target_type && $target_type !== $current_type ) {
			set_post_type( $post_id, $target_type );
			$updated++;
		}
	}

	$has_more = count( $posts ) === $batch;
	if ( ! $has_more ) {
		flush_rewrite_rules( false );
	}

	wp_send_json_success( array(
		'scanned'     => $offset + count( $posts ),
		'updated'     => $updated,
		'has_more'    => $has_more,
		'next_offset' => $offset + $batch,
		'counts'      => cinelibre_migrator_counts(),
	) );
}
add_action( 'wp_ajax_cinelibre_migrate_cpts_batch', 'cinelibre_ajax_migrate_cpts_batch' );

/**
 * AJAX: Populate Hero metadata (excerpt, first button URL, post-hero block) on existing posts.
 */
function cinelibre_ajax_migrate_hero_batch() {
	check_ajax_referer( 'cinelibre_migrator_nonce', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( 'Unauthorized' );
	}

	$offset = isset( $_POST['offset'] ) ? absint( $_POST['offset'] ) : 0;
	$batch  = 25;

	$posts = get_posts( array(
		'post_type'      => array( 'post', 'serie', 'pelicula', 'actor' ),
		'post_status'    => array( 'publish', 'draft', 'pending' ),
		'posts_per_page' => $batch,
		'offset'         => $offset,
		'orderby'        => 'ID',
		'order'          => 'ASC',
	) );

	$updated = 0;

	foreach ( $posts as $post ) {
		$changed     = false;
		$update_data = array( 'ID' => $post->ID );
		$content     = $post->post_content;

		// 1. Extract first button URL into _cinelibre_watch_url if missing, and remove legacy button from content
		$watch_url = trim( (string) get_post_meta( $post->ID, '_cinelibre_watch_url', true ) );
		if ( empty( $watch_url ) && function_exists( 'cinelibre_extract_first_button_url' ) ) {
			$found_url = cinelibre_extract_first_button_url( $content );
			if ( ! empty( $found_url ) ) {
				$watch_url = $found_url;
				update_post_meta( $post->ID, '_cinelibre_watch_url', $watch_url );
				if ( '' === trim( (string) get_post_meta( $post->ID, '_cinelibre_watch_label', true ) ) ) {
					update_post_meta( $post->ID, '_cinelibre_watch_label', 'Ver ahora' );
				}
				$changed = true;
			}
		}

		if ( ! empty( $watch_url ) && function_exists( 'cinelibre_remove_button_by_url' ) ) {
			$cleaned = cinelibre_remove_button_by_url( $content, $watch_url );
			if ( $cleaned !== $content ) {
				$content                     = $cleaned;
				$update_data['post_content'] = $content;
				$changed                     = true;
			}
		}

		// 2. Populate post_excerpt from first paragraph if empty
		if ( '' === trim( (string) $post->post_excerpt ) && function_exists( 'cinelibre_extract_first_paragraph' ) ) {
			$first_p = cinelibre_extract_first_paragraph( $content );
			if ( ! empty( $first_p ) ) {
				$update_data['post_excerpt'] = $first_p;
				$changed                     = true;
			}
		}

		// 3. Prepend <!-- wp:orbital/post-hero /--> if not present
		if ( false === strpos( $content, 'wp:orbital/post-hero' ) ) {
			$update_data['post_content'] = "<!-- wp:orbital/post-hero /-->\n\n" . $content;
			$changed                     = true;
		}

		if ( isset( $update_data['post_excerpt'] ) || isset( $update_data['post_content'] ) ) {
			wp_update_post( $update_data );
		}

		if ( $changed ) {
			$updated++;
		}
	}

	$has_more = count( $posts ) === $batch;

	wp_send_json_success( array(
		'scanned'     => $offset + count( $posts ),
		'updated'     => $updated,
		'has_more'    => $has_more,
		'next_offset' => $offset + $batch,
		'counts'      => cinelibre_migrator_counts(),
	) );
}
add_action( 'wp_ajax_cinelibre_migrate_hero_batch', 'cinelibre_ajax_migrate_hero_batch' );
