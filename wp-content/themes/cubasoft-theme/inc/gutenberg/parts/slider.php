<?php
/**
 * Orbital / CineLibre Slider Carousel Block & Shortcode
 * - Responsive default: 2:1 on Desktop (>= 768px), 1:1 on Mobile (< 768px).
 * - Supports per-image focalPoint ({ x, y }) to frame each image precisely.
 *
 * @package WordPress
 * @subpackage Orbital
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register orbital/slider block and shortcode.
 */
function orbital_register_slider_block() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	wp_register_script(
		'orbital-slider-block-editor',
		get_template_directory_uri() . '/inc/gutenberg/assets/js/slider-block.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
		filemtime( get_template_directory() . '/inc/gutenberg/assets/js/slider-block.js' ),
		true
	);

	wp_register_style(
		'orbital-hitv-slider',
		get_template_directory_uri() . '/assets/css/hitv-slider.css',
		array(),
		filemtime( get_template_directory() . '/assets/css/hitv-slider.css' )
	);

	wp_register_script(
		'orbital-hitv-slider-js',
		get_template_directory_uri() . '/assets/js/hitv-slider.js',
		array(),
		filemtime( get_template_directory() . '/assets/js/hitv-slider.js' ),
		true
	);

	register_block_type( 'orbital/slider', array(
		'editor_script'   => 'orbital-slider-block-editor',
		'editor_style'    => 'orbital-hitv-slider',
		'style'           => 'orbital-hitv-slider',
		'script'          => 'orbital-hitv-slider-js',
		'render_callback' => 'orbital_render_slider_block',
		'attributes'      => array(
			'images'   => array(
				'type'    => 'array',
				'default' => array(),
			),
			'autoplay' => array(
				'type'    => 'boolean',
				'default' => true,
			),
			'interval' => array(
				'type'    => 'number',
				'default' => 4500,
			),
			'ratio'    => array(
				'type'    => 'string',
				'default' => 'responsive',
			),
			'showDots' => array(
				'type'    => 'boolean',
				'default' => true,
			),
		),
	) );
}
add_action( 'init', 'orbital_register_slider_block' );

/**
 * Render the Slider Carousel HTML.
 */
