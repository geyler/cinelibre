<?php

/**
 * Shared WP_Query args builder for both orbital/cluster frontend render & Gutenberg live preview.
 */
if ( ! function_exists( 'cinelibre_build_cluster_query_args' ) ) {
	function cinelibre_build_cluster_query_args( $attributes, $exclude_id = 0 ) {
		$display      = isset( $attributes['display'] ) ? sanitize_key( (string) $attributes['display'] ) : '';
		$pt_filter    = isset( $attributes['postType'] ) ? sanitize_key( (string) $attributes['postType'] ) : 'all';
		$filter_cat   = isset( $attributes['filterCategory'] ) ? absint( $attributes['filterCategory'] ) : 0;
		$filter_tag   = isset( $attributes['filterTag'] ) ? absint( $attributes['filterTag'] ) : 0;
		$rows         = max( 1, absint( $attributes['rows'] ?? 8 ) );
		$orderby_raw  = isset( $attributes['orderby'] ) ? sanitize_text_field( (string) $attributes['orderby'] ) : 'date';
		$disp_setting = isset( $attributes['display_setting'] ) && is_array( $attributes['display_setting'] )
			? array_values( array_filter( array_map( 'absint', $attributes['display_setting'] ) ) )
			: array();

		$args = array(
			'post_type'      => array( 'page', 'post' ),
			'post_status'    => 'publish',
			'posts_per_page' => -1,
		);
		if ( $exclude_id > 0 ) {
			$args['post__not_in'] = array( $exclude_id );
		}

		$args['orderby'] = str_replace( array( '_asc', '_desc' ), '', $orderby_raw );
		if ( false !== strpos( $orderby_raw, 'desc' ) ) {
			$args['order'] = 'DESC';
		} elseif ( false !== strpos( $orderby_raw, 'asc' ) ) {
			$args['order'] = 'ASC';
		}

		$valid_cpts   = array( 'serie', 'pelicula', 'actor', 'post', 'page' );
		$all_media    = array( 'post', 'serie', 'pelicula', 'actor' );
		$chosen_types = in_array( $pt_filter, $valid_cpts, true ) ? array( $pt_filter ) : $all_media;

		if ( in_array( $display, array( 'serie', 'pelicula', 'actor' ), true ) ) {
			$args['post_type'] = array( $display );
			if ( ! empty( $disp_setting ) ) {
				$args['post__in'] = $disp_setting;
				$args['orderby']  = 'post__in';
			} else {
				$args['posts_per_page'] = $rows;
			}
			if ( $filter_cat > 0 ) {
				$args['cat'] = $filter_cat;
			}
			if ( $filter_tag > 0 ) {
				$args['tag_id'] = $filter_tag;
			}
		} elseif ( 'tag' === $display ) {
			$args['post_type']      = $chosen_types;
			$args['posts_per_page'] = $rows;
			if ( ! empty( $disp_setting ) ) {
				$args['tag__in'] = $disp_setting;
			} elseif ( $filter_tag > 0 ) {
				$args['tag_id'] = $filter_tag;
			}
			if ( $filter_cat > 0 ) {
				$args['cat'] = $filter_cat;
			}
		} elseif ( 'category' === $display ) {
			$args['post_type']      = $chosen_types;
			$args['posts_per_page'] = $rows;
			if ( ! empty( $disp_setting ) ) {
				$args['category__in'] = $disp_setting;
			} elseif ( $filter_cat > 0 ) {
				$args['cat'] = $filter_cat;
			}
			if ( $filter_tag > 0 ) {
				$args['tag_id'] = $filter_tag;
			}
		} elseif ( 'pilar' === $display ) {
			$args['post_type']           = array( 'post', 'page' );
			$args['ignore_sticky_posts'] = 1;
			$args['meta_key']            = 'option_page_pilar';
			$args['meta_value']          = '1';
		} else {
			$args['post_type'] = in_array( $pt_filter, $valid_cpts, true ) ? array( $pt_filter ) : array( 'page', 'post', 'serie', 'pelicula', 'actor' );
			if ( ! empty( $disp_setting ) ) {
				$args['post__in'] = $disp_setting;
			} else {
				$args['posts_per_page'] = $rows;
			}
			if ( $filter_cat > 0 ) {
				$args['cat'] = $filter_cat;
			}
			if ( $filter_tag > 0 ) {
				$args['tag_id'] = $filter_tag;
			}
		}

		return $args;
	}
}

/**
 * REST endpoint so orbital/cluster Gutenberg preview renders the EXACT same filtered posts
 * (Series, Películas, Actores + Category + Tag) as the frontend.
 */
