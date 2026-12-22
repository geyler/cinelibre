<?php
/**
 * Orbital / CineLibre "Slider de Tarjetas" (Horizontal Card Carousel) Block (orbital/card-slider)
 *
 * - Single-row horizontal carousel of standard 2:3 Cluster cards (4 PC / 3 Tablet / 2 Mobile).
 * - Strictly published posts only (never drafts).
 * - Advances by configurable step (1, 2, 3, or 4 cards), supports Autoplay (pauses on hover/touch),
 *   Prev/Next arrows, touch swipe, and mouse drag scrolling.
 * - Supports Manual post picker OR Automatic (Category / Post Type / Latest).
 *
 * @package WordPress
 * @subpackage Orbital
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function orbital_register_card_slider_block() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	wp_register_style(
		'orbital-card-slider',
		get_template_directory_uri() . '/assets/css/card-slider.css',
		array(),
		filemtime( get_template_directory() . '/assets/css/card-slider.css' )
	);

	wp_register_script(
		'orbital-card-slider-js',
		get_template_directory_uri() . '/assets/js/card-slider.js',
		array(),
		filemtime( get_template_directory() . '/assets/js/card-slider.js' ),
		true
	);

	wp_register_script(
		'orbital-card-slider-editor',
		get_template_directory_uri() . '/inc/gutenberg/assets/js/card-slider-block.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-api-fetch', 'wp-i18n' ),
		filemtime( get_template_directory() . '/inc/gutenberg/assets/js/card-slider-block.js' ),
		true
	);

	$cats     = get_categories( array( 'hide_empty' => false ) );
	$cat_opts = array( array( 'label' => __( 'Todas las categorías', 'hostinger-affiliate-theme' ), 'value' => 0 ) );
	foreach ( $cats as $c ) {
		$cat_opts[] = array( 'label' => $c->name, 'value' => (int) $c->term_id );
	}
	wp_localize_script( 'orbital-card-slider-editor', 'cinelibreCardSliderConfig', array(
		'categories' => $cat_opts,
	) );

	register_block_type( 'orbital/card-slider', array(
		'editor_script'   => 'orbital-card-slider-editor',
		'editor_style'    => 'orbital-card-slider',
		'style'           => 'orbital-card-slider',
		'script'          => 'orbital-card-slider-js',
		'render_callback' => 'orbital_render_card_slider_block',
		'attributes'      => array(
			'title'      => array( 'type' => 'string', 'default' => 'Recomendados' ),
			'mode'       => array( 'type' => 'string', 'default' => 'auto' ),
			'categoryId' => array( 'type' => 'number', 'default' => 0 ),
			'postType'   => array( 'type' => 'string', 'default' => 'all' ),
			'count'      => array( 'type' => 'number', 'default' => 12 ),
			'step'       => array( 'type' => 'number', 'default' => 2 ),
			'autoplay'   => array( 'type' => 'boolean', 'default' => true ),
			'interval'   => array( 'type' => 'number', 'default' => 4500 ),
			'posts'      => array( 'type' => 'array', 'default' => array() ),
		),
	) );
}
add_action( 'init', 'orbital_register_card_slider_block' );

function orbital_render_card_slider_block( $attributes ) {
	$title    = isset( $attributes['title'] ) ? trim( sanitize_text_field( (string) $attributes['title'] ) ) : '';
	$mode     = isset( $attributes['mode'] ) ? sanitize_key( $attributes['mode'] ) : 'auto';
	$step     = max( 1, min( 4, absint( $attributes['step'] ?? 2 ) ) );
	$autoplay = isset( $attributes['autoplay'] ) ? (bool) $attributes['autoplay'] : true;
	$interval = max( 2000, absint( $attributes['interval'] ?? 4500 ) );
	$items    = array();

	if ( 'manual' === $mode && ! empty( $attributes['posts'] ) && is_array( $attributes['posts'] ) ) {
		$ids = array();
		foreach ( $attributes['posts'] as $p ) {
			if ( ! empty( $p['id'] ) ) {
				$ids[] = absint( $p['id'] );
			}
		}
		if ( ! empty( $ids ) ) {
			$items = get_posts( array(
				'post_type'      => array( 'serie', 'pelicula', 'actor', 'post' ),
				'post_status'    => 'publish',
				'post__in'       => $ids,
				'orderby'        => 'post__in',
				'posts_per_page' => count( $ids ),
			) );
		}
	} else {
		$pt_opt = isset( $attributes['postType'] ) ? sanitize_key( $attributes['postType'] ) : 'all';
		$types  = in_array( $pt_opt, array( 'serie', 'pelicula', 'actor' ), true )
			? array( $pt_opt )
			: array( 'serie', 'pelicula' );
		$args = array(
			'post_type'      => $types,
			'post_status'    => 'publish',
			'posts_per_page' => max( 4, min( 24, absint( $attributes['count'] ?? 12 ) ) ),
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		$cat_id = absint( $attributes['categoryId'] ?? 0 );
		if ( $cat_id > 0 ) {
			$args['cat'] = $cat_id;
		}
		$items = get_posts( $args );
	}

	if ( empty( $items ) ) {
		return '';
	}

	wp_enqueue_style( 'orbital-card-slider' );
	wp_enqueue_script( 'orbital-card-slider-js' );

	$slider_id = 'cl-cs-' . wp_rand( 1000, 99999 );

	ob_start();
	?>
	<section class="cl-card-slider" id="<?php echo esc_attr( $slider_id ); ?>"
	         data-step="<?php echo esc_attr( $step ); ?>"
	         data-autoplay="<?php echo $autoplay ? '1' : '0'; ?>"
	         data-interval="<?php echo esc_attr( $interval ); ?>"
	         aria-roledescription="carousel"
	         aria-label="<?php echo esc_attr( $title ? $title : __( 'Carrusel de títulos', 'hostinger-affiliate-theme' ) ); ?>">

		<div class="cl-cs-header">
			<?php if ( '' !== $title ) : ?>
				<h2 class="cl-cs-heading"><?php echo esc_html( $title ); ?></h2>
			<?php endif; ?>
			<div class="cl-cs-controls">
				<button type="button" class="cl-cs-btn cl-cs-prev" aria-label="<?php esc_attr_e( 'Anterior', 'hostinger-affiliate-theme' ); ?>">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
				</button>
				<button type="button" class="cl-cs-btn cl-cs-next" aria-label="<?php esc_attr_e( 'Siguiente', 'hostinger-affiliate-theme' ); ?>">
					<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
				</button>
			</div>
		</div>

		<div class="cl-cs-track" tabindex="0">
			<?php
			global $post;
			$orig_post = $post;
			foreach ( $items as $post_obj ) :
				$post = $post_obj;
				setup_postdata( $post );
				echo '<div class="cl-cs-card">';
				get_template_part( 'template-parts/loops/loop', 'related' );
				echo '</div>';
			endforeach;
			$post = $orig_post;
			wp_reset_postdata();
			?>
		</div>
	</section>
	<?php
	return ob_get_clean();
}