function orbital_render_slider_block( $attributes ) {
	$images   = isset( $attributes['images'] ) && is_array( $attributes['images'] ) ? $attributes['images'] : array();
	$autoplay = isset( $attributes['autoplay'] ) ? (bool) $attributes['autoplay'] : true;
	$interval = isset( $attributes['interval'] ) ? max( 1500, absint( $attributes['interval'] ) ) : 4500;
	$ratio    = isset( $attributes['ratio'] ) ? sanitize_text_field( $attributes['ratio'] ) : 'responsive';
	$showDots = isset( $attributes['showDots'] ) ? (bool) $attributes['showDots'] : true;

	$allowed_ratios = array( 'responsive', '2/1', '16/9', '21/9', '4/3', '2/3', '1/1' );
	if ( ! in_array( $ratio, $allowed_ratios, true ) ) {
		$ratio = 'responsive';
	}

	if ( empty( $images ) ) {
		return '';
	}

	wp_enqueue_style( 'orbital-hitv-slider' );
	wp_enqueue_script( 'orbital-hitv-slider-js' );

	$uid              = 'hitv-slider-' . wp_unique_id();
	$is_responsive    = ( 'responsive' === $ratio );
	$slider_classes   = 'hitv-slider' . ( $is_responsive ? ' is-responsive-ratio' : '' );
	$slider_style     = $is_responsive ? '' : '--slider-ratio: ' . esc_attr( $ratio ) . ';';

	ob_start();
	?>
	<div id="<?php echo esc_attr( $uid ); ?>"
	     class="<?php echo esc_attr( $slider_classes ); ?>"
	     data-autoplay="<?php echo $autoplay ? '1' : '0'; ?>"
	     data-interval="<?php echo esc_attr( $interval ); ?>"
	     <?php if ( ! empty( $slider_style ) ) : ?>style="<?php echo esc_attr( $slider_style ); ?>"<?php endif; ?>
	     role="region"
	     aria-roledescription="carousel">
		<div class="hitv-slider-track">
			<?php foreach ( $images as $index => $img ) :
				$img_id  = isset( $img['id'] ) ? absint( $img['id'] ) : 0;
				$caption = isset( $img['caption'] ) ? sanitize_text_field( $img['caption'] ) : '';
				$alt     = isset( $img['alt'] ) ? sanitize_text_field( $img['alt'] ) : $caption;
				$img_url = $img_id ? wp_get_attachment_image_url( $img_id, 'full' ) : ( isset( $img['url'] ) ? esc_url_raw( $img['url'] ) : '' );
				if ( empty( $img_url ) ) {
					continue;
				}

				$fx = isset( $img['focalPoint']['x'] ) ? floatval( $img['focalPoint']['x'] ) : 0.5;
				$fy = isset( $img['focalPoint']['y'] ) ? floatval( $img['focalPoint']['y'] ) : 0.5;
				$fx = max( 0, min( 1, $fx ) );
				$fy = max( 0, min( 1, $fy ) );
				$obj_pos = sprintf( 'object-position: %.1f%% %.1f%%;', $fx * 100, $fy * 100 );
				?>
				<figure class="hitv-slide <?php echo 0 === $index ? 'is-active' : ''; ?>">
					<?php if ( $img_id ) : ?>
						<?php echo wp_get_attachment_image( $img_id, 'full', false, array(
							'class'   => 'hitv-slide-img',
							'alt'     => $alt,
							'style'   => $obj_pos,
							'loading' => 0 === $index ? 'eager' : 'lazy',
						) ); ?>
					<?php else : ?>
						<img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $alt ); ?>" style="<?php echo esc_attr( $obj_pos ); ?>" class="hitv-slide-img" loading="<?php echo 0 === $index ? 'eager' : 'lazy'; ?>">
					<?php endif; ?>
					<?php if ( ! empty( $caption ) ) : ?>
						<figcaption class="hitv-slide-caption"><?php echo esc_html( $caption ); ?></figcaption>
					<?php endif; ?>
				</figure>
			<?php endforeach; ?>
		</div>

		<?php if ( count( $images ) > 1 ) : ?>
			<button type="button" class="hitv-slider-btn hitv-slider-prev" aria-label="<?php esc_attr_e( 'Anterior', 'hostinger-affiliate-theme' ); ?>">&#10094;</button>
			<button type="button" class="hitv-slider-btn hitv-slider-next" aria-label="<?php esc_attr_e( 'Siguiente', 'hostinger-affiliate-theme' ); ?>">&#10095;</button>

			<?php if ( $showDots ) : ?>
				<div class="hitv-slider-dots" role="tablist">
					<?php foreach ( $images as $index => $img ) : ?>
						<button type="button"
						        class="hitv-slider-dot <?php echo 0 === $index ? 'is-active' : ''; ?>"
						        data-slide="<?php echo esc_attr( $index ); ?>"
						        aria-label="<?php echo esc_attr( sprintf( 'Slide %d', $index + 1 ) ); ?>"></button>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		<?php endif; ?>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Shortcode [orbital_slider ids="1,2,3" ratio="responsive" autoplay="true"]
 */
function orbital_slider_shortcode( $atts ) {
	$atts = shortcode_atts( array(
		'ids'      => '',
		'autoplay' => 'true',
		'interval' => '4500',
		'ratio'    => 'responsive',
		'dots'     => 'true',
	), $atts, 'orbital_slider' );

	$ids    = array_filter( array_map( 'absint', explode( ',', $atts['ids'] ) ) );
	$images = array();
	foreach ( $ids as $id ) {
		$images[] = array(
			'id'         => $id,
			'caption'    => wp_get_attachment_caption( $id ),
			'focalPoint' => array( 'x' => 0.5, 'y' => 0.5 ),
		);
	}

	return orbital_render_slider_block( array(
		'images'   => $images,
		'autoplay' => 'true' === $atts['autoplay'] || '1' === $atts['autoplay'],
		'interval' => absint( $atts['interval'] ),
		'ratio'    => $atts['ratio'],
		'showDots' => 'true' === $atts['dots'] || '1' === $atts['dots'],
	) );
}
add_shortcode( 'orbital_slider', 'orbital_slider_shortcode' );
