<?php

function orbital_cluster_initialize()
{

	if (function_exists('register_block_type')) {
		add_action('init', 'orbital_register_clusters_block');
	}
}
add_action('init', 'orbital_cluster_initialize');

function orbital_register_clusters_block()
{
	register_block_type('orbital/clusters', array(
		'editor_script' => 'orbital-clusters-block-editor',
		'editor_style'  => 'orbital-clusters-block-editor',
	));
}

function orbital_extra_orbital_clusters_scripts()
{
	wp_enqueue_script(
		'react-transition-group',
		get_template_directory_uri() . '/inc/gutenberg/assets/js/vendor/react-transition-group.js',
		array( 'wp-blocks', 'wp-element' ),
		'2.2.1'
	);
	global $pagenow;

	$widget_editor = ( $pagenow === 'widgets.php' )?'wp-edit-widgets' :'wp-editor';
	wp_register_script(
		'orbital-clusters-block-editor',
		get_template_directory_uri() . '/inc/gutenberg/assets/js/clusters-block.js',
		array( 'wp-blocks', 'wp-element', 'react-transition-group', $widget_editor ),
		filemtime( get_template_directory() . '/inc/gutenberg/assets/js/clusters-block.js' )
	);

	wp_enqueue_script('orbital-clusters-block-editor');

	wp_enqueue_script(
		'cinelibre-clusters-cpt-extend',
		get_template_directory_uri() . '/inc/gutenberg/assets/js/clusters-cpt-extend.js',
		array( 'orbital-clusters-block-editor', 'wp-hooks', 'wp-compose', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-api-fetch', 'wp-i18n' ),
		filemtime( get_template_directory() . '/inc/gutenberg/assets/js/clusters-cpt-extend.js' ),
		true
	);

	$cl_cats = array( array( 'label' => __( 'Todas las categorías', 'hostinger-affiliate-theme' ), 'value' => 0 ) );
	foreach ( get_categories( array( 'hide_empty' => false ) ) as $c ) {
		$cl_cats[] = array( 'label' => $c->name, 'value' => (int) $c->term_id );
	}
	$cl_tags = array( array( 'label' => __( 'Todas las etiquetas', 'hostinger-affiliate-theme' ), 'value' => 0 ) );
	foreach ( get_tags( array( 'hide_empty' => false, 'number' => 120, 'orderby' => 'count', 'order' => 'DESC' ) ) as $t ) {
		$cl_tags[] = array( 'label' => '#' . $t->name, 'value' => (int) $t->term_id );
	}
	wp_localize_script( 'cinelibre-clusters-cpt-extend', 'cinelibreClusterTaxConfig', array(
		'categories' => $cl_cats,
		'tags'       => $cl_tags,
	) );

	wp_enqueue_style(
		'orbital-clusters-block-editor',
		get_template_directory_uri() . '/inc/gutenberg/assets/css/gutenberg-clusters-block.css',
		array( 'wp-edit-blocks' ),
		'1.1.0'
	);
}
add_action('enqueue_block_editor_assets', 'orbital_extra_orbital_clusters_scripts');


if (! function_exists('orbital_gutenberg_categories')) :

	function orbital_gutenberg_categories($categories, $post)
	{

		$orbital_category = array(
			'slug' => 'orbital',
			'title' => __('CubaSoft', 'hostinger-affiliate-theme'),
		);
		array_unshift($categories, $orbital_category);
		return $categories;
	}

	add_filter('block_categories_all', 'orbital_gutenberg_categories', 10, 2);
endif;

function orbital_register_block_patterns() {
    if ( function_exists( 'register_block_pattern' ) ) {
		$icon = orbital_customize_option('orbital_hero_icon', '✈');
        register_block_pattern(
            'orbital/hero-pilar',
            array(
                'title'       => __( 'Hero Pilar', 'hostinger-affiliate-theme' ),
                'description' => __( 'Una sección Hero completa con imagen de fondo, título, subtítulo y botones.', 'hostinger-affiliate-theme' ),
                'categories'  => array( 'orbital' ),
                'content'     => '<!-- wp:cover {"url":"http://localhost/samyy/wp-content/uploads/2026/05/default-travel/home_hero_bg.jpg","dimRatio":0,"isUserOverlayColor":false,"align":"full","className":"home-hero-premium","layout":{"type":"constrained"}} -->
<div class="wp-block-cover alignfull home-hero-premium"><img class="wp-block-cover__image-background size-full" alt="Fondo hero" src="http://localhost/samyy/wp-content/uploads/2026/05/default-travel/home_hero_bg.jpg" data-object-fit="cover"/><span aria-hidden="true" class="wp-block-cover__background has-background-dim-0 has-background-dim"></span><div class="wp-block-cover__inner-container"><!-- wp:group {"className":"home-hero-inner","layout":{"type":"constrained","contentSize":"900px"}} -->
<div class="wp-block-group home-hero-inner"><!-- wp:paragraph {"className":"home-hero-badge","textColor":"white"} -->
<p class="home-hero-badge has-white-color has-text-color">' . esc_html($icon) . ' PORTAL DE SIMULACIÓN AVANZADA</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1,"className":"home-hero-title","textColor":"white","style":{"typography":{"fontStyle":"normal","fontWeight":"800","fontSize":"clamp(2.6rem, 6vw, 5rem)","lineHeight":"1.1","letterSpacing":"-0.03em"}}} -->
<h1 class="wp-block-heading home-hero-title has-white-color has-text-color" style="font-style:normal;font-weight:800;font-size:clamp(2.6rem, 6vw, 5rem);line-height:1.1;letter-spacing:-0.03em">Domina el universo de la <em>simulación.</em></h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"className":"home-hero-subtitle","textColor":"white","style":{"typography":{"fontSize":"1.3rem","lineHeight":"1.6"}}} -->
<p class="home-hero-subtitle has-white-color has-text-color" style="font-size:1.3rem;line-height:1.6">Simuladores de vuelo, hardware y aviación virtual.</p>
<!-- /wp:paragraph -->

<!-- wp:buttons {"className":"home-hero-buttons","layout":{"type":"flex","justifyContent":"center","flexWrap":"wrap"}} -->
<div class="wp-block-buttons home-hero-buttons"><!-- wp:button {"className":"home-hero-btn-primary","backgroundColor":"luminous-vivid-amber","textColor":"black","style":{"border":{"radius":"50px"},"spacing":{"padding":{"top":"16px","bottom":"16px","left":"36px","right":"36px"}},"typography":{"fontWeight":"700","fontSize":"1rem"}}} -->
<div class="wp-block-button home-hero-btn-primary"><a class="wp-block-button__link has-black-color has-luminous-vivid-amber-background-color has-text-color has-background wp-element-button" style="border-radius:50px;padding-top:16px;padding-right:36px;padding-bottom:16px;padding-left:36px;font-weight:700;font-size:1rem" href="#">🚀 Explorar Simuladores</a></div>
<!-- /wp:button -->

<!-- wp:button {"className":"home-hero-btn-secondary","style":{"border":{"radius":"50px","color":"rgba(255,255,255,0.6)","width":"2px"},"spacing":{"padding":{"top":"14px","bottom":"14px","left":"34px","right":"34px"}},"typography":{"fontWeight":"600","fontSize":"1rem"},"color":{"text":"#ffffff","background":"transparent"}}} -->
<div class="wp-block-button home-hero-btn-secondary is-style-outline"><a class="wp-block-button__link wp-element-button" style="border-radius:50px;border-color:rgba(255,255,255,0.6);border-width:2px;padding-top:14px;padding-right:34px;padding-bottom:14px;padding-left:34px;font-weight:600;font-size:1rem;color:#ffffff;background:transparent" href="#">📖 Aprender desde Cero</a></div>
<!-- /wp:button --></div>
<!-- /wp:buttons -->

<!-- wp:group {"className":"home-hero-stats","layout":{"type":"flex","justifyContent":"center","flexWrap":"wrap","gap":"32px"}} -->
<div class="wp-block-group home-hero-stats"><!-- wp:paragraph {"className":"home-hero-stat","textColor":"white"} -->
<p class="home-hero-stat has-white-color has-text-color"><strong>+200</strong> Artículos</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"home-hero-stat","textColor":"white"} -->
<p class="home-hero-stat has-white-color has-text-color"><strong>+20</strong> Categorías</p>
<!-- /wp:paragraph -->

<!-- wp:paragraph {"className":"home-hero-stat","textColor":"white"} -->
<p class="home-hero-stat has-white-color has-text-color"><strong>100%</strong> Gratuito</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group --></div>
<!-- /wp:group --></div></div>
<!-- /wp:cover -->',
            )
        );
    }
}
add_action( 'init', 'orbital_register_block_patterns' );

require_once get_template_directory() . '/inc/gutenberg/parts/cluster.php';
require_once get_template_directory() . '/inc/gutenberg/parts/slider.php';
require_once get_template_directory() . '/inc/gutenberg/parts/watch-button.php';
require_once get_template_directory() . '/inc/gutenberg/parts/post-hero.php';
require_once get_template_directory() . '/inc/gutenberg/parts/cast.php';
require_once get_template_directory() . '/inc/gutenberg/parts/synopsis.php';
require_once get_template_directory() . '/inc/gutenberg/parts/details.php';
require_once get_template_directory() . '/inc/gutenberg/parts/actor-details.php';
require_once get_template_directory() . '/inc/gutenberg/parts/custom-box.php';
require_once get_template_directory() . '/inc/gutenberg/parts/filmography.php';
require_once get_template_directory() . '/inc/gutenberg/parts/post-slider.php';
require_once get_template_directory() . '/inc/gutenberg/parts/card-slider.php';
