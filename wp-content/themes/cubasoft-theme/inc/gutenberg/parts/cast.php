<?php
/**
 * Orbital / CineLibre "Reparto" (Cast) Gutenberg Block & Shortcode
 *
 * - Search existing Actors (CPT 'actor') or create a new Actor (name + photo) inline.
 * - Round profile photos: 3 cols mobile, 4 cols tablet, 6 cols desktop.
 * - Supports marking one or more actors as "Protagonista" with an active-story gradient ring.
 *
 * @package WordPress
 * @subpackage Orbital
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register orbital/cast block.
 */
function orbital_register_cast_block() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	wp_register_script(
		'orbital-cast-block-editor',
		get_template_directory_uri() . '/inc/gutenberg/assets/js/cast-block.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-api-fetch', 'wp-i18n' ),
		filemtime( get_template_directory() . '/inc/gutenberg/assets/js/cast-block.js' ),
		true
	);

	wp_localize_script( 'orbital-cast-block-editor', 'cinelibreCastConfig', array(
		'placeholderActor' => get_template_directory_uri() . '/assets/img/placeholder-actor.svg',
	) );

	wp_register_style(
		'orbital-cast-block',
		get_template_directory_uri() . '/assets/css/cast-block.css',
		array(),
		filemtime( get_template_directory() . '/assets/css/cast-block.css' )
	);

	register_block_type( 'orbital/cast', array(
		'editor_script'   => 'orbital-cast-block-editor',
		'editor_style'    => 'orbital-cast-block',
		'style'           => 'orbital-cast-block',
		'render_callback' => 'orbital_render_cast_block',
		'attributes'      => array(
			'title'   => array(
				'type'    => 'string',
				'default' => 'Reparto',
			),
			'members' => array(
				'type'    => 'array',
				'default' => array(),
			),
		),
	) );
}
add_action( 'init', 'orbital_register_cast_block' );

/**
 * Render the Reparto (Cast) section on frontend.
 */
function orbital_render_cast_block( $attributes ) {
	$title   = isset( $attributes['title'] ) ? sanitize_text_field( $attributes['title'] ) : '';
	$members = isset( $attributes['members'] ) && is_array( $attributes['members'] ) ? $attributes['members'] : array();

	if ( empty( $members ) ) {
		return '';
	}

	wp_enqueue_style( 'orbital-cast-block' );

	ob_start();
	?>
	<section class="cl-cast-section" aria-label="<?php echo esc_attr( $title ? $title : __( 'Reparto', 'hostinger-affiliate-theme' ) ); ?>">
		<?php if ( ! empty( $title ) ) : ?>
			<h2 class="cl-cast-heading"><?php echo esc_html( $title ); ?></h2>
		<?php endif; ?>

		<div class="cl-cast-grid">
			<?php foreach ( $members as $member ) :
				$actor_id = isset( $member['id'] ) ? absint( $member['id'] ) : 0;
				$is_lead  = ! empty( $member['isLead'] );
				$role     = isset( $member['role'] ) ? trim( sanitize_text_field( (string) $member['role'] ) ) : '';

				$actor_status = $actor_id ? get_post_status( $actor_id ) : '';
				if ( ! $actor_id || ! in_array( $actor_status, array( 'publish', 'draft', 'pending' ), true ) ) {
					continue;
				}

				$is_pub = ( 'publish' === $actor_status );
				$name   = function_exists( 'cinelibre_get_card_title' ) ? cinelibre_get_card_title( $actor_id ) : get_the_title( $actor_id );
				$url    = $is_pub ? get_permalink( $actor_id ) : '';
				$img    = get_the_post_thumbnail( $actor_id, 'thumbnail', array(
					'class'   => 'cl-cast-avatar-img',
					'alt'     => $name,
					'loading' => 'lazy',
				) );

				if ( empty( $img ) ) {
					$placeholder_url = get_template_directory_uri() . '/assets/img/placeholder-actor.svg';
					$img = '<img src="' . esc_url( $placeholder_url ) . '" class="cl-cast-avatar-img" alt="' . esc_attr( $name ) . '" loading="lazy" />';
				}
				?>
				<?php if ( $is_pub ) : ?>
					<a href="<?php echo esc_url( $url ); ?>" class="cl-cast-card <?php echo $is_lead ? 'is-lead' : ''; ?>">
				<?php else : ?>
					<div class="cl-cast-card <?php echo $is_lead ? 'is-lead' : ''; ?>">
				<?php endif; ?>
					<span class="cl-cast-ring <?php echo $is_lead ? 'cl-cast-ring--lead' : ''; ?>">
						<span class="cl-cast-avatar-inner">
							<?php echo $img; ?>
						</span>
					</span>
					<h3 class="cl-cast-name"><?php echo esc_html( $name ); ?></h3>
					<?php if ( '' !== $role ) : ?>
						<span class="cl-cast-role" title="<?php echo esc_attr( $role ); ?>"><?php echo esc_html( $role ); ?></span>
					<?php endif; ?>
					<?php if ( $is_lead ) : ?>
						<span class="cl-cast-lead-badge"><?php esc_html_e( 'Protagonista', 'hostinger-affiliate-theme' ); ?></span>
					<?php endif; ?>
				<?php echo $is_pub ? '</a>' : '</div>'; ?>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
	return ob_get_clean();
}

