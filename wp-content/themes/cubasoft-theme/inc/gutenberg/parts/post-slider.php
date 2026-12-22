<?php
/**
 * Orbital / CineLibre "Hero Slider de Posts" (Cluster Slider) Block (orbital/post-slider)
 *
 * - Displays selected posts (or latest / category posts) as a sleek Hero Carousel:
 *   wide/flattened banner on PC (~2.4:1) and square (1:1) on Mobile.
 * - Each slide shows cover image + dark diagonal scrim, Category badge, Title,
 *   short excerpt, 2:3 mini poster (PC), and "Más detalles" CTA button.
 *
 * @package WordPress
 * @subpackage Orbital
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Format post payload for Gutenberg editor preview & search.
 */
function cinelibre_format_post_slider_item( $post ) {
	$thumb_full = get_the_post_thumbnail_url( $post->ID, 'large' );
	$thumb_card = get_the_post_thumbnail_url( $post->ID, 'thumbnail-center' );
	$placeholder = get_template_directory_uri() . '/assets/img/placeholder-poster.svg';

	$cats     = get_the_category( $post->ID );
	$cat_name = ( 'actor' === $post->post_type )
		? __( 'Actor / Actriz', 'hostinger-affiliate-theme' )
		: ( ! empty( $cats ) && ! is_wp_error( $cats ) ? $cats[0]->name : '' );

	$desc = has_excerpt( $post->ID )
		? wp_strip_all_tags( get_the_excerpt( $post->ID ) )
		: ( function_exists( 'cinelibre_extract_first_paragraph' )
			? cinelibre_extract_first_paragraph( $post->post_content )
			: wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 22, '...' ) );

	return array(
		'id'        => (int) $post->ID,
		'title'     => function_exists( 'cinelibre_get_card_title' ) ? cinelibre_get_card_title( $post->ID ) : get_the_title( $post->ID ),
		'post_type' => $post->post_type,
		'category'  => $cat_name,
		'desc'      => wp_trim_words( $desc, 22, '...' ),
		'cover'     => $thumb_full ? $thumb_full : $placeholder,
		'poster'    => $thumb_card ? $thumb_card : $placeholder,
		'permalink' => get_permalink( $post->ID ),
	);
}

/**
 * REST endpoint to search published Series, Películas, Actores, and Posts for the Hero Slider.
 */
function cinelibre_register_post_slider_rest_routes() {
	register_rest_route( 'cinelibre/v1', '/post-slider/search', array(
		'methods'             => 'GET',
		'permission_callback' => function () {
			return current_user_can( 'edit_posts' );
		},
		'callback'            => function ( WP_REST_Request $req ) {
			$q = trim( sanitize_text_field( (string) $req->get_param( 'q' ) ) );
			$args = array(
				'post_type'      => array( 'serie', 'pelicula', 'actor', 'post' ),
				'post_status'    => 'publish',
				'posts_per_page' => 10,
				'orderby'        => 'date',
				'order'          => 'DESC',
			);
			if ( '' !== $q ) {
				$args['s'] = $q;
			}
			$posts = get_posts( $args );
			return array(
				'results' => array_map( 'cinelibre_format_post_slider_item', $posts ),
			);
		},
	) );
}
add_action( 'rest_api_init', 'cinelibre_register_post_slider_rest_routes' );

/**
 * Register orbital/post-slider block and its assets.
 */