function cinelibre_register_cluster_preview_rest_route() {
	register_rest_route( 'cinelibre/v1', '/cluster/preview', array(
		'methods'             => 'GET',
		'permission_callback' => function () {
			return current_user_can( 'edit_posts' );
		},
		'callback'            => function ( WP_REST_Request $req ) {
			$raw_ds = (string) $req->get_param( 'display_setting' );
			$ds     = array_values( array_filter( array_map( 'absint', explode( ',', $raw_ds ) ) ) );

			$attrs = array(
				'display'         => sanitize_key( (string) $req->get_param( 'display' ) ),
				'postType'        => sanitize_key( (string) $req->get_param( 'postType' ) ),
				'filterCategory'  => absint( $req->get_param( 'filterCategory' ) ),
				'filterTag'       => absint( $req->get_param( 'filterTag' ) ),
				'rows'            => max( 1, absint( $req->get_param( 'rows' ) ?: 8 ) ),
				'orderby'         => sanitize_text_field( (string) $req->get_param( 'orderby' ) ),
				'display_setting' => $ds,
			);

			$exclude_id = absint( $req->get_param( 'exclude' ) );
			$args       = cinelibre_build_cluster_query_args( $attrs, $exclude_id );
			$q          = new WP_Query( $args );
			$out        = array();
			$placeholder = get_template_directory_uri() . '/assets/img/placeholder-poster.svg';

			if ( $q->have_posts() ) {
				while ( $q->have_posts() ) {
					$q->the_post();
					$pid   = get_the_ID();
					$title = function_exists( 'cinelibre_get_card_title' ) ? cinelibre_get_card_title( $pid ) : get_the_title( $pid );
					$thumb = get_the_post_thumbnail_url( $pid, 'thumbnail-center' );
					if ( ! $thumb ) {
						$thumb = ( 'actor' === get_post_type( $pid ) )
							? get_template_directory_uri() . '/assets/img/placeholder-actor.svg'
							: $placeholder;
					}
					$out[] = array(
						'id'        => $pid,
						'title'     => array( 'rendered' => $title ),
						'link'      => get_permalink( $pid ),
						'excerpt'   => array( 'rendered' => '' ),
						'_embedded' => array(
							'wp:featuredmedia' => array(
								array(
									'source_url'    => $thumb,
									'media_details' => array(
										'sizes' => array(
											'thumbnail-center' => array( 'source_url' => $thumb ),
											'full'             => array( 'source_url' => $thumb ),
										),
									),
								),
							),
						),
					);
				}
				wp_reset_postdata();
			}

			return $out;
		},
	) );
}
add_action( 'rest_api_init', 'cinelibre_register_cluster_preview_rest_route' );

