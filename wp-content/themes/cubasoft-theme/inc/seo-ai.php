<?php
/**
 * Technical SEO & AI Legibility Module for CineLibre
 *
 * Provides clean Schema.org JSON-LD, OpenGraph/Twitter meta tags,
 * canonical & robots directives, automatic image alt fallbacks,
 * and a dynamic /llms.txt endpoint for AI crawlers.
 *
 * @package WordPress
 * @subpackage Orbital
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Output Native Technical SEO & Open Graph Meta Tags (powered by CineLibre SEO Suite).
 */
function cinelibre_seo_meta_tags() {
	$site_name = get_bloginfo( 'name' );
	$title     = wp_get_document_title();
	$url       = home_url( '/' );
	$canonical = '';
	$desc      = get_bloginfo( 'description' );
	$og_type   = 'website';
	$robots    = is_search() || is_404() ? 'noindex, follow' : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';
	$image     = '';
	$img_w     = 0;
	$img_h     = 0;

	if ( is_front_page() || is_home() ) {
		$sec       = function_exists( 'cinelibre_get_section_seo' ) ? cinelibre_get_section_seo() : array();
		$title     = ! empty( $sec['title'] ) ? $sec['title'] : $title;
		$desc      = ! empty( $sec['desc'] ) ? $sec['desc'] : $desc;
		$canonical = home_url( '/' );
	} elseif ( is_singular() ) {
		global $post;
		$post_id = $post->ID;
		$url     = get_permalink( $post_id );
		$og_type = ( 'pelicula' === $post->post_type ) ? 'video.movie' : ( ( 'serie' === $post->post_type ) ? 'video.tv_show' : ( 'actor' === $post->post_type ? 'profile' : ( is_single() ? 'article' : 'website' ) ) );

		$custom_title = trim( (string) get_post_meta( $post_id, '_cinelibre_seo_title', true ) );
		if ( '' !== $custom_title ) {
			$title = $custom_title;
		}

		$custom_desc = trim( (string) get_post_meta( $post_id, '_cinelibre_seo_desc', true ) );
		if ( '' !== $custom_desc ) {
			$desc = $custom_desc;
		} elseif ( function_exists( 'cinelibre_build_default_seo_data' ) ) {
			$defaults = cinelibre_build_default_seo_data( $post_id );
			$desc     = ! empty( $defaults['description'] ) ? $defaults['description'] : $desc;
		} else {
			$raw  = has_excerpt( $post_id ) ? get_the_excerpt( $post_id ) : wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
			$desc = wp_trim_words( $raw, 28, '...' );
		}

		$custom_canon = trim( (string) get_post_meta( $post_id, '_cinelibre_seo_canonical', true ) );
		$canonical    = '' !== $custom_canon ? $custom_canon : $url;

		$custom_robots = trim( (string) get_post_meta( $post_id, '_cinelibre_seo_robots', true ) );
		if ( '' !== $custom_robots ) {
			$robots = ( 'index, follow' === $custom_robots )
				? 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1'
				: $custom_robots;
		}

		// Dedicated Google/Social SEO Image first, fallback to Featured Image
		$seo_img_id = (int) get_post_meta( $post_id, '_cinelibre_seo_image_id', true );
		if ( ! $seo_img_id && has_post_thumbnail( $post_id ) ) {
			$seo_img_id = (int) get_post_thumbnail_id( $post_id );
		}
		if ( $seo_img_id ) {
			$src = wp_get_attachment_image_src( $seo_img_id, 'full' );
			if ( $src && ! empty( $src[0] ) ) {
				$image = $src[0];
				$img_w = ! empty( $src[1] ) ? (int) $src[1] : 0;
				$img_h = ! empty( $src[2] ) ? (int) $src[2] : 0;
			}
		}
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( $term && ! is_wp_error( $term ) ) {
			$url       = get_term_link( $term );
			$canonical = $url;
			$sec       = function_exists( 'cinelibre_get_section_seo' ) ? cinelibre_get_section_seo() : array();
			if ( ! empty( $sec['title'] ) ) {
				$title = $sec['title'];
			}
			if ( ! empty( $sec['desc'] ) ) {
				$desc = $sec['desc'];
			}
		}
	} elseif ( is_post_type_archive() ) {
		$pt_obj = get_queried_object();
		if ( $pt_obj && ! empty( $pt_obj->name ) ) {
			$url       = get_post_type_archive_link( $pt_obj->name );
			$canonical = $url;
			$sec       = function_exists( 'cinelibre_get_section_seo' ) ? cinelibre_get_section_seo() : array();
			if ( ! empty( $sec['title'] ) ) {
				$title = $sec['title'];
			}
			if ( ! empty( $sec['desc'] ) ) {
				$desc = $sec['desc'];
			}
		}
	} elseif ( is_search() ) {
		$url  = get_search_link();
		$desc = sprintf( 'Resultados de búsqueda para "%s" en %s', get_search_query(), $site_name );
	} else {
		$canonical = $url;
	}

	if ( empty( $image ) ) {
		$logo_id = get_theme_mod( 'custom_logo' );
		if ( $logo_id ) {
			$image = wp_get_attachment_image_url( $logo_id, 'full' );
		}
	}

	if ( ! empty( $desc ) ) {
		echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	if ( ! is_search() && ! is_404() && ! empty( $canonical ) && ! is_wp_error( $canonical ) ) {
		echo '<link rel="canonical" href="' . esc_url( $canonical ) . '">' . "\n";
	}
	echo '<meta name="robots" content="' . esc_attr( $robots ) . '">' . "\n";
	echo '<meta http-equiv="content-language" content="es">' . "\n";
	echo '<meta property="og:locale" content="es_LA">' . "\n";
	echo '<meta property="og:locale:alternate" content="es_ES">' . "\n";
	echo '<meta property="og:locale:alternate" content="es_MX">' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( $og_type ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	if ( ! empty( $desc ) ) {
		echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	}
	if ( ! is_wp_error( $url ) ) {
		echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	}
	echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '">' . "\n";
	if ( ! empty( $image ) ) {
		echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
		if ( $img_w && $img_h ) {
			echo '<meta property="og:image:width" content="' . esc_attr( $img_w ) . '">' . "\n";
			echo '<meta property="og:image:height" content="' . esc_attr( $img_h ) . '">' . "\n";
		}
		echo '<meta name="twitter:image" content="' . esc_url( $image ) . '">' . "\n";
	}
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
	if ( ! empty( $desc ) ) {
		echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '">' . "\n";
	}

	// AI Crawler Discovery Link
	echo '<link rel="alternate" type="text/markdown" title="LLMs.txt" href="' . esc_url( home_url( '/llms.txt' ) ) . '">' . "\n";
}
add_action( 'wp_head', 'cinelibre_seo_meta_tags', 2 );

/**
 * Output BreadcrumbList JSON-LD for singular and archive pages.
 */
function cinelibre_breadcrumb_json_ld() {
	if ( is_front_page() || is_home() ) {
		return;
	}

	$items = array(
		array(
			'@type'    => 'ListItem',
			'position' => 1,
			'name'     => get_bloginfo( 'name' ),
			'item'     => home_url( '/' ),
		),
	);

	$pos = 2;
	if ( is_single() ) {
		$cats = get_the_category();
		if ( ! empty( $cats ) ) {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => $pos++,
				'name'     => $cats[0]->name,
				'item'     => get_category_link( $cats[0]->term_id ),
			);
		}
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => $pos,
			'name'     => get_the_title(),
			'item'     => get_permalink(),
		);
	} elseif ( is_page() ) {
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => $pos,
			'name'     => get_the_title(),
			'item'     => get_permalink(),
		);
	} elseif ( is_category() || is_tag() || is_tax() ) {
		$term = get_queried_object();
		if ( $term && ! is_wp_error( $term ) ) {
			$items[] = array(
				'@type'    => 'ListItem',
				'position' => $pos,
				'name'     => $term->name,
				'item'     => get_term_link( $term ),
			);
		}
	}

	$schema = array(
		'@context'        => 'https://schema.org',
		'@type'           => 'BreadcrumbList',
		'itemListElement' => $items,
	);

	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}