function orbital_register_post_slider_block() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	wp_register_style(
		'orbital-post-slider',
		get_template_directory_uri() . '/assets/css/post-slider.css',
		array(),
		filemtime( get_template_directory() . '/assets/css/post-slider.css' )
	);

	wp_register_script(
		'orbital-post-slider-js',
		get_template_directory_uri() . '/assets/js/post-slider.js',
		array(),
		filemtime( get_template_directory() . '/assets/js/post-slider.js' ),
		true
	);

	wp_register_script(
		'orbital-post-slider-editor',
		get_template_directory_uri() . '/inc/gutenberg/assets/js/post-slider-block.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-api-fetch', 'wp-i18n' ),
		filemtime( get_template_directory() . '/inc/gutenberg/assets/js/post-slider-block.js' ),
		true
	);

	// Pass categories list for automatic mode in Gutenberg Inspector
	$cats = get_categories( array( 'hide_empty' => false ) );
	$cat_opts = array( array( 'label' => __( 'Todas las categorías', 'hostinger-affiliate-theme' ), 'value' => 0 ) );
	foreach ( $cats as $c ) {
		$cat_opts[] = array( 'label' => $c->name, 'value' => (int) $c->term_id );
	}
	wp_localize_script( 'orbital-post-slider-editor', 'cinelibrePostSliderConfig', array(
		'categories' => $cat_opts,
	) );

	register_block_type( 'orbital/post-slider', array(
		'editor_script'   => 'orbital-post-slider-editor',
		'editor_style'    => 'orbital-post-slider',
		'style'           => 'orbital-post-slider',
		'script'          => 'orbital-post-slider-js',
		'render_callback' => 'orbital_render_post_slider_block',
		'attributes'      => array(
			'mode'       => array( 'type' => 'string', 'default' => 'manual' ),
			'categoryId' => array( 'type' => 'number', 'default' => 0 ),
			'postType'   => array( 'type' => 'string', 'default' => 'all' ),
			'count'      => array( 'type' => 'number', 'default' => 5 ),
			'ctaLabel'   => array( 'type' => 'string', 'default' => 'Más detalles' ),
			'autoplay'   => array( 'type' => 'boolean', 'default' => true ),
			'interval'   => array( 'type' => 'number', 'default' => 5500 ),
			'posts'      => array( 'type' => 'array', 'default' => array() ),
		),
	) );
}
add_action( 'init', 'orbital_register_post_slider_block' );

/**
 * Frontend render for Hero Slider de Posts.
 */
