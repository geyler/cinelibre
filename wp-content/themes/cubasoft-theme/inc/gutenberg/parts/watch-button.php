<?php
/**
 * Orbital / CineLibre "Enlace de Ver" (Ver ahora) Block & Shortcode
 * Renders a pre-styled Play CTA button that opens the video/stream URL in a modal.
 *
 * @package WordPress
 * @subpackage Orbital
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register orbital/watch-button block.
 */
function orbital_register_watch_button_block() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	wp_register_script(
		'orbital-watch-button-editor',
		get_template_directory_uri() . '/inc/gutenberg/assets/js/watch-button-block.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
		filemtime( get_template_directory() . '/inc/gutenberg/assets/js/watch-button-block.js' ),
		true
	);

	wp_register_style(
		'orbital-watch-modal',
		get_template_directory_uri() . '/assets/css/watch-modal.css',
		array(),
		filemtime( get_template_directory() . '/assets/css/watch-modal.css' )
	);

	wp_register_script(
		'orbital-watch-modal-js',
		get_template_directory_uri() . '/assets/js/watch-modal.js',
		array(),
		filemtime( get_template_directory() . '/assets/js/watch-modal.js' ),
		true
	);

	register_block_type( 'orbital/watch-button', array(
		'editor_script'   => 'orbital-watch-button-editor',
		'editor_style'    => 'orbital-watch-modal',
		'style'           => 'orbital-watch-modal',
		'script'          => 'orbital-watch-modal-js',
		'render_callback' => 'orbital_render_watch_button_block',
		'attributes'      => array(
			'url'   => array(
				'type'    => 'string',
				'default' => '',
			),
			'label' => array(
				'type'    => 'string',
				'default' => 'Ver ahora',
			),
			'title' => array(
				'type'    => 'string',
				'default' => '',
			),
			'align' => array(
				'type'    => 'string',
				'default' => 'left',
			),
		),
	) );
}
add_action( 'init', 'orbital_register_watch_button_block' );

/**
 * Render the "Ver ahora" button that opens the emergent modal.
 */
function orbital_render_watch_button_block( $attributes ) {
	$url   = isset( $attributes['url'] ) ? esc_url( trim( $attributes['url'] ) ) : '';
	$label = ! empty( $attributes['label'] ) ? sanitize_text_field( $attributes['label'] ) : __( 'Ver ahora', 'hostinger-affiliate-theme' );
	$title = ! empty( $attributes['title'] ) ? sanitize_text_field( $attributes['title'] ) : get_the_title();
	$align = isset( $attributes['align'] ) ? sanitize_text_field( $attributes['align'] ) : 'left';

	if ( empty( $url ) ) {
		return '';
	}

	wp_enqueue_style( 'orbital-watch-modal' );
	wp_enqueue_script( 'orbital-watch-modal-js' );

	$align_class = 'cl-watch-wrap--left';
	if ( 'center' === $align ) {
		$align_class = 'cl-watch-wrap--center';
	} elseif ( 'right' === $align ) {
		$align_class = 'cl-watch-wrap--right';
	}

	$token = function_exists( 'cinelibre_create_watch_token' ) ? cinelibre_create_watch_token( $url ) : '';
	if ( empty( $token ) ) {
		return '';
	}

	ob_start();
	?>
	<div class="cl-watch-wrap <?php echo esc_attr( $align_class ); ?>">
		<button type="button"
		        class="cl-watch-btn"
		        data-watch-token="<?php echo esc_attr( $token ); ?>"
		        data-watch-title="<?php echo esc_attr( $title ); ?>"
		        aria-label="<?php echo esc_attr( sprintf( '%s — %s', $label, $title ) ); ?>">
			<span class="cl-watch-icon" aria-hidden="true">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"></polygon></svg>
			</span>
			<span><?php echo esc_html( $label ); ?></span>
		</button>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Shortcode [orbital_watch url="https://..." label="Ver ahora"]
 */
function orbital_watch_button_shortcode( $atts ) {
	$atts = shortcode_atts( array(
		'url'   => '',
		'label' => 'Ver ahora',
		'title' => '',
		'align' => 'left',
	), $atts, 'orbital_watch' );

	return orbital_render_watch_button_block( $atts );
}
add_shortcode( 'orbital_watch', 'orbital_watch_button_shortcode' );
