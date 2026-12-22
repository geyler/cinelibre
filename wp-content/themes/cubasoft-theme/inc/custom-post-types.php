<?php
/**
 * Custom Post Types: Series, Películas y Actores
 *
 * All three share WordPress's native Categories ('category') and Tags ('post_tag')
 * so content organization and taxonomies work identically across the entire site.
 *
 * @package WordPress
 * @subpackage Orbital
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register Series, Películas, and Actores CPTs.
 */
function cinelibre_register_custom_post_types() {
	$shared_supports   = array( 'title', 'editor', 'thumbnail', 'excerpt', 'comments', 'custom-fields', 'revisions' );
	$shared_taxonomies = array( 'category', 'post_tag' );
	$hero_template     = array(
		array( 'orbital/post-hero' ),
		array(
			'core/paragraph',
			array(
				'placeholder' => __( 'Escribe aquí la introducción o biografía...', 'hostinger-affiliate-theme' ),
			),
		),
	);

	// 1. Series
	register_post_type( 'serie', array(
		'labels' => array(
			'name'               => __( 'Series', 'hostinger-affiliate-theme' ),
			'singular_name'      => __( 'Serie', 'hostinger-affiliate-theme' ),
			'add_new'            => __( 'Añadir nueva', 'hostinger-affiliate-theme' ),
			'add_new_item'       => __( 'Añadir nueva serie', 'hostinger-affiliate-theme' ),
			'edit_item'          => __( 'Editar serie', 'hostinger-affiliate-theme' ),
			'new_item'           => __( 'Nueva serie', 'hostinger-affiliate-theme' ),
			'view_item'          => __( 'Ver serie', 'hostinger-affiliate-theme' ),
			'search_items'       => __( 'Buscar series', 'hostinger-affiliate-theme' ),
			'not_found'          => __( 'No se encontraron series', 'hostinger-affiliate-theme' ),
			'menu_name'          => __( 'Series', 'hostinger-affiliate-theme' ),
		),
		'public'             => true,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'show_in_rest'       => true,
		'rest_base'          => 'serie',
		'menu_position'      => 5,
		'menu_icon'          => 'dashicons-video-alt3',
		'has_archive'        => true,
		'rewrite'            => array( 'slug' => 'series', 'with_front' => false ),
		'supports'           => $shared_supports,
		'taxonomies'         => $shared_taxonomies,
		'template'           => $hero_template,
	) );

	// 2. Películas
	register_post_type( 'pelicula', array(
		'labels' => array(
			'name'               => __( 'Películas', 'hostinger-affiliate-theme' ),
			'singular_name'      => __( 'Película', 'hostinger-affiliate-theme' ),
			'add_new'            => __( 'Añadir nueva', 'hostinger-affiliate-theme' ),
			'add_new_item'       => __( 'Añadir nueva película', 'hostinger-affiliate-theme' ),
			'edit_item'          => __( 'Editar película', 'hostinger-affiliate-theme' ),
			'new_item'           => __( 'Nueva película', 'hostinger-affiliate-theme' ),
			'view_item'          => __( 'Ver película', 'hostinger-affiliate-theme' ),
			'search_items'       => __( 'Buscar películas', 'hostinger-affiliate-theme' ),
			'not_found'          => __( 'No se encontraron películas', 'hostinger-affiliate-theme' ),
			'menu_name'          => __( 'Películas', 'hostinger-affiliate-theme' ),
		),
		'public'             => true,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'show_in_rest'       => true,
		'rest_base'          => 'pelicula',
		'menu_position'      => 6,
		'menu_icon'          => 'dashicons-format-video',
		'has_archive'        => true,
		'rewrite'            => array( 'slug' => 'peliculas', 'with_front' => false ),
		'supports'           => $shared_supports,
		'taxonomies'         => $shared_taxonomies,
		'template'           => $hero_template,
	) );

	// 3. Actores
	register_post_type( 'actor', array(
		'labels' => array(
			'name'               => __( 'Actores', 'hostinger-affiliate-theme' ),
			'singular_name'      => __( 'Actor', 'hostinger-affiliate-theme' ),
			'add_new'            => __( 'Añadir nuevo', 'hostinger-affiliate-theme' ),
			'add_new_item'       => __( 'Añadir nuevo actor', 'hostinger-affiliate-theme' ),
			'edit_item'          => __( 'Editar actor', 'hostinger-affiliate-theme' ),
			'new_item'           => __( 'Nuevo actor', 'hostinger-affiliate-theme' ),
			'view_item'          => __( 'Ver actor', 'hostinger-affiliate-theme' ),
			'search_items'       => __( 'Buscar actores', 'hostinger-affiliate-theme' ),
			'not_found'          => __( 'No se encontraron actores', 'hostinger-affiliate-theme' ),
			'menu_name'          => __( 'Actores', 'hostinger-affiliate-theme' ),
		),
		'public'             => true,
		'show_ui'            => true,
		'show_in_menu'       => true,
		'show_in_rest'       => true,
		'rest_base'          => 'actor',
		'menu_position'      => 7,
		'menu_icon'          => 'dashicons-groups',
		'has_archive'        => true,
		'rewrite'            => array( 'slug' => 'actores', 'with_front' => false ),
		'supports'           => $shared_supports,
		'taxonomies'         => $shared_taxonomies,
		'template'           => array(
			array( 'orbital/post-hero' ),
			array( 'orbital/actor-details' ),
			array( 'orbital/synopsis', array( 'mode' => 'biography', 'title' => 'Biografía' ) ),
		),
	) );
}
add_action( 'init', 'cinelibre_register_custom_post_types', 5 );

/**
 * Flush rewrite rules once after registering the new CPTs so permalinks work immediately.
 */
function cinelibre_maybe_flush_cpt_rewrites() {
	if ( get_option( 'cinelibre_cpts_flushed_v1' ) !== '1' ) {
		flush_rewrite_rules( false );
		update_option( 'cinelibre_cpts_flushed_v1', '1' );
	}
}
add_action( 'init', 'cinelibre_maybe_flush_cpt_rewrites', 99 );

/**
 * Include Series, Películas, and Actores in Category, Tag, Search, and Home queries.
 */
function cinelibre_include_cpts_in_queries( $query ) {
	if ( is_admin() || ! $query->is_main_query() ) {
		return;
	}

	if ( $query->is_category() || $query->is_tag() || $query->is_search() || $query->is_home() ) {
		$query->set( 'post_type', array( 'post', 'serie', 'pelicula', 'actor' ) );
		$query->set( 'post_status', 'publish' );
		$query->set( 'posts_per_page', 24 );
	} elseif ( $query->is_post_type_archive( array( 'serie', 'pelicula', 'actor' ) ) ) {
		$query->set( 'post_status', 'publish' );
		$query->set( 'posts_per_page', 24 );
	}
}
add_action( 'pre_get_posts', 'cinelibre_include_cpts_in_queries' );
