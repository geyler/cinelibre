<?php
/**
 * CineLibre Native Technical SEO Suite (Replaces Yoast SEO with pure theme code)
 *
 * Features:
 * - Meta Box under Gutenberg/Classic editor for post, page, serie, pelicula, actor.
 * - Live Google SERP Preview (Desktop & Mobile tabs) with character counters.
 * - Editable SEO Title, Slug (post_name), Meta Description, Dedicated Google/Social Image, Robots & Canonical.
 * - Editable Key-Value JSON-LD Schema editor (no raw code editing required) + live JSON preview.
 * - Auto-fills all SEO fields and Schema defaults on save_post from real content (Hero, Ficha Técnica, Sinopsis).
 * - Automatically disables Yoast frontend output to avoid duplicate meta/schema tags.
 *
 * @package WordPress
 * @subpackage Orbital
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Disable Yoast SEO frontend output so our pure-code SEO has zero duplicates.
 */
add_action( 'template_redirect', function () {
	if ( class_exists( 'WPSEO_Frontend' ) ) {
		remove_all_actions( 'wpseo_head' );
	}
	add_filter( 'wpseo_json_ld_output', '__return_false', 99 );
}, 1 );

/**
 * Clean brand name & strip decorative emojis / redundant suffixes for crisp SEO titles.
 */
if ( ! function_exists( 'cinelibre_seo_brand_name' ) ) {
	function cinelibre_seo_brand_name() {
		$raw = trim( (string) get_bloginfo( 'name' ) );
		if ( '' === $raw || false !== stripos( $raw, 'cinelibre' ) ) {
			return 'CineLibre';
		}
		return $raw;
	}
}

if ( ! function_exists( 'cinelibre_clean_seo_entity_title' ) ) {
	function cinelibre_clean_seo_entity_title( $title ) {
		$t = wp_strip_all_tags( html_entity_decode( (string) $title, ENT_QUOTES, 'UTF-8' ) );
		// Strip leading emojis/symbols (e.g. 🌟)
		$t = preg_replace( '/^[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\s•\-]+/u', '', $t );
		// Strip redundant "- Ver gratis" / "Ver gratis." suffixes
		$t = preg_replace( '/\s*[\-–|]\s*ver\s+gratis\.?$/iu', '', $t );
		$t = preg_replace( '/\s+ver\s+gratis\.?$/iu', '', $t );
		return trim( $t, " \t\n\r\0\x0B.-–|" );
	}
}

/**
 * Tailored Spanish/LATAM SEO Titles & Meta Descriptions for Home, Categories, Tags, and CPT Archives.
 */
