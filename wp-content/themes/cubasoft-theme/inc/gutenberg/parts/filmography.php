<?php
/**
 * Orbital / CineLibre "Filmografía" Cluster Block (orbital/filmography)
 *
 * - Works like Reparto (orbital/cast), but for linking Series & Películas on Actor pages.
 * - Live search + bulk paste ("En 2015, To Give a Dream." or "Título | Año | Personaje").
 * - Fuzzy anti-duplicate engine (normalized title + slug + short title + Ficha Técnica
 *   alternate titles + >=86% similarity check across publish & draft posts) prevents
 *   duplicate entries caused by typos or accents.
 * - Auto-created missing items are saved as 'draft' (borrador) by default.
 * - Frontend renders the exact same 2:3 Cluster card grid (4 PC / 3 tablet / 2 mobile).
 *
 * @package WordPress
 * @subpackage Orbital
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Normalize a media title for strict & fuzzy comparison (strips accents, punctuation, whitespace).
 */
function cinelibre_normalize_media_title( $str ) {
	$str = html_entity_decode( (string) $str, ENT_QUOTES, 'UTF-8' );
	$str = wp_strip_all_tags( $str );
	$str = strtolower( remove_accents( $str ) );
	$str = preg_replace( '/[^a-z0-9\s]/', ' ', $str );
	$str = preg_replace( '/\s+/', ' ', trim( $str ) );
	return $str;
}

/**
 * Find an existing 'serie' or 'pelicula' matching $raw_title (exact or fuzzy >= 86%)
 * across publish, draft, pending, and future statuses to avoid duplicates from typos.
 *
 * @return array{post: WP_Post|null, match_type: string, score: float, suggestions: array}
 */
function cinelibre_find_similar_media_post( $raw_title, $post_type = 'pelicula' ) {
	$norm_query = cinelibre_normalize_media_title( $raw_title );
	$compact_q  = str_replace( ' ', '', $norm_query );
	if ( '' === $norm_query ) {
		return array( 'post' => null, 'match_type' => 'none', 'score' => 0.0, 'suggestions' => array() );
	}

	$types = in_array( $post_type, array( 'serie', 'pelicula' ), true )
		? array( $post_type )
		: array( 'serie', 'pelicula' );

	$candidates = get_posts( array(
		'post_type'      => $types,
		'post_status'    => array( 'publish', 'draft', 'pending', 'future' ),
		'posts_per_page' => -1,
		'no_found_rows'  => true,
	) );

	$best_post   = null;
	$best_score  = 0.0;
	$suggestions = array();

	foreach ( $candidates as $cand ) {
		$titles_to_check = array( $cand->post_title );

		$short = trim( (string) get_post_meta( $cand->ID, '_cinelibre_short_title', true ) );
		if ( '' !== $short ) {
			$titles_to_check[] = $short;
		}

		if ( function_exists( 'cinelibre_find_block_attrs' ) && false !== strpos( $cand->post_content, 'orbital/details' ) ) {
			$det = cinelibre_find_block_attrs( $cand->post_content, 'orbital/details' );
			foreach ( array( 'titulo', 'titulo_original', 'titulo_internacional' ) as $k ) {
				if ( ! empty( $det[ $k ] ) ) {
					$titles_to_check[] = $det[ $k ];
				}
			}
		}

		$cand_best = 0.0;
		foreach ( $titles_to_check as $t ) {
			$nt = cinelibre_normalize_media_title( $t );
			if ( '' === $nt ) {
				continue;
			}
			$ct = str_replace( ' ', '', $nt );

			// 1. Exact normalized match
			if ( $nt === $norm_query || $ct === $compact_q ) {
				return array(
					'post'        => $cand,
					'match_type'  => 'exact',
					'score'       => 100.0,
					'suggestions' => array(),
				);
			}

			// 2. Fuzzy similarity (similar_text + levenshtein guard)
			$pct = 0.0;
			similar_text( $norm_query, $nt, $pct );

			// Boost small 1-2 char typos on titles >= 6 chars
			$max_len = max( strlen( $compact_q ), strlen( $ct ) );
			if ( $max_len >= 6 && $max_len <= 250 ) {
				$lev     = levenshtein( $compact_q, $ct );
				$lev_pct = ( 1.0 - ( $lev / $max_len ) ) * 100.0;
				if ( $lev_pct > $pct ) {
					$pct = $lev_pct;
				}
			}

			if ( $pct > $cand_best ) {
				$cand_best = $pct;
			}
		}

		if ( $cand_best > $best_score ) {
			$best_score = $cand_best;
			$best_post  = $cand;
		}

		if ( $cand_best >= 60.0 ) {
			$suggestions[] = array(
				'post'  => $cand,
				'score' => round( $cand_best, 1 ),
			);
		}
	}

	usort( $suggestions, function ( $a, $b ) {
		return $b['score'] <=> $a['score'];
	} );

	if ( $best_post && $best_score >= 86.0 ) {
		return array(
			'post'        => $best_post,
			'match_type'  => 'fuzzy',
			'score'       => round( $best_score, 1 ),
			'suggestions' => array_slice( $suggestions, 0, 5 ),
		);
	}

	return array(
		'post'        => null,
		'match_type'  => 'none',
		'score'       => round( $best_score, 1 ),
		'suggestions' => array_slice( $suggestions, 0, 5 ),
	);
}

