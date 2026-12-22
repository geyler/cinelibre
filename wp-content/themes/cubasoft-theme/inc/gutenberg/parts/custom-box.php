<?php
/**
 * Orbital / CineLibre "Recuadro Personalizado" Block (orbital/custom-box)
 *
 * Allows inserting a styled card with an editable H2 title and any custom inner content
 * (paragraphs, lists, quotes, etc.) matching Ficha Técnica / Sinopsis / Ficha Biográfica.
 *
 * @package WordPress
 * @subpackage Orbital
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function orbital_register_custom_box_block() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	wp_register_script(
		'orbital-custom-box-block-editor',
		get_template_directory_uri() . '/inc/gutenberg/assets/js/custom-box-block.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
		filemtime( get_template_directory() . '/inc/gutenberg/assets/js/custom-box-block.js' ),
		true
	);

	register_block_type( 'orbital/custom-box', array(
		'editor_script'   => 'orbital-custom-box-block-editor',
		'editor_style'    => 'orbital-content-blocks',
		'style'           => 'orbital-content-blocks',
		'render_callback' => 'orbital_render_custom_box_block',
		'attributes'      => array(
			'title' => array(
				'type'    => 'string',
				'default' => 'Información destacada',
			),
			'icon'  => array(
				'type'    => 'string',
				'default' => 'info',
			),
		),
	) );
}
add_action( 'init', 'orbital_register_custom_box_block' );

function orbital_custom_box_icon_svg( $icon ) {
	$icons = array(
		'info'     => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>',
		'award'    => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/></svg>',
		'sparkles' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>',
		'film'     => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="2.18" ry="2.18"/><line x1="7" y1="2" x2="7" y2="22"/><line x1="17" y1="2" x2="17" y2="22"/><line x1="2" y1="12" x2="22" y2="12"/></svg>',
		'book'     => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>',
		'user'     => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
	);

	return isset( $icons[ $icon ] ) ? $icons[ $icon ] : $icons['info'];
}

function orbital_render_custom_box_block( $attributes, $content ) {
	$inner = trim( (string) $content );
	$title = isset( $attributes['title'] ) ? trim( sanitize_text_field( (string) $attributes['title'] ) ) : '';
	if ( '' === $inner && '' === $title ) {
		return '';
	}

	$icon     = isset( $attributes['icon'] ) ? sanitize_key( $attributes['icon'] ) : 'info';
	$icon_svg = orbital_custom_box_icon_svg( $icon );

	wp_enqueue_style( 'orbital-content-blocks' );

	ob_start();
	?>
	<section class="cl-details-card cl-custom-box-card" aria-label="<?php echo esc_attr( $title ? $title : 'Información' ); ?>">
		<?php if ( '' !== $title ) : ?>
			<div class="cl-details-header">
				<span class="cl-details-icon <?php echo 'user' === $icon ? 'cl-details-icon--actor' : ''; ?>" aria-hidden="true"><?php echo $icon_svg; ?></span>
				<h2 class="cl-details-title"><?php echo esc_html( $title ); ?></h2>
			</div>
		<?php endif; ?>
		<div class="cl-synopsis-body cl-custom-box-body">
			<?php echo $inner; ?>
		</div>
	</section>
	<?php
	return ob_get_clean();
}
