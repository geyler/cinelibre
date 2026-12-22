<?php
/**
 * Orbital / CineLibre "Ficha Biográfica" Block for Actors (orbital/actor-details)
 *
 * Uses the exact same visual card & compact 3-col PC / 2-col tablet / 1-col mobile
 * <dl><dt><dd> layout as Ficha Técnica (orbital/details), with 16 optional Actor fields
 * and quick bulk paste (Campo| Valor or Campo: Valor).
 *
 * @package WordPress
 * @subpackage Orbital
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Canonical list of Ficha Biográfica fields in display order.
 */
function orbital_actor_details_field_definitions() {
	return array(
		'nombre_artistico'     => __( 'Nombre artístico', 'hostinger-affiliate-theme' ),
		'nombre_real'          => __( 'Nombre real', 'hostinger-affiliate-theme' ),
		'nombre_original'      => __( 'Nombre original', 'hostinger-affiliate-theme' ),
		'nombre_internacional' => __( 'Nombre internacional', 'hostinger-affiliate-theme' ),
		'fecha_nacimiento'     => __( 'Fecha de nacimiento', 'hostinger-affiliate-theme' ),
		'edad'                 => __( 'Edad', 'hostinger-affiliate-theme' ),
		'lugar_nacimiento'     => __( 'Lugar de nacimiento', 'hostinger-affiliate-theme' ),
		'nacionalidad'         => __( 'Nacionalidad', 'hostinger-affiliate-theme' ),
		'estatura'             => __( 'Estatura', 'hostinger-affiliate-theme' ),
		'profesion'            => __( 'Profesión', 'hostinger-affiliate-theme' ),
		'signo_zodiacal'       => __( 'Signo zodiacal', 'hostinger-affiliate-theme' ),
		'estado_civil'         => __( 'Estado civil', 'hostinger-affiliate-theme' ),
		'pareja'               => __( 'Pareja', 'hostinger-affiliate-theme' ),
		'hijos'                => __( 'Hijos', 'hostinger-affiliate-theme' ),
		'agencia'              => __( 'Agencia', 'hostinger-affiliate-theme' ),
		'anios_actividad'      => __( 'Años de actividad', 'hostinger-affiliate-theme' ),
	);
}

function orbital_register_actor_details_block() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	wp_register_script(
		'orbital-actor-details-block-editor',
		get_template_directory_uri() . '/inc/gutenberg/assets/js/actor-details-block.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
		filemtime( get_template_directory() . '/inc/gutenberg/assets/js/actor-details-block.js' ),
		true
	);

	$attrs = array(
		'heading' => array(
			'type'    => 'string',
			'default' => 'Ficha biográfica',
		),
	);
	foreach ( array_keys( orbital_actor_details_field_definitions() ) as $key ) {
		$attrs[ $key ] = array(
			'type'    => 'string',
			'default' => '',
		);
	}

	register_block_type( 'orbital/actor-details', array(
		'editor_script'   => 'orbital-actor-details-block-editor',
		'editor_style'    => 'orbital-content-blocks',
		'style'           => 'orbital-content-blocks',
		'render_callback' => 'orbital_render_actor_details_block',
		'attributes'      => $attrs,
	) );
}
add_action( 'init', 'orbital_register_actor_details_block' );

function orbital_render_actor_details_block( $attributes ) {
	$fields = orbital_actor_details_field_definitions();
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
		: __( 'Ficha biográfica', 'hostinger-affiliate-theme' );

	wp_enqueue_style( 'orbital-content-blocks' );

	ob_start();
	?>
	<section class="cl-details-card" aria-label="<?php echo esc_attr( $heading ); ?>">
		<div class="cl-details-header">
			<span class="cl-details-icon cl-details-icon--actor" aria-hidden="true">
				<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
			</span>
			<h2 class="cl-details-title"><?php echo esc_html( $heading ); ?></h2>
		</div>

		<dl class="cl-details-grid">
			<?php foreach ( $filled as $key => $item ) : ?>
				<div class="cl-details-item <?php echo 'anios_actividad' === $key ? 'cl-details-item--status' : ''; ?>">
					<dt class="cl-details-dt"><?php echo esc_html( $item['label'] ); ?></dt>
					<dd class="cl-details-dd <?php echo 'anios_actividad' === $key ? 'cl-details-dd--status' : ''; ?>"><?php echo esc_html( $item['value'] ); ?></dd>
				</div>
			<?php endforeach; ?>
		</dl>
	</section>
	<?php
	return ob_get_clean();
}