if ( ! function_exists( 'cinelibre_get_section_seo' ) ) {
	function cinelibre_get_section_seo() {
		$brand = cinelibre_seo_brand_name();

		if ( is_front_page() || is_home() ) {
			return array(
				'title' => "CineLibre: Ver Series Asiáticas, K-Dramas y Películas Online en Español",
				'desc'  => "Explora los mejores K-Dramas, C-Dramas, J-Dramas, películas asiáticas y fichas completas de actores online en español en {$brand}.",
			);
		}

		$cat_map = array(
			'k-drama'         => array(
				'title' => "K-Dramas Online en Español: Series Coreanas Completas | {$brand}",
				'desc'  => "Descubre los mejores K-Dramas y series coreanas online en español en {$brand}. Sinopsis, ficha técnica, reparto completo y enlaces actualizados.",
			),
			'c-drama'         => array(
				'title' => "C-Dramas Online en Español: Series Chinas Completas | {$brand}",
				'desc'  => "Explora el catálogo de C-Dramas y series chinas románticas, históricas y de fantasía en español. Sinopsis, reparto y detalles en {$brand}.",
			),
			'j-drama'         => array(
				'title' => "J-Dramas Online en Español: Series Japonesas Completas | {$brand}",
				'desc'  => "Ver J-Dramas y series japonesas online en español en {$brand}. Fichas técnicas, sinopsis, actores y recomendaciones actualizadas.",
			),
			'series'          => array(
				'title' => "Series Asiáticas Online en Español: K-Dramas, C-Dramas y J-Dramas | {$brand}",
				'desc'  => "Catálogo completo de series asiáticas online en español: dramas coreanos, chinos y japoneses con sinopsis, reparto y capítulos en {$brand}.",
			),
			'peliculas'       => array(
				'title' => "Películas Asiáticas Online en Español: Cine Coreano, Chino y Japonés | {$brand}",
				'desc'  => "Encuentra las mejores películas asiáticas online en español en {$brand}. Romance, acción, drama y estrenos con ficha técnica y reparto.",
			),
			'actores'         => array(
				'title' => "Actores y Actrices Asiáticos: Biografías, Edad y Filmografía | {$brand}",
				'desc'  => "Consulta biografías, fichas personales, edad, estatura, series y películas de tus actores y actrices favoritos de K-Dramas y cine asiático.",
			),
			'estrenos'        => array(
				'title' => "Estrenos 2026 de Series y Películas Asiáticas en Español | {$brand}",
				'desc'  => "Todos los estrenos de K-Dramas, C-Dramas, J-Dramas y películas asiáticas en español. Fechas de estreno, sinopsis y reparto en {$brand}.",
			),
			'coreanas'        => array(
				'title' => "Series y Películas Coreanas Online en Español | {$brand}",
				'desc'  => "Lo mejor del entretenimiento surcoreano en español: K-Dramas, películas coreanas, sinopsis y reparto completo en {$brand}.",
			),
			'chinas'          => array(
				'title' => "Series y Películas Chinas Online en Español | {$brand}",
				'desc'  => "Descubre las mejores series y películas chinas (C-Dramas) online en español con fichas completas y reparto en {$brand}.",
			),
			'japonesas'       => array(
				'title' => "Series y Películas Japonesas Online en Español | {$brand}",
				'desc'  => "Explora series japonesas (J-Dramas) y cine japonés online en español con sinopsis, reparto y fichas técnicas en {$brand}.",
			),
			'recomendaciones' => array(
				'title' => "Recomendaciones de K-Dramas, Doramas y Películas Asiáticas | {$brand}",
				'desc'  => "Selección curada de los mejores doramas, series y películas asiáticas recomendadas para ver en español en {$brand}.",
			),
		);

		if ( is_category() ) {
			$term = get_queried_object();
			if ( $term && ! is_wp_error( $term ) ) {
				if ( isset( $cat_map[ $term->slug ] ) ) {
					$out = $cat_map[ $term->slug ];
					$raw_td = trim( wp_strip_all_tags( term_description( $term->term_id, 'category' ) ) );
					if ( '' !== $raw_td ) {
						$out['desc'] = cinelibre_trim_seo_text( $raw_td, 156 );
					}
					return $out;
				}
				return array(
					'title' => sprintf( '%s: Series y Películas Online en Español | %s', $term->name, $brand ),
					'desc'  => sprintf( 'Descubre las mejores series, películas y fichas completas de %s online en español en %s.', $term->name, $brand ),
				);
			}
		}

		if ( is_tag() ) {
			$term = get_queried_object();
			if ( $term && ! is_wp_error( $term ) ) {
				$raw_td = trim( wp_strip_all_tags( term_description( $term->term_id, 'post_tag' ) ) );
				return array(
					'title' => sprintf( '%s: Capítulos, Series y Películas en Español | %s', $term->name, $brand ),
					'desc'  => '' !== $raw_td
						? cinelibre_trim_seo_text( $raw_td, 156 )
						: sprintf( 'Explora todos los capítulos, series y películas de %s online en español en %s.', $term->name, $brand ),
				);
			}
		}

		if ( is_post_type_archive() ) {
			$pt_obj = get_queried_object();
			if ( $pt_obj && ! empty( $pt_obj->name ) ) {
				$slug_key = ( 'serie' === $pt_obj->name ) ? 'series' : ( ( 'pelicula' === $pt_obj->name ) ? 'peliculas' : ( 'actor' === $pt_obj->name ? 'actores' : '' ) );
				$base_seo = ( $slug_key && isset( $cat_map[ $slug_key ] ) )
					? $cat_map[ $slug_key ]
					: array(
						'title' => sprintf( '%s Online en Español | %s', $pt_obj->labels->name, $brand ),
						'desc'  => sprintf( 'Explora el catálogo completo de %s online en español en %s.', $pt_obj->labels->name, $brand ),
					);

				if ( function_exists( 'cinelibre_get_archive_setting' ) ) {
					$arch_cfg = cinelibre_get_archive_setting( $pt_obj->name );
					if ( ! empty( $arch_cfg['seo_title'] ) ) {
						$base_seo['title'] = $arch_cfg['seo_title'];
					} elseif ( ! empty( $arch_cfg['title'] ) ) {
						$base_seo['title'] = sprintf( '%s | %s', $arch_cfg['title'], $brand );
					}
					if ( ! empty( $arch_cfg['seo_desc'] ) ) {
						$base_seo['desc'] = cinelibre_trim_seo_text( $arch_cfg['seo_desc'], 156 );
					} elseif ( ! empty( $arch_cfg['description'] ) ) {
						$base_seo['desc'] = cinelibre_trim_seo_text( $arch_cfg['description'], 156 );
					}
				}
				return $base_seo;
			}
		}

		return array();
	}
}

/**
 * Helper: Trim text cleanly to max length at a word boundary for SEO Meta Descriptions.
 */