/**
 * Format a media post payload for the Filmography Gutenberg editor.
 */
function cinelibre_format_filmography_item( $post ) {
	$thumb = get_the_post_thumbnail_url( $post->ID, 'thumbnail-center' );
	if ( ! $thumb ) {
		$thumb = get_template_directory_uri() . '/assets/img/placeholder-poster.svg';
	}
	return array(
		'id'        => (int) $post->ID,
		'title'     => function_exists( 'cinelibre_get_card_title' ) ? cinelibre_get_card_title( $post->ID ) : get_the_title( $post->ID ),
		'post_type' => $post->post_type,
		'status'    => $post->post_status,
		'thumb'     => $thumb,
		'edit_url'  => get_edit_post_link( $post->ID, 'raw' ),
		'permalink' => get_permalink( $post->ID ),
	);
}

/**
 * Register REST API endpoints for Filmography live search & fuzzy resolve/draft-create.
 */
function cinelibre_register_filmography_rest_routes() {
	register_rest_route( 'cinelibre/v1', '/filmography/search', array(
		'methods'             => 'GET',
		'permission_callback' => function () {
			return current_user_can( 'edit_posts' );
		},
		'callback'            => function ( WP_REST_Request $req ) {
			$q         = trim( sanitize_text_field( (string) $req->get_param( 'q' ) ) );
			$post_type = sanitize_key( (string) $req->get_param( 'type' ) );
			$types     = in_array( $post_type, array( 'serie', 'pelicula' ), true ) ? array( $post_type ) : array( 'serie', 'pelicula' );

			if ( '' === $q ) {
				$recent = get_posts( array(
					'post_type'      => $types,
					'post_status'    => array( 'publish', 'draft', 'pending' ),
					'posts_per_page' => 8,
					'orderby'        => 'modified',
					'order'          => 'DESC',
				) );
				return array( 'results' => array_map( 'cinelibre_format_filmography_item', $recent ) );
			}

			// 1. Standard WP search (publish + draft)
			$direct = get_posts( array(
				'post_type'      => $types,
				'post_status'    => array( 'publish', 'draft', 'pending' ),
				's'              => $q,
				'posts_per_page' => 8,
			) );

			$seen    = array();
			$results = array();
			foreach ( $direct as $p ) {
				$seen[ $p->ID ] = true;
				$item           = cinelibre_format_filmography_item( $p );
				$item['match']  = 'direct';
				$results[]      = $item;
			}

			// 2. Fuzzy suggestions to catch typos before user clicks "Create draft"
			$fuzzy = cinelibre_find_similar_media_post( $q, $post_type );
			if ( $fuzzy['post'] && ! isset( $seen[ $fuzzy['post']->ID ] ) ) {
				$seen[ $fuzzy['post']->ID ] = true;
				$item                       = cinelibre_format_filmography_item( $fuzzy['post'] );
				$item['match']              = $fuzzy['match_type'];
				$item['score']              = $fuzzy['score'];
				array_unshift( $results, $item );
			}
			foreach ( $fuzzy['suggestions'] as $sug ) {
				if ( ! isset( $seen[ $sug['post']->ID ] ) ) {
					$seen[ $sug['post']->ID ] = true;
					$item                     = cinelibre_format_filmography_item( $sug['post'] );
					$item['match']            = 'similar';
					$item['score']            = $sug['score'];
					$results[]                = $item;
				}
			}

			return array( 'results' => array_slice( $results, 0, 10 ) );
		},
	) );

	register_rest_route( 'cinelibre/v1', '/filmography/resolve', array(
		'methods'             => 'POST',
		'permission_callback' => function () {
			return current_user_can( 'edit_posts' );
		},
		'callback'            => function ( WP_REST_Request $req ) {
			$title     = trim( sanitize_text_field( (string) $req->get_param( 'title' ) ) );
			$post_type = sanitize_key( (string) $req->get_param( 'type' ) );
			if ( ! in_array( $post_type, array( 'serie', 'pelicula' ), true ) ) {
				$post_type = 'pelicula';
			}
			if ( '' === $title ) {
				return new WP_Error( 'empty_title', 'Título vacío', array( 'status' => 400 ) );
			}

			$found = cinelibre_find_similar_media_post( $title, $post_type );
			if ( $found['post'] ) {
				$item               = cinelibre_format_filmography_item( $found['post'] );
				$item['resolution'] = ( 'fuzzy' === $found['match_type'] ) ? 'fuzzy_matched' : 'exact_matched';
				$item['score']      = $found['score'];
				return $item;
			}

			// Create as DRAFT (borrador) by default so it never publishes empty pages
			$new_id = wp_insert_post( array(
				'post_type'    => $post_type,
				'post_status'  => 'draft',
				'post_title'   => $title,
				'post_content' => "<!-- wp:orbital/post-hero /-->\n",
			), true );

			if ( is_wp_error( $new_id ) ) {
				return $new_id;
			}

			update_post_meta( $new_id, '_cinelibre_short_title', $title );

			$post               = get_post( $new_id );
			$item               = cinelibre_format_filmography_item( $post );
			$item['resolution'] = 'created_draft';
			return $item;
		},
	) );
}
add_action( 'rest_api_init', 'cinelibre_register_filmography_rest_routes' );