function orbital_render_post_slider_block( $attributes ) {
	$mode     = isset( $attributes['mode'] ) ? sanitize_key( $attributes['mode'] ) : 'manual';
	$cta_text = ! empty( $attributes['ctaLabel'] ) ? sanitize_text_field( (string) $attributes['ctaLabel'] ) : __( 'Más detalles', 'hostinger-affiliate-theme' );
	$autoplay = isset( $attributes['autoplay'] ) ? (bool) $attributes['autoplay'] : true;
	$interval = isset( $attributes['interval'] ) ? max( 2500, absint( $attributes['interval'] ) ) : 5500;
	$slides   = array();

	if ( 'manual' === $mode && ! empty( $attributes['posts'] ) && is_array( $attributes['posts'] ) ) {
		$ids = array();
		foreach ( $attributes['posts'] as $p ) {
			if ( ! empty( $p['id'] ) ) {
				$ids[] = absint( $p['id'] );
			}
		}
		if ( ! empty( $ids ) ) {
			$q = get_posts( array(
				'post_type'      => array( 'serie', 'pelicula', 'actor', 'post' ),
				'post_status'    => 'publish',
				'post__in'       => $ids,
				'orderby'        => 'post__in',
				'posts_per_page' => count( $ids ),
			) );
			$slides = $q;
		}
	} else {
		$pt_opt = isset( $attributes['postType'] ) ? sanitize_key( $attributes['postType'] ) : 'all';
		$types  = in_array( $pt_opt, array( 'serie', 'pelicula', 'actor' ), true )
			? array( $pt_opt )
			: array( 'serie', 'pelicula' );
		$args = array(
			'post_type'      => $types,
			'post_status'    => 'publish',
			'posts_per_page' => max( 2, min( 12, absint( $attributes['count'] ?? 5 ) ) ),
			'orderby'        => 'date',
			'order'          => 'DESC',
		);
		$cat_id = absint( $attributes['categoryId'] ?? 0 );
		if ( $cat_id > 0 ) {
			$args['cat'] = $cat_id;
		}
		$slides = get_posts( $args );
	}

	if ( empty( $slides ) ) {
		return '';
	}

	wp_enqueue_style( 'orbital-post-slider' );
	wp_enqueue_script( 'orbital-post-slider-js' );

	$slider_id   = 'cl-ps-' . wp_rand( 1000, 99999 );
	$total       = count( $slides );
	$placeholder = get_template_directory_uri() . '/assets/img/placeholder-poster.svg';

	ob_start();
	?>
	<section class="cl-post-slider" id="<?php echo esc_attr( $slider_id ); ?>"
	         data-autoplay="<?php echo $autoplay ? '1' : '0'; ?>"
	         data-interval="<?php echo esc_attr( $interval ); ?>"
	         aria-roledescription="carousel"
	         aria-label="<?php esc_attr_e( 'Destacados', 'hostinger-affiliate-theme' ); ?>">

		<div class="cl-ps-viewport">
			<div class="cl-ps-track">
				<?php foreach ( $slides as $idx => $post_obj ) :
					$pid       = $post_obj->ID;
					$is_actor  = ( 'actor' === $post_obj->post_type );
					$title     = function_exists( 'cinelibre_get_card_title' ) ? cinelibre_get_card_title( $pid ) : get_the_title( $pid );
					if ( function_exists( 'cinelibre_clean_seo_entity_title' ) ) {
						$title = cinelibre_clean_seo_entity_title( $title );
					}
					$permalink = get_permalink( $pid );
					$bg_url    = get_the_post_thumbnail_url( $pid, 'large' );
					$poster    = get_the_post_thumbnail_url( $pid, 'thumbnail-center' );
					$cats      = get_the_category( $pid );
					$cat_name  = $is_actor
						? __( 'Actor / Actriz', 'hostinger-affiliate-theme' )
						: ( ! empty( $cats ) && ! is_wp_error( $cats ) ? $cats[0]->name : '' );

					$desc = has_excerpt( $pid )
						? wp_strip_all_tags( get_the_excerpt( $pid ) )
						: ( function_exists( 'cinelibre_extract_first_paragraph' )
							? cinelibre_extract_first_paragraph( $post_obj->post_content )
							: wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post_obj->post_content ) ), 22, '...' ) );
					$desc = wp_trim_words( $desc, 22, '...' );
					?>
					<article class="cl-ps-slide <?php echo 0 === $idx ? 'is-active' : ''; ?>"
					         style="<?php echo $bg_url ? 'background-image:url(\'' . esc_url( $bg_url ) . '\');' : ''; ?>">
						<div class="cl-ps-scrim" aria-hidden="true"></div>

						<div class="cl-ps-inner">
							<div class="cl-ps-content">
								<?php if ( '' !== $cat_name ) : ?>
									<span class="cl-ps-badge <?php echo $is_actor ? 'cl-ps-badge--actor' : ''; ?>">
										<?php echo esc_html( $cat_name ); ?>
									</span>
								<?php endif; ?>

								<h3 class="cl-ps-title">
									<a href="<?php echo esc_url( $permalink ); ?>" class="cl-ps-title-link">
										<?php echo esc_html( $title ); ?>
									</a>
								</h3>

								<?php if ( '' !== $desc ) : ?>
									<p class="cl-ps-desc"><?php echo esc_html( $desc ); ?></p>
								<?php endif; ?>

								<div class="cl-ps-actions">
									<a href="<?php echo esc_url( $permalink ); ?>" class="cl-ps-cta">
										<span><?php echo esc_html( $cta_text ); ?></span>
										<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
									</a>
								</div>
							</div>

							<div class="cl-ps-poster-col" aria-hidden="true">
								<a href="<?php echo esc_url( $permalink ); ?>" tabindex="-1" class="cl-ps-poster-card">
									<img src="<?php echo esc_url( $poster ? $poster : $placeholder ); ?>"
									     alt="<?php echo esc_attr( $title ); ?>"
									     loading="<?php echo 0 === $idx ? 'eager' : 'lazy'; ?>" />
								</a>
							</div>
						</div>
					</article>
				<?php endforeach; ?>
			</div>

			<?php if ( $total > 1 ) : ?>
				<button type="button" class="cl-ps-arrow cl-ps-prev" aria-label="<?php esc_attr_e( 'Anterior', 'hostinger-affiliate-theme' ); ?>">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
				</button>
				<button type="button" class="cl-ps-arrow cl-ps-next" aria-label="<?php esc_attr_e( 'Siguiente', 'hostinger-affiliate-theme' ); ?>">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
				</button>

				<div class="cl-ps-dots" role="tablist">
					<?php for ( $d = 0; $d < $total; $d++ ) : ?>
						<button type="button" class="cl-ps-dot <?php echo 0 === $d ? 'is-active' : ''; ?>"
						        data-index="<?php echo esc_attr( $d ); ?>"
						        aria-label="<?php echo esc_attr( sprintf( 'Slide %d', $d + 1 ) ); ?>"></button>
					<?php endfor; ?>
				</div>
			<?php endif; ?>
		</div>
	</section>
	<?php
	return ob_get_clean();
}