if ( ! function_exists( 'cinelibre_trim_seo_text' ) ) {
	function cinelibre_trim_seo_text( $text, $max = 156 ) {
		$text = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $text ) ) );
		if ( mb_strlen( $text ) <= $max ) {
			return $text;
		}
		$cut = mb_substr( $text, 0, $max - 3 );
		$last_space = mb_strrpos( $cut, ' ' );
		if ( false !== $last_space && $last_space > ( $max * 0.6 ) ) {
			$cut = mb_substr( $cut, 0, $last_space );
		}
		return rtrim( $cut, " ,.;:-" ) . '...';
	}
}

/**
 * Build smart default SEO data for a post from its actual content, Hero, Ficha Técnica/Biográfica, and Sinopsis.
 */
function cinelibre_build_default_seo_data( $post_id ) {
	$post = get_post( $post_id );
	if ( ! $post ) {
		return array();
	}

	$site_name     = cinelibre_seo_brand_name();
	$raw_content   = $post->post_content;
	$pt            = $post->post_type;
	$details       = function_exists( 'cinelibre_find_block_attrs' ) ? cinelibre_find_block_attrs( $raw_content, 'orbital/details' ) : array();
	$actor_details = function_exists( 'cinelibre_find_block_attrs' ) ? cinelibre_find_block_attrs( $raw_content, 'orbital/actor-details' ) : array();
	$synopsis      = function_exists( 'cinelibre_find_block_attrs' ) ? cinelibre_find_block_attrs( $raw_content, 'orbital/synopsis' ) : array();

	$clean_title = cinelibre_clean_seo_entity_title( get_the_title( $post_id ) );
	$short_raw   = function_exists( 'cinelibre_get_card_title' ) ? cinelibre_get_card_title( $post_id ) : get_the_title( $post_id );
	$short_name  = cinelibre_clean_seo_entity_title( $short_raw );
	if ( '' === $short_name ) {
		$short_name = $clean_title;
	}
	$year        = ! empty( $details['anio'] ) ? trim( (string) $details['anio'] ) : '';
	if ( '' === $year && ! empty( $details['estreno'] ) && preg_match( '/\b(19|20)\d{2}\b/', (string) $details['estreno'], $ym ) ) {
		$year = $ym[0];
	}

	// 1. Optimized Spanish/LATAM SEO Title built from real article data
	if ( 'serie' === $pt ) {
		$base = ! empty( $details['titulo'] ) ? cinelibre_clean_seo_entity_title( $details['titulo'] ) : $short_name;
		$yr   = $year ? " ({$year})" : '';
		$cand = "{$base}{$yr}: Ver Serie Online en Español | {$site_name}";
		$default_title = mb_strlen( $cand ) <= 66 ? $cand : "{$base}{$yr} Online en Español | {$site_name}";
	} elseif ( 'pelicula' === $pt ) {
		$base = ! empty( $details['titulo'] ) ? cinelibre_clean_seo_entity_title( $details['titulo'] ) : $short_name;
		$yr   = $year ? " ({$year})" : '';
		$cand = "{$base}{$yr}: Ver Película Online en Español | {$site_name}";
		$default_title = mb_strlen( $cand ) <= 66 ? $cand : "{$base}{$yr} Película Online | {$site_name}";
	} elseif ( 'actor' === $pt ) {
		$base = ! empty( $actor_details['nombre_artistico'] ) ? cinelibre_clean_seo_entity_title( $actor_details['nombre_artistico'] ) : $short_name;
		$default_title = "{$base}: Biografía, Edad, Series y Películas | {$site_name}";
	} elseif ( 'page' === $pt ) {
		$clean_page = str_replace( 'Tú mundo', 'Tu mundo', $clean_title );
		if ( (int) get_option( 'page_on_front' ) === (int) $post_id ) {
			$default_title = "CineLibre: Ver Series Asiáticas, K-Dramas y Películas Online en Español";
		} else {
			$default_title = ( false !== stripos( $clean_page, $site_name ) ) ? $clean_page : "{$clean_page} | {$site_name}";
		}
	} else {
		$default_title = "{$clean_title} | {$site_name}";
	}

	// 2. Default Meta Description built from the first real narrative paragraph (or Sinopsis/Biografía)
	$first_para = function_exists( 'cinelibre_extract_first_paragraph' ) ? cinelibre_extract_first_paragraph( $raw_content ) : '';
	if ( ! empty( $first_para ) && mb_strlen( $first_para ) >= 40 ) {
		$default_desc = $first_para;
	} elseif ( ! empty( $synopsis['content'] ) ) {
		$default_desc = wp_strip_all_tags( $synopsis['content'] );
	} elseif ( ! empty( $post->post_excerpt ) ) {
		$default_desc = wp_strip_all_tags( $post->post_excerpt );
	} elseif ( ! empty( $first_para ) ) {
		$default_desc = $first_para;
	} else {
		$default_desc = wp_strip_all_tags( strip_shortcodes( $raw_content ) );
	}

	// Smart Spanish fallback if post has no paragraphs yet (e.g., newly auto-created actor)
	if ( '' === trim( (string) $default_desc ) ) {
		if ( 'actor' === $pt ) {
			$default_desc = sprintf( 'Conoce la biografía, edad, ficha personal, series y películas de %s en %s.', $short_name, $site_name );
		} elseif ( 'serie' === $pt ) {
			$default_desc = sprintf( 'Ver %s online en español en %s. Consulta la sinopsis, ficha técnica, reparto completo y capítulos.', $short_name, $site_name );
		} elseif ( 'pelicula' === $pt ) {
			$default_desc = sprintf( 'Ver la película %s online en español en %s. Sinopsis, ficha técnica, reparto y detalles.', $short_name, $site_name );
		} else {
			$default_desc = sprintf( '%s en %s.', $clean_title, $site_name );
		}
	}
	$default_desc = cinelibre_trim_seo_text( $default_desc, 156 );

	// 3. Default Google / Social Image ID
	$default_img_id = has_post_thumbnail( $post_id ) ? (int) get_post_thumbnail_id( $post_id ) : 0;

	// 4. Default Editable Key-Value JSON-LD Schema rows
	$schema_rows = array();

	if ( 'actor' === $pt ) {
		$actor_name = ! empty( $actor_details['nombre_artistico'] ) ? $actor_details['nombre_artistico'] : $short_name;
		$schema_rows[] = array( 'key' => '@type', 'value' => 'Person' );
		$schema_rows[] = array( 'key' => 'name', 'value' => $actor_name );
		if ( ! empty( $actor_details['nombre_real'] ) && $actor_details['nombre_real'] !== $actor_name ) {
			$schema_rows[] = array( 'key' => 'alternateName', 'value' => $actor_details['nombre_real'] );
		} elseif ( ! empty( $actor_details['nombre_original'] ) ) {
			$schema_rows[] = array( 'key' => 'alternateName', 'value' => $actor_details['nombre_original'] );
		}
		$schema_rows[] = array( 'key' => 'jobTitle', 'value' => ! empty( $actor_details['profesion'] ) ? $actor_details['profesion'] : 'Actor' );
		if ( ! empty( $actor_details['fecha_nacimiento'] ) ) {
			$schema_rows[] = array( 'key' => 'birthDate', 'value' => $actor_details['fecha_nacimiento'] );
		}
		if ( ! empty( $actor_details['lugar_nacimiento'] ) ) {
			$schema_rows[] = array( 'key' => 'birthPlace', 'value' => $actor_details['lugar_nacimiento'] );
		}
		if ( ! empty( $actor_details['nacionalidad'] ) ) {
			$schema_rows[] = array( 'key' => 'nationality', 'value' => $actor_details['nacionalidad'] );
		}
		if ( ! empty( $actor_details['estatura'] ) ) {
			$schema_rows[] = array( 'key' => 'height', 'value' => $actor_details['estatura'] );
		}
		if ( $default_desc ) {
			$schema_rows[] = array( 'key' => 'description', 'value' => $default_desc );
		}
	} elseif ( 'pelicula' === $pt || 'serie' === $pt ) {
		$schema_rows[] = array( 'key' => '@type', 'value' => ( 'pelicula' === $pt ? 'Movie' : 'TVSeries' ) );
		$schema_rows[] = array( 'key' => 'name', 'value' => ! empty( $details['titulo'] ) ? $details['titulo'] : $short_name );
		if ( ! empty( $details['titulo_original'] ) ) {
			$schema_rows[] = array( 'key' => 'alternateName', 'value' => $details['titulo_original'] );
		} elseif ( ! empty( $details['titulo_internacional'] ) ) {
			$schema_rows[] = array( 'key' => 'alternateName', 'value' => $details['titulo_internacional'] );
		}
		if ( $default_desc ) {
			$schema_rows[] = array( 'key' => 'description', 'value' => $default_desc );
		}
		if ( ! empty( $details['genero'] ) ) {
			$schema_rows[] = array( 'key' => 'genre', 'value' => $details['genero'] );
		}
		if ( ! empty( $details['pais'] ) ) {
			$schema_rows[] = array( 'key' => 'countryOfOrigin', 'value' => $details['pais'] );
		}
		// Always target Spanish / LATAM SEO audience regardless of original audio language
		$schema_rows[] = array( 'key' => 'inLanguage', 'value' => 'es' );
		if ( ! empty( $details['director'] ) ) {
			$schema_rows[] = array( 'key' => 'director', 'value' => $details['director'] );
		}
		if ( ! empty( $details['guionista'] ) ) {
			$schema_rows[] = array( 'key' => 'author', 'value' => $details['guionista'] );
		}
		if ( ! empty( $details['productora'] ) ) {
			$schema_rows[] = array( 'key' => 'productionCompany', 'value' => $details['productora'] );
		}
		if ( ! empty( $details['estreno'] ) ) {
			$schema_rows[] = array( 'key' => 'dateCreated', 'value' => $details['estreno'] );
		} elseif ( ! empty( $details['anio'] ) ) {
			$schema_rows[] = array( 'key' => 'dateCreated', 'value' => $details['anio'] );
		}
	} else {
		$schema_rows[] = array( 'key' => '@type', 'value' => ( 'page' === $pt ? 'WebPage' : 'Article' ) );
		$schema_rows[] = array( 'key' => 'headline', 'value' => $clean_title );
		if ( $default_desc ) {
			$schema_rows[] = array( 'key' => 'description', 'value' => $default_desc );
		}
	}

	return array(
		'title'       => $default_title,
		'description' => $default_desc,
		'image_id'    => $default_img_id,
		'robots'      => 'index, follow',
		'canonical'   => '',
		'schema'      => $schema_rows,
	);
}