/**
 * Register orbital/filmography block.
 */
function orbital_register_filmography_block() {
	if ( ! function_exists( 'register_block_type' ) ) {
		return;
	}

	wp_register_script(
		'orbital-filmography-block-editor',
		get_template_directory_uri() . '/inc/gutenberg/assets/js/filmography-block.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-api-fetch', 'wp-i18n' ),
		filemtime( get_template_directory() . '/inc/gutenberg/assets/js/filmography-block.js' ),
		true
	);

	wp_localize_script( 'orbital-filmography-block-editor', 'cinelibreFilmographyConfig', array(
		'placeholderPoster' => get_template_directory_uri() . '/assets/img/placeholder-poster.svg',
	) );

	register_block_type( 'orbital/filmography', array(
		'editor_script'   => 'orbital-filmography-block-editor',
		'editor_style'    => 'orbital-content-blocks',
		'style'           => 'orbital-content-blocks',
		'render_callback' => 'orbital_render_filmography_block',
		'attributes'      => array(
			'title'     => array(
				'type'    => 'string',
				'default' => 'Filmografía',
			),
			'mediaType' => array(
				'type'    => 'string',
				'default' => 'pelicula',
			),
			'items'     => array(
				'type'    => 'array',
				'default' => array(),
			),
		),
	) );
}
add_action( 'init', 'orbital_register_filmography_block' );

/**
 * Frontend render: exact same 2:3 Cluster grid (4 PC / 3 Tablet / 2 Mobile).
 * Published items link directly to their post; drafts show cleanly as "Próximamente" without broken 404 links.
 */
