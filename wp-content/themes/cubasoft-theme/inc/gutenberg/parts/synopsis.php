<?php
/**
 * Orbital / CineLibre "Sinopsis / Biografía" Block (orbital/synopsis)
 *
 * Uses the exact same header, icon, and card structure as Ficha Técnica.
 *
 * @package WordPress
 * @subpackage Orbital
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function orbital_register_synopsis_block() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	wp_register_script(
		'orbital-synopsis-block-editor',
		get_template_directory_uri() . '/inc/gutenberg/assets/js/synopsis-block.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-data', 'wp-i18n' ),
		filemtime( get_template_directory() . '/inc/gutenberg/assets/js/synopsis-block.js' ),
		true
	);

	wp_register_style(
		'orbital-content-blocks',
		get_template_directory_uri() . '/assets/css/content-blocks.css',
		array(),
		filemtime( get_template_directory() . '/assets/css/content-blocks.css' )
	);

	register_block_type( 'orbital/synopsis', array(
		'editor_script'   => 'orbital-synopsis-block-editor',
		'editor_style'    => 'orbital-content-blocks',
		'style'           => 'orbital-content-blocks',
		'render_callback' => 'orbital_render_synopsis_block',
		'attributes'      => array(
			'title'   => array(
				'type'    => 'string',
				'default' => '',
			),
			'content' => array(
				'type'    => 'string',
				'default' => '',
			),
			'mode'    => array(
				'type'    => 'string',
				'default' => 'auto',
			),
		),
	) );
}
add_action( 'init', 'orbital_register_synopsis_block' );

function orbital_render_synopsis_block( $attributes ) {
	$content = isset( $attributes['content'] ) ? trim( (string) $attributes['content'] ) : '';
	if ( '' === $content ) {
		return '';
	}

	$mode     = isset( $attributes['mode'] ) ? sanitize_text_field( $attributes['mode'] ) : 'auto';
	$is_actor = ( 'biography' === $mode ) || ( 'auto' === $mode && 'actor' === get_post_type() );

	$title = isset( $attributes['title'] ) && '' !== trim( $attributes['title'] )
		? sanitize_text_field( $attributes['title'] )
		: ( $is_actor ? __( 'Biografía', 'hostinger-affiliate-theme' ) : __( 'Sinopsis', 'hostinger-affiliate-theme' ) );

	$icon_svg = $is_actor
		? '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>'
		: '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>';

	wp_enqueue_style( 'orbital-content-blocks' );

	ob_start();
	?>
	<section class="cl-details-card" aria-label="<?php echo esc_attr( $title ); ?>">
		<div class="cl-details-header" style="display:flex;align-items:center;gap:8px;">
			<span class="cl-details-icon <?php echo $is_actor ? 'cl-details-icon--actor' : ''; ?>" aria-hidden="true"><?php echo $icon_svg; ?></span>
			<h2 class="cl-details-title" style="margin:0;padding:0;border:0;position:static;float:none;"><?php echo esc_html( $title ); ?></h2>
		</div>
		<div class="cl-synopsis-body">
			<?php echo wp_kses_post( wpautop( $content ) ); ?>
		</div>
	</section>
	<?php
	return ob_get_clean();
}
