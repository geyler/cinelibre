<?php
/**
 * Related Posts — Up to 9 items, prioritizing shared Tags (series episodes)
 * and filling remaining slots with the same Category.
 */

$current_id  = get_the_ID();
$limit       = 12;
$related_ids = array();
$exclude_ids = array( $current_id );

// 1. Priority: Posts sharing the same Tags (e.g., episodes of the same series)
$tag_ids = wp_get_post_tags( $current_id, array( 'fields' => 'ids' ) );
if ( ! empty( $tag_ids ) && ! is_wp_error( $tag_ids ) ) {
	$tag_query = new WP_Query( array(
		'post_type'           => array( 'post', 'serie', 'pelicula', 'actor' ),
		'post_status'         => 'publish',
		'tag__in'             => $tag_ids,
		'post__not_in'        => $exclude_ids,
		'posts_per_page'      => $limit,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
		'fields'              => 'ids',
		'orderby'             => 'date',
		'order'               => 'DESC',
	) );

	if ( ! empty( $tag_query->posts ) ) {
		$related_ids = array_map( 'intval', $tag_query->posts );
		$exclude_ids = array_merge( $exclude_ids, $related_ids );
	}
}

// 2. Fallback: Fill remaining slots (up to 9) from the same Category
$remaining = $limit - count( $related_ids );
if ( $remaining > 0 ) {
	$cat_ids = wp_get_post_categories( $current_id );
	if ( ! empty( $cat_ids ) && ! is_wp_error( $cat_ids ) ) {
		$cat_query = new WP_Query( array(
			'post_type'           => array( 'post', 'serie', 'pelicula', 'actor' ),
			'post_status'         => 'publish',
			'category__in'        => $cat_ids,
			'post__not_in'        => $exclude_ids,
			'posts_per_page'      => $remaining,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
			'fields'              => 'ids',
			'orderby'             => 'date',
			'order'               => 'DESC',
		) );

		if ( ! empty( $cat_query->posts ) ) {
			$related_ids = array_merge( $related_ids, array_map( 'intval', $cat_query->posts ) );
		}
	}
}

if ( ! empty( $related_ids ) ) :
	$final_query = new WP_Query( array(
		'post_type'           => array( 'post', 'serie', 'pelicula', 'actor' ),
		'post_status'         => 'publish',
		'post__in'            => $related_ids,
		'orderby'             => 'post__in',
		'posts_per_page'      => $limit,
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	) );

	if ( $final_query->have_posts() ) : ?>
		<section aria-label="<?php esc_attr_e( 'Episodios y contenido relacionado', 'hostinger-affiliate-theme' ); ?>">
			<h2 class="font-display text-lg font-bold text-slate-900 mb-4 pl-3 border-l-4 border-[#1877F2]">
				<?php esc_html_e( 'Episodios y contenido relacionado', 'hostinger-affiliate-theme' ); ?>
			</h2>
			<div class="flex-fluid">
				<?php
				while ( $final_query->have_posts() ) {
					$final_query->the_post();
					get_template_part( 'template-parts/loops/loop', 'related' );
				}
				?>
			</div>
		</section>
	<?php
	endif;
	wp_reset_postdata();
endif;