/**
 * Filter WordPress <title> tag with our custom or auto-optimized Spanish SEO Title
 * across Posts, Series, Películas, Actores, Pages, Categories, Tags, and Archives.
 */
function cinelibre_filter_document_title( $title ) {
	if ( is_front_page() || is_home() ) {
		$sec = cinelibre_get_section_seo();
		if ( ! empty( $sec['title'] ) ) {
			return $sec['title'];
		}
	} elseif ( is_singular( array( 'post', 'page', 'serie', 'pelicula', 'actor' ) ) ) {
		$post_id = get_queried_object_id();
		$custom  = trim( (string) get_post_meta( $post_id, '_cinelibre_seo_title', true ) );
		if ( '' !== $custom ) {
			return $custom;
		}
		$defaults = cinelibre_build_default_seo_data( $post_id );
		if ( ! empty( $defaults['title'] ) ) {
			return $defaults['title'];
		}
	} elseif ( is_category() || is_tag() || is_post_type_archive() ) {
		$sec = cinelibre_get_section_seo();
		if ( ! empty( $sec['title'] ) ) {
			return $sec['title'];
		}
	}

	return $title;
}
add_filter( 'pre_get_document_title', 'cinelibre_filter_document_title', 99 );

/**
 * Register Native SEO Meta Box on Post, Page, Serie, Película, Actor.
 */
