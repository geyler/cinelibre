<?php
/**
 * Orbital / CineLibre "Ficha Técnica / Detalles" Block (orbital/details)
 *
 * Displays up to 15 structured metadata fields for Series/Movies.
 * Every field is 100% optional: empty fields are automatically omitted from output.
 *
 * @package WordPress
 * @subpackage Orbital
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Canonical list of Ficha Técnica fields in display order.
 */
function orbital_details_field_definitions() {
	return array(
		'titulo'               => __( 'Título', 'hostinger-affiliate-theme' ),
		'titulo_original'      => __( 'Título original', 'hostinger-affiliate-theme' ),
		'titulo_internacional' => __( 'Título internacional', 'hostinger-affiliate-theme' ),
		'pais'                 => __( 'País', 'hostinger-affiliate-theme' ),
		'anio'                 => __( 'Año', 'hostinger-affiliate-theme' ),
		'genero'               => __( 'Género', 'hostinger-affiliate-theme' ),
		'duracion'             => __( 'Duración', 'hostinger-affiliate-theme' ),
		'director'             => __( 'Director', 'hostinger-affiliate-theme' ),
		'guionista'            => __( 'Guionista', 'hostinger-affiliate-theme' ),
		'basada_en'            => __( 'Basada en', 'hostinger-affiliate-theme' ),
		'productora'           => __( 'Productora', 'hostinger-affiliate-theme' ),
		'distribuidora'        => __( 'Distribuidora', 'hostinger-affiliate-theme' ),
		'estado'               => __( 'Estado', 'hostinger-affiliate-theme' ),
		'estreno'              => __( 'Estreno', 'hostinger-affiliate-theme' ),
		'idioma_original'      => __( 'Idioma original', 'hostinger-affiliate-theme' ),
	);
}

function orbital_register_details_block() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	wp_register_script(
		'orbital-details-block-editor',
		get_template_directory_uri() . '/inc/gutenberg/assets/js/details-block.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
		filemtime( get_template_directory() . '/inc/gutenberg/assets/js/details-block.js' ),
		true
	);

	$attrs = array(
		'heading' => array(
			'type'    => 'string',
			'default' => 'Ficha técnica',
		),
	);
	foreach ( array_keys( orbital_details_field_definitions() ) as $key ) {
		$attrs[ $key ] = array(
			'type'    => 'string',
			'default' => '',
		);
	}

	register_block_type( 'orbital/details', array(
		'editor_script'   => 'orbital-details-block-editor',
		'editor_style'    => 'orbital-content-blocks',
		'style'           => 'orbital-content-blocks',
		'render_callback' => 'orbital_render_details_block',
		'attributes'      => $attrs,
	) );
}
add_action( 'init', 'orbital_register_details_block' );

function orbital_render_details_block( $attributes ) {
	$fields = orbital_details_field_definitions();
	$filled = array();

	foreach ( $fields as $key => $label ) {
		$val = isset( $attributes[ $key ] ) ? trim( sanitize_text_field( (string) $attributes[ $key ] ) ) : '';
		if ( '' !== $val ) {
			$filled[ $key ] = array(
				'label' => $label,
				'value' => $val,
			);
		}
	}

	if ( empty( $filled ) ) {
		return '';
	}

	$heading = ! empty( $attributes['heading'] )
		? sanitize_text_field( $attributes['heading'] )
		: __( 'Ficha técnica', 'hostinger-affiliate-theme' );

	wp_enqueue_style( 'orbital-content-blocks' );

	ob_start();
	?>
	<section class="cl-details-card" aria-label="<?php echo esc_attr( $heading ); ?>">
		<div class="cl-details-header">
			<span class="cl-details-icon" aria-hidden="true">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="2.18" ry="2.18"/><line x1="7" y1="2" x2="7" y2="22"/><line x1="17" y1="2" x2="17" y2="22"/><line x1="2" y1="12" x2="22" y2="12"/></svg>
			</span>
			<h2 class="cl-details-title"><?php echo esc_html( $heading ); ?></h2>
		</div>

		<dl class="cl-details-grid">
			<?php foreach ( $filled as $key => $item ) : ?>
				<div class="cl-details-item <?php echo 'estado' === $key ? 'cl-details-item--status' : ''; ?>">
					<dt class="cl-details-dt"><?php echo esc_html( $item['label'] ); ?></dt>
					<dd class="cl-details-dd <?php echo 'estado' === $key ? 'cl-details-dd--status' : ''; ?>"><?php echo esc_html( $item['value'] ); ?></dd>
				</div>
			<?php endforeach; ?>
		</dl>
	</section>
	<?php
	return ob_get_clean();
}