function orbital_render_filmography_block( $attributes ) {
	$title = isset( $attributes['title'] ) ? trim( sanitize_text_field( (string) $attributes['title'] ) ) : '';
	$items = isset( $attributes['items'] ) && is_array( $attributes['items'] ) ? $attributes['items'] : array();

	if ( empty( $items ) ) {
		return '';
	}

	$placeholder_url = get_template_directory_uri() . '/assets/img/placeholder-poster.svg';

	ob_start();
	?>
	<section class="cl-filmography-section" aria-label="<?php echo esc_attr( $title ? $title : __( 'Filmografía', 'hostinger-affiliate-theme' ) ); ?>">
		<?php if ( '' !== $title ) : ?>
			<h2 class="font-display text-xl sm:text-2xl font-bold text-slate-900 mb-5 pl-3 border-l-4 border-[#1877F2]">
				<?php echo esc_html( $title ); ?>
			</h2>
		<?php endif; ?>

		<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-5">
			<?php foreach ( $items as $item ) :
				$pid    = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
				$year   = isset( $item['year'] ) ? trim( sanitize_text_field( (string) $item['year'] ) ) : '';
				$role   = isset( $item['role'] ) ? trim( sanitize_text_field( (string) $item['role'] ) ) : '';
				$post   = $pid ? get_post( $pid ) : null;
				if ( ! $post || 'trash' === $post->post_status ) {
					continue;
				}

				$is_pub     = ( 'publish' === $post->post_status );
				$card_title = function_exists( 'cinelibre_get_card_title' ) ? cinelibre_get_card_title( $pid ) : get_the_title( $pid );
				$permalink  = $is_pub ? get_permalink( $pid ) : '';
				$thumb_html = has_post_thumbnail( $pid )
					? get_the_post_thumbnail( $pid, 'thumbnail-center', array(
						'class'   => 'w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-300',
						'alt'     => $card_title,
						'loading' => 'lazy',
					) )
					: '<img src="' . esc_url( $placeholder_url ) . '" class="w-full h-full object-cover object-center" alt="' . esc_attr( $card_title ) . '" loading="lazy" />';
				?>
				<article class="entry-item group bg-white border border-slate-200 rounded-xl overflow-hidden flex flex-col hover:border-slate-300 hover:shadow-md transition-all">
					<?php if ( $is_pub ) : ?>
						<a href="<?php echo esc_url( $permalink ); ?>" rel="bookmark" class="relative block aspect-[2/3] w-full overflow-hidden bg-slate-100 no-underline">
							<?php echo $thumb_html; ?>
							<?php if ( '' !== $year ) : ?>
								<span class="absolute top-2 left-2 px-2 py-0.5 rounded-md bg-slate-900/80 text-white text-[11px] font-bold backdrop-blur-xs"><?php echo esc_html( $year ); ?></span>
							<?php endif; ?>
						</a>
					<?php else : ?>
						<div class="relative block aspect-[2/3] w-full overflow-hidden bg-slate-100">
							<?php echo $thumb_html; ?>
							<?php if ( '' !== $year ) : ?>
								<span class="absolute top-2 left-2 px-2 py-0.5 rounded-md bg-slate-900/80 text-white text-[11px] font-bold"><?php echo esc_html( $year ); ?></span>
							<?php endif; ?>
						</div>
					<?php endif; ?>

					<div class="p-3 flex-1 flex flex-col">
						<?php if ( $is_pub ) : ?>
							<a href="<?php echo esc_url( $permalink ); ?>" rel="bookmark" class="block no-underline">
								<h3 class="cl-card-title font-display text-[13.5px] font-bold text-slate-950 leading-snug truncate m-0" title="<?php echo esc_attr( $card_title ); ?>">
									<?php echo esc_html( $card_title ); ?>
								</h3>
							</a>
						<?php else : ?>
							<h3 class="cl-card-title font-display text-[13.5px] font-bold text-slate-950 leading-snug truncate m-0" title="<?php echo esc_attr( $card_title ); ?>">
								<?php echo esc_html( $card_title ); ?>
							</h3>
						<?php endif; ?>

						<?php if ( '' !== $role ) : ?>
							<span class="mt-1 text-[11.5px] text-slate-500 truncate" title="<?php echo esc_attr( $role ); ?>"><?php echo esc_html( $role ); ?></span>
						<?php endif; ?>

						<div class="mt-auto pt-3">
							<?php if ( $is_pub ) : ?>
								<a href="<?php echo esc_url( $permalink ); ?>" rel="bookmark" class="cl-card-details-btn block w-full text-center py-1.5 px-3 rounded-lg bg-slate-100 text-slate-600 border border-slate-200 text-xs font-semibold no-underline hover:bg-[#1877F2] hover:text-white hover:border-[#1877F2] transition-colors">
									<?php esc_html_e( 'Detalles', 'hostinger-affiliate-theme' ); ?>
								</a>
							<?php else : ?>
								<span class="block w-full text-center py-1.5 px-3 rounded-lg bg-slate-50 text-slate-400 border border-slate-100 text-xs font-medium">
									<?php esc_html_e( 'Próximamente', 'hostinger-affiliate-theme' ); ?>
								</span>
							<?php endif; ?>
						</div>
					</div>
				</article>
			<?php endforeach; ?>
		</div>
	</section>
	<?php
	return ob_get_clean();
}