add_action( 'wp_head', 'cinelibre_breadcrumb_json_ld', 45 );

/**
 * Render clean native HTML breadcrumbs (replaces Yoast breadcrumbs).
 */
if ( ! function_exists( 'cinelibre_render_breadcrumbs' ) ) {
	function cinelibre_render_breadcrumbs() {
		if ( is_front_page() || is_home() ) {
			return;
		}

		$crumbs = array(
			'<a href="' . esc_url( home_url( '/' ) ) . '" class="text-slate-500 hover:text-[#1877F2] no-underline">' . esc_html__( 'Inicio', 'hostinger-affiliate-theme' ) . '</a>',
		);

		if ( is_singular() ) {
			$pt     = get_post_type();
			$pt_obj = get_post_type_object( $pt );
			if ( in_array( $pt, array( 'serie', 'pelicula', 'actor' ), true ) && $pt_obj ) {
				$archive_link = get_post_type_archive_link( $pt );
				if ( $archive_link ) {
					$crumbs[] = '<a href="' . esc_url( $archive_link ) . '" class="text-slate-500 hover:text-[#1877F2] no-underline">' . esc_html( $pt_obj->labels->name ) . '</a>';
				}
			} elseif ( is_single() ) {
				$cats = get_the_category();
				if ( ! empty( $cats ) ) {
					$crumbs[] = '<a href="' . esc_url( get_category_link( $cats[0]->term_id ) ) . '" class="text-slate-500 hover:text-[#1877F2] no-underline">' . esc_html( $cats[0]->name ) . '</a>';
				}
			}
			$crumbs[] = '<span class="text-slate-800 font-medium" aria-current="page">' . esc_html( get_the_title() ) . '</span>';
		}

		echo '<nav class="breadcrumbs flex flex-wrap items-center gap-1.5 text-xs text-slate-400 mb-4" aria-label="Breadcrumb">';
		echo implode( '<span aria-hidden="true">/</span>', $crumbs );
		echo '</nav>';
	}
}

