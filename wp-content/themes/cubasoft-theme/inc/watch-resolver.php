<?php
/**
 * CineLibre Watch URL Resolver (Hides raw streaming URLs from HTML source)
 *
 * - Resolves watch URLs dynamically on click via AJAX so no external URL is exposed in HTML.
 * - Also extracts the first button URL from legacy posts if _cinelibre_watch_url is empty.
 *
 * @package WordPress
 * @subpackage Orbital
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Extract the first button URL from post content (used for legacy posts & migration).
 */
function cinelibre_extract_first_button_url( $content ) {
	if ( empty( $content ) ) {
		return '';
	}

	// 1. Priority: Gutenberg wp-block-button__link or links with btn/button class
	if ( preg_match( '/<a[^>]+class="[^"]*(?:wp-block-button__link|\bbtn\b|\bbutton\b)[^"]*"[^>]+href="([^"]+)"/i', $content, $m ) ) {
		return esc_url_raw( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) );
	}
	if ( preg_match( '/<a[^>]+href="([^"]+)"[^>]+class="[^"]*(?:wp-block-button__link|\bbtn\b|\bbutton\b)[^"]*"/i', $content, $m ) ) {
		return esc_url_raw( html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) );
	}

	// 2. Fallback: orbital/watch-button block attribute
	if ( preg_match( '/wp:orbital\/watch-button\s+\{[^}]*"url"\s*:\s*"([^"]+)"/i', $content, $m ) ) {
		return esc_url_raw( stripslashes( $m[1] ) );
	}

	return '';
}

/**
 * Extract the first clean narrative paragraph from post content (skipping Campo| Valor metadata blocks).
 */
function cinelibre_extract_first_paragraph( $content ) {
	if ( empty( $content ) ) {
		return '';
	}
	if ( preg_match_all( '/<p[^>]*>(.*?)<\/p>/is', $content, $matches ) ) {
		foreach ( $matches[1] as $raw_p ) {
			// Skip key|value metadata blocks
			if ( substr_count( $raw_p, '|' ) >= 2 ) {
				continue;
			}
			$text = trim( wp_strip_all_tags( strip_shortcodes( $raw_p ) ) );
			if ( strlen( $text ) >= 25 ) {
				return wp_trim_words( $text, 30, '...' );
			}
		}
	}
	return wp_trim_words( wp_strip_all_tags( strip_shortcodes( $content ) ), 28, '...' );
}

/**
 * Store an opaque token -> URL mapping in transient (7 days) so raw URLs stay out of HTML.
 */
function cinelibre_create_watch_token( $url ) {
	$url = esc_url_raw( trim( (string) $url ) );
	if ( empty( $url ) ) {
		return '';
	}
	$token = 'clw_' . substr( hash_hmac( 'sha256', $url, wp_salt( 'nonce' ) ), 0, 20 );
	if ( false === get_transient( $token ) ) {
		set_transient( $token, $url, 7 * DAY_IN_SECONDS );
	}
	return $token;
}

/**
 * Pass AJAX endpoint to watch-modal.js.
 */
function cinelibre_localize_watch_modal() {
	if ( wp_script_is( 'orbital-watch-modal-js', 'enqueued' ) || wp_script_is( 'orbital-watch-modal-js', 'registered' ) ) {
		wp_localize_script( 'orbital-watch-modal-js', 'cinelibreWatch', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
		) );
	}
}
add_action( 'wp_enqueue_scripts', 'cinelibre_localize_watch_modal', 99 );
add_action( 'wp_footer', 'cinelibre_localize_watch_modal', 1 );

/**
 * AJAX endpoint (public + logged-in) to resolve watch URL on click.
 */
function cinelibre_ajax_resolve_watch_url() {
	$token   = isset( $_POST['token'] ) ? sanitize_text_field( wp_unslash( $_POST['token'] ) ) : '';
	$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
	$url     = '';

	if ( ! empty( $token ) && 0 === strpos( $token, 'clw_' ) ) {
		$cached = get_transient( $token );
		if ( is_string( $cached ) && ! empty( $cached ) ) {
			$url = esc_url_raw( $cached );
		}
	} elseif ( $post_id > 0 && 'publish' === get_post_status( $post_id ) ) {
		$url = trim( (string) get_post_meta( $post_id, '_cinelibre_watch_url', true ) );
		if ( empty( $url ) ) {
			$url = cinelibre_extract_first_button_url( get_post_field( 'post_content', $post_id ) );
		}
	}

	if ( empty( $url ) ) {
		wp_send_json_error( array( 'message' => 'Enlace no disponible.' ), 404 );
	}

	wp_send_json_success( array( 'url' => $url ) );
}
add_action( 'wp_ajax_cinelibre_resolve_watch_url', 'cinelibre_ajax_resolve_watch_url' );
add_action( 'wp_ajax_nopriv_cinelibre_resolve_watch_url', 'cinelibre_ajax_resolve_watch_url' );

/**
 * Remove legacy first button block from post content when its URL is already in the Hero "Ver ahora" CTA.
 */
function cinelibre_remove_button_by_url( $content, $target_url ) {
	if ( empty( $content ) || empty( $target_url ) ) {
		return $content;
	}
	$quoted = preg_quote( $target_url, '/' );
	$quoted_amp = preg_quote( str_replace( '&', '&amp;', $target_url ), '/' );
	$pattern_url = '(?:' . $quoted . '|' . $quoted_amp . ')';

	// 1. Remove full Gutenberg <!-- wp:buttons -->...<!-- /wp:buttons --> containing that URL
	$new = preg_replace(
		'/<!--\s*wp:buttons[^>]*-->[\s\S]*?' . $pattern_url . '[\s\S]*?<!--\s*\/wp:buttons\s*-->/i',
		'',
		$content,
		1
	);
	if ( is_string( $new ) && $new !== $content ) {
		return $new;
	}

	// 2. Remove rendered <div class="wp-block-buttons...">...</div> containing that URL
	$new = preg_replace(
		'/<div[^>]+class="[^"]*wp-block-buttons[^"]*"[^>]*>[\s\S]*?' . $pattern_url . '[\s\S]*?<\/div>\s*<\/div>/i',
		'',
		$content,
		1
	);
	if ( is_string( $new ) && $new !== $content ) {
		return $new;
	}

	// 3. Remove single <div class="wp-block-button...">...</div> containing that URL
	$new = preg_replace(
		'/<div[^>]+class="[^"]*wp-block-button[^"]*"[^>]*>[\s\S]*?' . $pattern_url . '[\s\S]*?<\/div>/i',
		'',
		$content,
		1
	);
	return is_string( $new ) ? $new : $content;
}

/**
 * Frontend filter: hide duplicate default button inside single post content when Hero already shows "Ver ahora".
 */
function cinelibre_strip_duplicate_watch_button_frontend( $content ) {
	if ( is_admin() || ! is_singular( array( 'post', 'serie', 'pelicula', 'actor' ) ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	$post_id = get_the_ID();
	$url     = trim( (string) get_post_meta( $post_id, '_cinelibre_watch_url', true ) );
	if ( empty( $url ) ) {
		$url = cinelibre_extract_first_button_url( $content );
	}
	if ( empty( $url ) ) {
		return $content;
	}

	return cinelibre_remove_button_by_url( $content, $url );
}
add_filter( 'the_content', 'cinelibre_strip_duplicate_watch_button_frontend', 20 );