if ( ! function_exists( 'orbital_render_block_core_latest_posts' ) ) :

	function orbital_render_block_core_latest_posts( $attributes ) {

		$output = '';
		$settings = json_decode($attributes['settings'], true);


		// Start Output
		$output .= '<div class="flex flex-fluid columns-'. $attributes['columns'] . '">';
		$headingsType = isset($attributes['headings']) ? $attributes['headings'] : 'h3';
		if($attributes['display'] == 'custom-links'){

			for ($entry=1; $entry <= $attributes['rows'] ; $entry++) {

				if(isset($settings[$entry])) {
					$linkUrl = isset($settings[$entry]['link']) ? $settings[$entry]['link'] : '#';
					$heading = isset($settings[$entry]['heading']) ? $settings[$entry]['heading'] : '';
					$textButton =  '';

					if(empty($settings[$entry]['button']) && isset($attributes['button'])) {
						$textButton = $attributes['button'];
					}elseif(!empty  ($settings[$entry]['button'])){
						$textButton = $settings[$entry]['button'];
					}

					$enableButton = isset($settings[$entry]['enableButton']) ? $settings[$entry]['enableButton'] : true;
					$image = '';
					$nofollow = '';
					$openlink = '';

					if($attributes['links'] == 'nofollow') $nofollow = 'rel="nofollow"';
					if($attributes['target'] == '_blank') $openlink = 'target="_blank"';

					if(isset($settings[$entry]['nofollow'])) {
						$nofollow = $settings[$entry]['nofollow'] ? 'rel="nofollow"':'';
					}

					if(isset($settings[$entry]['target'])) {
						$openlink = $settings[$entry]['target'] ? 'target="_blank"':'';
					}


					if(isset($settings[$entry]['idThumbnail'])) {
						$image =  wp_get_attachment_image(
							$settings[$entry]['idThumbnail'],
							$attributes['thumbnailSize'],
							false,
							['class' => 'lazy wp-post-image w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-300']);
					} else {
						$image =  orbital_get_post_thumbnail_with_fallback($heading, $attributes['thumbnailSize'], ['class' => 'lazy wp-post-image w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-300']);
					}

					// Try to resolve categories automatically if link points to an internal post
					$cats_html = '';
					$linked_pid = ( '#' !== $linkUrl && ! empty( $linkUrl ) ) ? url_to_postid( $linkUrl ) : 0;
					if ( $linked_pid ) {
						$p_cats = get_the_category( $linked_pid );
						if ( ! empty( $p_cats ) && ! is_wp_error( $p_cats ) ) {
							$cats_html .= '<div class="flex flex-wrap items-center gap-1 mt-1.5">';
							foreach ( array_slice( $p_cats, 0, 2 ) as $pcat ) {
								$cats_html .= '<a href="' . esc_url( get_category_link( $pcat->term_id ) ) . '" class="inline-block px-2 py-0.5 rounded-md bg-slate-100 text-[11px] font-medium text-slate-500 hover:text-slate-900 no-underline truncate max-w-[110px]">' . esc_html( $pcat->name ) . '</a>';
							}
							$cats_html .= '</div>';
						}
					}

					$btn_label = ! empty( $textButton ) ? $textButton : __( 'Detalles', 'hostinger-affiliate-theme' );

					$output .= '<article class="entry-item custom-link group bg-white border border-slate-200 rounded-xl overflow-hidden flex flex-col hover:border-slate-300 hover:shadow-md transition-all">';
					$output .= '<a href="'. esc_url($linkUrl) .'" ' . $nofollow . ' '. $openlink .' class="block aspect-[2/3] w-full overflow-hidden bg-slate-100 no-underline">';
					$output .= $image;
					$output .= '</a>';
					$output .= '<div class="p-3 flex-1 flex flex-col">';
					$output .= '<a href="'. esc_url($linkUrl) .'" ' . $nofollow . ' '. $openlink .' class="block no-underline">';
					$output .= '<'.$headingsType.' class="cl-card-title font-display text-[13.5px] font-bold text-slate-950 leading-snug truncate m-0" title="'. esc_attr(wp_strip_all_tags($heading)) .'">'. esc_html(wp_strip_all_tags($heading)) .'</'.$headingsType.'>';
					$output .= '</a>';
					$output .= $cats_html;
					$output .= '<div class="mt-auto pt-3"><a href="'. esc_url($linkUrl) .'" class="cl-card-details-btn block w-full text-center py-1.5 px-3 rounded-lg bg-slate-100 text-slate-600 border border-slate-200 text-xs font-semibold no-underline hover:bg-[#1877F2] hover:text-white hover:border-[#1877F2] transition-colors" ' . $nofollow . ' '. $openlink .'>'. esc_html($btn_label) . '</a></div>';
					$output .= '</div>';
					$output .= '</article>';

				}

			}

		}else {

			$args  = cinelibre_build_cluster_query_args( $attributes, (int) get_the_ID() );
			$query = new WP_Query( $args );

			if ( $query->have_posts() ) {

				$featured = 0;

				while ( $query->have_posts() ) :

					$query->the_post();

					$setting = array();

					if( array_key_exists(get_the_ID(), $settings )){
						$setting = $settings[ get_the_ID() ];
					}

					$nofollow = '';
					$openlink = '';


					// Set links options
					if($attributes['links'] == 'nofollow') $nofollow = $attributes['links'];
					if($attributes['target'] == '_blank') $openlink = 'target="_blank"';


					if(isset($setting['nofollow'])) {
						$nofollow = $setting['nofollow'] ? 'nofollow':'';
					}

					if(isset($setting['target'])) {
						$openlink = $setting['target'] ? 'target="_blank"':'';
					}

					if( empty($setting['heading']) ) {
						$setting['heading'] = function_exists('cinelibre_get_card_title') ? cinelibre_get_card_title(get_the_ID()) : get_the_title();
					}

					if( empty($setting['link'])  ) {
						$setting['link'] = get_the_permalink();
					}

					if(orbital_customize_option('orbital_loop_thumbnail')){
						if(isset($setting['idThumbnail'])) {
							$image =  wp_get_attachment_image($setting['idThumbnail'], $attributes['thumbnailSize'], false, ['class' => 'lazy wp-post-image']);
						} else {
							$image =  orbital_get_post_thumbnail_with_fallback(get_the_ID(), $attributes['thumbnailSize'], ['class' => 'lazy']);
						}
					}

					if($featured < $attributes['featured']) {
						$output .= '<article id="post-' . get_the_ID() . '" class="featured-item">';
						$output .= '<div class="featured-wrapper">';
						$output .= '<a href="'. $setting['link'] . '" rel="bookmark ' . $nofollow . '" '. $openlink .'>';

						if(isset($image)) { $output .= $image; }

						$output .= '<'.$headingsType.' class="entry-title">'. $setting['heading'] . '</'.$headingsType.'>';
						$output .= '</a>';
						$output .= '</div>';
						$output .= '</article>';

					} else {

						$post_cats = get_the_category(get_the_ID());
						$cats_html = '';
						if (!empty($post_cats) && !is_wp_error($post_cats)) {
							$cats_html .= '<div class="flex flex-wrap items-center gap-1 mt-1.5">';
							foreach (array_slice($post_cats, 0, 2) as $pcat) {
								$cats_html .= '<a href="' . esc_url(get_category_link($pcat->term_id)) . '" class="inline-block px-2 py-0.5 rounded-md bg-slate-100 text-[11px] font-medium text-slate-500 hover:text-slate-900 no-underline truncate max-w-[110px]">' . esc_html($pcat->name) . '</a>';
							}
							$cats_html .= '</div>';
						}

						$output .= '<article class="entry-item group bg-white border border-slate-200 rounded-xl overflow-hidden flex flex-col hover:border-slate-300 hover:shadow-md transition-all">';
						$output .= '<a href="' . esc_url($setting['link']) . '" rel="bookmark ' . esc_attr($nofollow) . '" ' . $openlink . ' class="block aspect-[2/3] w-full overflow-hidden bg-slate-100 no-underline">';
						if (isset($image)) {
							$output .= $image;
						}
						$output .= '</a>';
						$output .= '<div class="p-3 flex-1 flex flex-col">';
						$output .= '<a href="' . esc_url($setting['link']) . '" rel="bookmark ' . esc_attr($nofollow) . '" ' . $openlink . ' class="block no-underline">';
						$output .= '<' . $headingsType . ' class="cl-card-title font-display text-[13.5px] font-bold text-slate-950 leading-snug truncate m-0" title="' . esc_attr(wp_strip_all_tags($setting['heading'])) . '">' . esc_html(wp_strip_all_tags($setting['heading'])) . '</' . $headingsType . '>';
						$output .= '</a>';
						$output .= $cats_html;
						$output .= '<div class="mt-auto pt-3">';
						$output .= '<a href="' . esc_url($setting['link']) . '" rel="bookmark ' . esc_attr($nofollow) . '" ' . $openlink . ' class="cl-card-details-btn block w-full text-center py-1.5 px-3 rounded-lg bg-slate-100 text-slate-600 border border-slate-200 text-xs font-semibold no-underline hover:bg-[#1877F2] hover:text-white hover:border-[#1877F2] transition-colors">' . esc_html__('Detalles', 'hostinger-affiliate-theme') . '</a>';
						$output .= '</div>';
						$output .= '</div>';
						$output .= '</article>';

					}

					$featured++;
				endwhile;

			}
			wp_reset_postdata();
		}

		// End Output
		$output .= '</div>';
		
		return $output;
	}