function cinelibre_add_seo_meta_box() {
	$screens = array( 'post', 'page', 'serie', 'pelicula', 'actor' );
	foreach ( $screens as $screen ) {
		add_meta_box(
			'cinelibre_seo_metabox',
			__( 'CineLibre SEO Técnico & JSON-LD', 'hostinger-affiliate-theme' ),
			'cinelibre_render_seo_meta_box',
			$screen,
			'normal',
			'high'
		);
	}
}
add_action( 'add_meta_boxes', 'cinelibre_add_seo_meta_box' );

/**
 * Enqueue SEO Meta Box CSS/JS only on post edit screens.
 */
function cinelibre_enqueue_seo_metabox_assets( $hook ) {
	if ( 'post.php' !== $hook && 'post-new.php' !== $hook ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_style(
		'cinelibre-seo-metabox-css',
		get_template_directory_uri() . '/assets/css/seo-metabox.css',
		array(),
		filemtime( get_template_directory() . '/assets/css/seo-metabox.css' )
	);
	wp_enqueue_script(
		'cinelibre-seo-metabox-js',
		get_template_directory_uri() . '/assets/js/seo-metabox.js',
		array( 'jquery' ),
		filemtime( get_template_directory() . '/assets/js/seo-metabox.js' ),
		true
	);
}
add_action( 'admin_enqueue_scripts', 'cinelibre_enqueue_seo_metabox_assets' );

/**
 * Render the Native SEO Meta Box UI (SERP Preview PC/Mobile + Fields + Key-Value JSON-LD Editor).
 */
function cinelibre_render_seo_meta_box( $post ) {
	wp_nonce_field( 'cinelibre_seo_save', 'cinelibre_seo_nonce' );

	$defaults    = cinelibre_build_default_seo_data( $post->ID );
	$seo_title   = get_post_meta( $post->ID, '_cinelibre_seo_title', true );
	$seo_desc    = get_post_meta( $post->ID, '_cinelibre_seo_desc', true );
	$seo_img_id  = (int) get_post_meta( $post->ID, '_cinelibre_seo_image_id', true );
	$seo_robots  = get_post_meta( $post->ID, '_cinelibre_seo_robots', true );
	$seo_canon   = get_post_meta( $post->ID, '_cinelibre_seo_canonical', true );
	$seo_schema  = get_post_meta( $post->ID, '_cinelibre_seo_schema', true );

	if ( '' === trim( (string) $seo_title ) ) {
		$seo_title = $defaults['title'];
	}
	if ( '' === trim( (string) $seo_desc ) ) {
		$seo_desc = $defaults['description'];
	}
	if ( ! $seo_img_id && ! empty( $defaults['image_id'] ) ) {
		$seo_img_id = (int) $defaults['image_id'];
	}
	if ( '' === trim( (string) $seo_robots ) ) {
		$seo_robots = 'index, follow';
	}
	if ( ! is_array( $seo_schema ) || empty( $seo_schema ) ) {
		$seo_schema = $defaults['schema'];
	}

	$img_url      = $seo_img_id ? wp_get_attachment_image_url( $seo_img_id, 'medium' ) : '';
	$site_name    = get_bloginfo( 'name' );
	$site_host    = wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	$site_icon    = get_site_icon_url( 32 );
	$slug         = $post->post_name ? $post->post_name : sanitize_title( $post->post_title );
	$pt_obj       = get_post_type_object( $post->post_type );
	$pt_slug      = ( $pt_obj && ! empty( $pt_obj->rewrite['slug'] ) ) ? $pt_obj->rewrite['slug'] : '';
	$base_crumb   = $site_host . ( $pt_slug ? ' › ' . $pt_slug : '' );
	?>
	<div class="cl-seo-box"
	     data-site-name="<?php echo esc_attr( $site_name ); ?>"
	     data-base-crumb="<?php echo esc_attr( $base_crumb ); ?>"
	     data-defaults="<?php echo esc_attr( wp_json_encode( $defaults ) ); ?>">

		<!-- Tabs Navigation -->
		<div class="cl-seo-tabs" role="tablist">
			<button type="button" class="cl-seo-tab is-active" data-tab="general">Vista previa y Metadatos</button>
			<button type="button" class="cl-seo-tab" data-tab="schema">Datos Estructurados (JSON-LD)</button>
		</div>

		<!-- TAB 1: SERP Preview + Core SEO Fields -->
		<div class="cl-seo-panel is-active" data-panel="general">

			<!-- SERP Preview Card -->
			<div class="cl-serp-wrapper">
				<div class="cl-serp-toolbar">
					<span class="cl-serp-heading">Vista previa en Google</span>
					<div class="cl-serp-device-switch">
						<button type="button" class="cl-serp-device-btn is-active" data-device="desktop">PC</button>
						<button type="button" class="cl-serp-device-btn" data-device="mobile">Móvil</button>
					</div>
				</div>

				<div class="cl-serp-preview is-desktop" id="cl-serp-preview">
					<div class="cl-serp-site-row">
						<?php if ( $site_icon ) : ?>
							<img src="<?php echo esc_url( $site_icon ); ?>" alt="" class="cl-serp-favicon" />
						<?php else : ?>
							<span class="cl-serp-favicon-fallback"><?php echo esc_html( mb_strtoupper( mb_substr( $site_name, 0, 1 ) ) ); ?></span>
						<?php endif; ?>
						<div class="cl-serp-site-meta">
							<span class="cl-serp-site-name"><?php echo esc_html( $site_name ); ?></span>
							<span class="cl-serp-url" id="cl-serp-url"><?php echo esc_html( $base_crumb . ' › ' . ( $slug ? $slug : 'tu-enlace' ) ); ?></span>
						</div>
					</div>
					<div class="cl-serp-body-row">
						<div class="cl-serp-text-col">
							<div class="cl-serp-title" id="cl-serp-title"><?php echo esc_html( $seo_title ); ?></div>
							<div class="cl-serp-desc" id="cl-serp-desc"><?php echo esc_html( $seo_desc ); ?></div>
						</div>
						<div class="cl-serp-thumb-col <?php echo empty( $img_url ) ? 'is-empty' : ''; ?>" id="cl-serp-thumb-wrap">
							<img src="<?php echo esc_url( $img_url ); ?>" alt="" id="cl-serp-thumb" />
						</div>
					</div>
				</div>
			</div>

			<!-- Editable SEO Fields -->
			<div class="cl-seo-fields">
				<div class="cl-seo-field">
					<div class="cl-seo-label-row">
						<label for="cl-seo-title-input">Título SEO</label>
						<span class="cl-seo-counter" id="cl-seo-title-counter">0 / 60</span>
					</div>
					<input type="text" id="cl-seo-title-input" name="cinelibre_seo_title" value="<?php echo esc_attr( $seo_title ); ?>" placeholder="Título que aparecerá en Google..." />
					<div class="cl-seo-meter"><span id="cl-seo-title-bar"></span></div>
				</div>

				<div class="cl-seo-field">
					<div class="cl-seo-label-row">
						<label for="cl-seo-slug-input">Slug (URL amigable)</label>
						<span class="cl-seo-hint">Solo minúsculas y guiones</span>
					</div>
					<input type="text" id="cl-seo-slug-input" name="cinelibre_seo_slug" value="<?php echo esc_attr( $slug ); ?>" placeholder="ej: amarrados-al-amor" />
				</div>

				<div class="cl-seo-field">
					<div class="cl-seo-label-row">
						<label for="cl-seo-desc-input">Meta descripción</label>
						<span class="cl-seo-counter" id="cl-seo-desc-counter">0 / 160</span>
					</div>
					<textarea id="cl-seo-desc-input" name="cinelibre_seo_desc" rows="3" placeholder="Resumen atractivo para Google y redes sociales..."><?php echo esc_textarea( $seo_desc ); ?></textarea>
					<div class="cl-seo-meter"><span id="cl-seo-desc-bar"></span></div>
				</div>

				<div class="cl-seo-field-grid">
					<div class="cl-seo-field">
						<label>Imagen principal para Google / Redes (puede ser distinta al póster)</label>
						<div class="cl-seo-img-picker">
							<input type="hidden" id="cl-seo-image-id" name="cinelibre_seo_image_id" value="<?php echo esc_attr( $seo_img_id ); ?>" />
							<div class="cl-seo-img-preview-box" id="cl-seo-img-preview-box">
								<?php if ( $img_url ) : ?>
									<img src="<?php echo esc_url( $img_url ); ?>" alt="" />
								<?php else : ?>
									<span>Sin imagen</span>
								<?php endif; ?>
							</div>
							<div class="cl-seo-img-actions">
								<button type="button" class="button button-secondary" id="cl-seo-pick-img">Elegir / Subir imagen</button>
								<button type="button" class="button button-link-delete" id="cl-seo-clear-img" <?php echo $img_url ? '' : 'style="display:none;"'; ?>>Quitar</button>
								<p class="description">Recomendado: horizontal 1200×630 o máx. 1000px WebP.</p>
							</div>
						</div>
					</div>

					<div class="cl-seo-field">
						<label for="cl-seo-robots">Indexación (Robots)</label>
						<select id="cl-seo-robots" name="cinelibre_seo_robots">
							<option value="index, follow" <?php selected( $seo_robots, 'index, follow' ); ?>>Indexar y seguir enlaces (index, follow)</option>
							<option value="noindex, follow" <?php selected( $seo_robots, 'noindex, follow' ); ?>>No indexar (noindex, follow)</option>
							<option value="noindex, nofollow" <?php selected( $seo_robots, 'noindex, nofollow' ); ?>>No indexar ni seguir (noindex, nofollow)</option>
						</select>

						<label for="cl-seo-canonical" style="margin-top:12px;display:block;">URL Canónica (opcional)</label>
						<input type="url" id="cl-seo-canonical" name="cinelibre_seo_canonical" value="<?php echo esc_attr( $seo_canon ); ?>" placeholder="Por defecto usa la URL actual del post" />
					</div>
				</div>
			</div>
		</div>

		<!-- TAB 2: Key-Value Editable JSON-LD Schema -->
		<div class="cl-seo-panel" data-panel="schema">
			<div class="cl-schema-top">
				<div>
					<strong>Propiedades JSON-LD (Clave → Valor)</strong>
					<p class="description" style="margin:2px 0 0;">Edita cualquier valor o añade propiedades personalizadas. Los actores del bloque Reparto, la imagen y el botón WatchAction se enlazan automáticamente.</p>
				</div>
				<div class="cl-schema-top-actions">
					<button type="button" class="button button-secondary" id="cl-schema-regen">Regenerar desde contenido</button>
					<button type="button" class="button button-primary" id="cl-schema-add">+ Añadir campo</button>
				</div>
			</div>

			<div class="cl-schema-rows" id="cl-schema-rows">
				<?php foreach ( $seo_schema as $row ) :
					$k = isset( $row['key'] ) ? $row['key'] : '';
					$v = isset( $row['value'] ) ? $row['value'] : '';
					?>
					<div class="cl-schema-row">
						<input type="text" class="cl-schema-key" name="cinelibre_schema_key[]" value="<?php echo esc_attr( $k ); ?>" placeholder="Clave (ej: director, genre...)" />
						<input type="text" class="cl-schema-val" name="cinelibre_schema_val[]" value="<?php echo esc_attr( $v ); ?>" placeholder="Valor..." />
						<button type="button" class="button cl-schema-remove" aria-label="Eliminar fila">&times;</button>
					</div>
				<?php endforeach; ?>
			</div>

			<details class="cl-schema-json-preview">
				<summary>Ver JSON-LD generado</summary>
				<pre id="cl-schema-json-code"></pre>
			</details>
		</div>
	</div>
	<?php
}

/**
 * Save SEO Meta Box fields and auto-fill any empty values with smart defaults on save_post.
 */
function cinelibre_save_seo_meta_box( $post_id, $post ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) ) {
		return;
	}
	if ( ! in_array( $post->post_type, array( 'post', 'page', 'serie', 'pelicula', 'actor' ), true ) ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$defaults   = cinelibre_build_default_seo_data( $post_id );
	$from_form  = isset( $_POST['cinelibre_seo_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cinelibre_seo_nonce'] ) ), 'cinelibre_seo_save' );

	if ( $from_form ) {
		$title  = sanitize_text_field( wp_unslash( $_POST['cinelibre_seo_title'] ?? '' ) );
		$desc   = sanitize_textarea_field( wp_unslash( $_POST['cinelibre_seo_desc'] ?? '' ) );
		$img_id = absint( $_POST['cinelibre_seo_image_id'] ?? 0 );
		$robots = sanitize_text_field( wp_unslash( $_POST['cinelibre_seo_robots'] ?? 'index, follow' ) );
		$canon  = esc_url_raw( wp_unslash( $_POST['cinelibre_seo_canonical'] ?? '' ) );
		$slug   = sanitize_title( wp_unslash( $_POST['cinelibre_seo_slug'] ?? '' ) );

		// Auto-fill defaults if left empty
		if ( '' === trim( $title ) ) {
			$title = $defaults['title'];
		}
		if ( '' === trim( $desc ) ) {
			$desc = $defaults['description'];
		}
		if ( ! $img_id && ! empty( $defaults['image_id'] ) ) {
			$img_id = (int) $defaults['image_id'];
		}

		update_post_meta( $post_id, '_cinelibre_seo_title', $title );
		update_post_meta( $post_id, '_cinelibre_seo_desc', $desc );
		update_post_meta( $post_id, '_cinelibre_seo_image_id', $img_id );
		update_post_meta( $post_id, '_cinelibre_seo_robots', $robots );
		update_post_meta( $post_id, '_cinelibre_seo_canonical', $canon );

		// Save editable JSON-LD Key-Value rows
		$keys   = isset( $_POST['cinelibre_schema_key'] ) && is_array( $_POST['cinelibre_schema_key'] ) ? wp_unslash( $_POST['cinelibre_schema_key'] ) : array();
		$vals   = isset( $_POST['cinelibre_schema_val'] ) && is_array( $_POST['cinelibre_schema_val'] ) ? wp_unslash( $_POST['cinelibre_schema_val'] ) : array();
		$schema = array();
		foreach ( $keys as $i => $raw_k ) {
			$k = sanitize_text_field( (string) $raw_k );
			$v = isset( $vals[ $i ] ) ? sanitize_text_field( (string) $vals[ $i ] ) : '';
			if ( '' !== $k && '' !== $v ) {
				$schema[] = array( 'key' => $k, 'value' => $v );
			}
		}
		if ( empty( $schema ) ) {
			$schema = $defaults['schema'];
		}
		update_post_meta( $post_id, '_cinelibre_seo_schema', $schema );

		// Update post slug (post_name) if changed inside SEO box
		if ( '' !== $slug && $slug !== $post->post_name ) {
			remove_action( 'save_post', 'cinelibre_save_seo_meta_box', 20 );
			wp_update_post( array(
				'ID'        => $post_id,
				'post_name' => $slug,
			) );
			add_action( 'save_post', 'cinelibre_save_seo_meta_box', 20, 2 );
		}
	} else {
		// Gutenberg REST save without classic POST: auto-populate missing defaults
		if ( '' === trim( (string) get_post_meta( $post_id, '_cinelibre_seo_title', true ) ) && ! empty( $defaults['title'] ) ) {
			update_post_meta( $post_id, '_cinelibre_seo_title', $defaults['title'] );
		}
		if ( '' === trim( (string) get_post_meta( $post_id, '_cinelibre_seo_desc', true ) ) && ! empty( $defaults['description'] ) ) {
			update_post_meta( $post_id, '_cinelibre_seo_desc', $defaults['description'] );
		}
		if ( ! (int) get_post_meta( $post_id, '_cinelibre_seo_image_id', true ) && ! empty( $defaults['image_id'] ) ) {
			update_post_meta( $post_id, '_cinelibre_seo_image_id', (int) $defaults['image_id'] );
		}
		$existing_schema = get_post_meta( $post_id, '_cinelibre_seo_schema', true );
		if ( ( ! is_array( $existing_schema ) || empty( $existing_schema ) ) && ! empty( $defaults['schema'] ) ) {
			update_post_meta( $post_id, '_cinelibre_seo_schema', $defaults['schema'] );
		}
	}
}
add_action( 'save_post', 'cinelibre_save_seo_meta_box', 20, 2 );
