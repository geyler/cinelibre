<?php
/**
 * Visual Post Hero Block for Gutenberg Editor (orbital/post-hero)
 *
 * Allows editing Featured Image, Title, Excerpt, Categories, Tags, and the
 * Hero "Ver ahora" modal CTA link directly inside a live-like Hero at the top
 * of every new post. Renders empty on frontend since header-default.php outputs
 * the full-bleed Hero from the exact same post fields.
 *
 * @package WordPress
 * @subpackage Orbital
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register Hero CTA post meta fields exposed to Gutenberg REST API.
 */
function cinelibre_register_hero_post_meta() {
	$post_types = array( 'post', 'page', 'serie', 'pelicula', 'actor' );

	foreach ( $post_types as $pt ) {
		register_post_meta( $pt, '_cinelibre_watch_url', array(
			'show_in_rest'      => true,
			'single'            => true,
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'esc_url_raw',
			'auth_callback'     => function () {
				return current_user_can( 'edit_posts' );
			},
		) );

		register_post_meta( $pt, '_cinelibre_watch_label', array(
			'show_in_rest'      => true,
			'single'            => true,
			'type'              => 'string',
			'default'           => 'Ver ahora',
			'sanitize_callback' => 'sanitize_text_field',
			'auth_callback'     => function () {
				return current_user_can( 'edit_posts' );
			},
		) );

		register_post_meta( $pt, '_cinelibre_short_title', array(
			'show_in_rest'      => true,
			'single'            => true,
			'type'              => 'string',
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
			'auth_callback'     => function () {
				return current_user_can( 'edit_posts' );
			},
		) );
	}
}
add_action( 'init', 'cinelibre_register_hero_post_meta' );

/**
 * Helper: Get short series/movie name for clusters & cards (falls back to post title).
 */
if ( ! function_exists( 'cinelibre_get_card_title' ) ) {
	function cinelibre_get_card_title( $post_id = null ) {
		$post_id = $post_id ? (int) $post_id : get_the_ID();
		$short   = trim( (string) get_post_meta( $post_id, '_cinelibre_short_title', true ) );
		return '' !== $short ? $short : get_the_title( $post_id );
	}
}

/**
 * Register orbital/post-hero block.
 */
function cinelibre_register_post_hero_block() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	wp_register_script(
		'cinelibre-post-hero-editor',
		get_template_directory_uri() . '/inc/gutenberg/assets/js/post-hero-block.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-i18n' ),
		filemtime( get_template_directory() . '/inc/gutenberg/assets/js/post-hero-block.js' ),
		true
	);

	register_block_type( 'orbital/post-hero', array(
		'editor_script'   => 'cinelibre-post-hero-editor',
		'render_callback' => '__return_empty_string',
	) );
}
add_action( 'init', 'cinelibre_register_post_hero_block' );

/**
 * Auto-insert the Visual Post Hero + intro paragraph on every New Post & Page.
 */
function cinelibre_set_default_post_template() {
	foreach ( array( 'post', 'page' ) as $pt ) {
		$post_type_object = get_post_type_object( $pt );
		if ( ! $post_type_object ) {
			continue;
		}
		$post_type_object->template = array(
			array( 'orbital/post-hero' ),
			array(
				'core/paragraph',
				array(
					'placeholder' => __( 'Escribe aquí la introducción...', 'hostinger-affiliate-theme' ),
				),
			),
		);
	}
}
add_action( 'init', 'cinelibre_set_default_post_template', 20 );