/**
 * Shortcode [orbital_cast ids="12,34,56" leads="12" title="Reparto"]
 */
function orbital_cast_shortcode( $atts ) {
	$atts = shortcode_atts( array(
		'ids'   => '',
		'leads' => '',
		'title' => 'Reparto',
	), $atts, 'orbital_cast' );

	$ids   = array_filter( array_map( 'absint', explode( ',', $atts['ids'] ) ) );
	$leads = array_filter( array_map( 'absint', explode( ',', $atts['leads'] ) ) );

	$members = array();
	foreach ( $ids as $id ) {
		$members[] = array(
			'id'     => $id,
			'isLead' => in_array( $id, $leads, true ),
		);
	}

	return orbital_render_cast_block( array(
		'title'   => $atts['title'],
		'members' => $members,
	) );
}
add_shortcode( 'orbital_cast', 'orbital_cast_shortcode' );

/**
 * REST endpoint to hydrate Actor cards (publish + draft + pending) in Gutenberg editor
 * so draft actors always display their real artistic name and avatar instead of "Actor #ID".
 */
function cinelibre_register_cast_hydrate_route() {
	register_rest_route( 'cinelibre/v1', '/actors/hydrate', array(
		'methods'             => 'GET',
		'permission_callback' => function () {
			return current_user_can( 'edit_posts' );
		},
		'callback'            => function ( WP_REST_Request $req ) {
			$raw_ids = (string) $req->get_param( 'ids' );
			$ids     = array_values( array_unique( array_filter( array_map( 'absint', explode( ',', $raw_ids ) ) ) ) );
			if ( empty( $ids ) ) {
				return array( 'actors' => array() );
			}

			$posts = get_posts( array(
				'post_type'      => 'actor',
				'post_status'    => array( 'publish', 'draft', 'pending', 'future' ),
				'post__in'       => $ids,
				'posts_per_page' => count( $ids ),
				'no_found_rows'  => true,
			) );

			$map = array();
			foreach ( $posts as $p ) {
				$avatar = get_the_post_thumbnail_url( $p->ID, 'thumbnail' );
				$map[ (int) $p->ID ] = array(
					'id'       => (int) $p->ID,
					'name'     => function_exists( 'cinelibre_get_card_title' ) ? cinelibre_get_card_title( $p->ID ) : get_the_title( $p->ID ),
					'avatar'   => $avatar ? $avatar : '',
					'status'   => $p->post_status,
					'edit_url' => get_edit_post_link( $p->ID, 'raw' ),
				);
			}

			return array( 'actors' => $map );
		},
	) );
}
add_action( 'rest_api_init', 'cinelibre_register_cast_hydrate_route' );