/**
 * Ensure every image has a meaningful alt attribute for accessibility & AI/SEO.
 */
function cinelibre_auto_image_alt( $attr, $attachment = null ) {
	if ( empty( $attr['alt'] ) ) {
		if ( $attachment && ! empty( $attachment->post_title ) ) {
			$attr['alt'] = sanitize_text_field( $attachment->post_title );
		} elseif ( is_singular() ) {
			$attr['alt'] = sanitize_text_field( get_the_title() );
		}
	}
	return $attr;
}
add_filter( 'wp_get_attachment_image_attributes', 'cinelibre_auto_image_alt', 10, 2 );

/**
 * Clean HTML before output (for Google, AI crawlers, and uniform visual spacing):
 * removes <hr> line separators, empty Gutenberg spacers, and empty <p> tags.
 */
function cinelibre_clean_content_for_seo_and_spacing( $content ) {
	if ( is_admin() || empty( $content ) ) {
		return $content;
	}

	// Remove <hr> / wp-block-separator elements
	$content = preg_replace( '/<hr\b[^>]*\/?>/i', '', $content );

	// Remove Gutenberg wp-block-spacer divs
	$content = preg_replace( '/<div[^>]+class="[^"]*wp-block-spacer[^"]*"[^>]*>\s*<\/div>/i', '', $content );

	// Remove empty paragraphs (<p></p>, <p>&nbsp;</p>, <p><br></p>)
	$content = preg_replace( '/<p[^>]*>(?:\s|&nbsp;|\xC2\xA0|<br\s*\/?>)*<\/p>/i', '', $content );

	// Remove empty button/group wrappers left behind after stripping legacy watch buttons
	$content = preg_replace( '/<div[^>]+class="[^"]*wp-block-(?:buttons|button|group)[^"]*"[^>]*>\s*<\/div>/i', '', $content );

	// Merge consecutive WordPress gallery blocks so split 2+1 or 3+3 mini-galleries flow into one 4-col grid
	$content = preg_replace( '/(<\/figure>\s*)<\/figure>\s*<figure\b[^>]*class="[^"]*wp-block-gallery[^"]*"[^>]*>/i', '$1', $content );

	return $content;
}
add_filter( 'the_content', 'cinelibre_clean_content_for_seo_and_spacing', 99 );

/**
 * Serve dynamic /llms.txt for 100% AI-readable site indexing.
 */
function cinelibre_serve_llms_txt() {
	$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$path        = trim( (string) wp_parse_url( $request_uri, PHP_URL_PATH ), '/' );
	$home_path   = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	$target      = $home_path ? $home_path . '/llms.txt' : 'llms.txt';

	if ( $path !== $target ) {
		return;
	}

	status_header( 200 );
	header( 'Content-Type: text/markdown; charset=utf-8' );
	header( 'X-Robots-Tag: noindex' );

	$site_name = get_bloginfo( 'name' );
	$site_desc = get_bloginfo( 'description' );

	echo "# {$site_name}\n\n";
	if ( $site_desc ) {
		echo "> {$site_desc}\n\n";
	}
	echo "URL: " . esc_url_raw( home_url( '/' ) ) . "\n\n";

	echo "## Categorías Principales\n\n";
	$categories = get_categories( array(
		'orderby'    => 'count',
		'order'      => 'DESC',
		'number'     => 25,
		'hide_empty' => true,
	) );
	foreach ( $categories as $cat ) {
		echo '- [' . $cat->name . '](' . get_category_link( $cat->term_id ) . ') (' . (int) $cat->count . " publicaciones)\n";
	}

	echo "\n## Publicaciones Recientes\n\n";
	$recent = new WP_Query( array(
		'post_type'      => array( 'post', 'page', 'serie', 'pelicula', 'actor' ),
		'post_status'    => 'publish',
		'posts_per_page' => 50,
		'no_found_rows'  => true,
	) );
	if ( $recent->have_posts() ) {
		while ( $recent->have_posts() ) {
			$recent->the_post();
			$summary = wp_trim_words( wp_strip_all_tags( strip_shortcodes( get_the_content() ) ), 24, '...' );
			echo '- [' . get_the_title() . '](' . get_permalink() . '): ' . $summary . "\n";
		}
		wp_reset_postdata();
	}
	exit;
}
add_action( 'template_redirect', 'cinelibre_serve_llms_txt', 1 );