endif;


if ( ! function_exists( 'orbital_register_block_core_latest_posts' ) ) :

	function orbital_register_block_core_latest_posts() {
		register_block_type(
			'orbital/cluster',
			array(
				'attributes' => array(
					'columns' => array(
						'type' => 'number',
						'default' => 4,
					),
					'rows' => array(
						'type' => 'number',
						'default' => 9,
					),
					'display' => array(
						'type' => 'string',
						'default' => '',
					),
					'postType' => array(
						'type' => 'string',
						'default' => 'all',
					),
					'filterCategory' => array(
						'type' => 'number',
						'default' => 0,
					),
					'filterTag' => array(
						'type' => 'number',
						'default' => 0,
					),
					'display_setting' => array(
						'type' => 'array',
						'default' => array(),
					),
					'orderby' => array(
						'type' => 'string',
						'default' => 'date',
					),
					'excerpt' => array(
						'type' => 'string',
						'default' => 'default',
					),
					'links' => array(
						'type' => 'string',
						'default' => 'follow',
					),
					'target' => array(
						'type' => 'string',
						'default' => '_self',
					),
					'thumbnailSize' => array(
						'type' => 'string',
						'default' => 'thumbnail-center',
					),
					'featured' => array(
						'type' => 'number',
						'default' => 0,
					),
					'settings' => array(
						'type' => 'string',
						'default' => '{}',
					),
					'edit_mode' => array(
						'type' => 'boolean',
						'default' => true,
					),
				),

				'render_callback' => 'orbital_render_block_core_latest_posts',
			)
		);
	}
	add_action( 'init', 'orbital_register_block_core_latest_posts' );

endif;