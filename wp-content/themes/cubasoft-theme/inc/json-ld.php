<?php
/**
 * Technical SEO & AI-Ready Structured Data (Schema.org JSON-LD)
 *
 * Outputs rich semantic JSON-LD tailored to each content type:
 * - WebSite + SearchAction (global)
 * - Movie (CPT 'pelicula') with Ficha Técnica, Sinopsis, Reparto & WatchAction
 * - TVSeries (CPT 'serie') with Ficha Técnica, Sinopsis, Reparto & WatchAction
 * - Person (CPT 'actor') with Biografía & image
 * - Article (legacy 'post')
 * - FAQPage (auto-generated from <details>/<summary>)
 *
 * @package WordPress
 * @subpackage Orbital
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Helper: Extract attributes of a specific Gutenberg block from post content.
 */
if ( ! function_exists( 'cinelibre_find_block_attrs' ) ) {
	function cinelibre_find_block_attrs( $post_content, $block_name ) {
		if ( ! function_exists( 'parse_blocks' ) || empty( $post_content ) ) {
			return array();
		}
		$blocks = parse_blocks( $post_content );
		foreach ( $blocks as $block ) {
			if ( isset( $block['blockName'] ) && $block['blockName'] === $block_name ) {
				return isset( $block['attrs'] ) && is_array( $block['attrs'] ) ? $block['attrs'] : array();
			}
		}
		return array();
	}
}

if ( ! function_exists( 'orbital_markup_site' ) ) :

	function orbital_markup_site() {
		$site_url   = home_url( '/' );
		$site_title = get_bloginfo( 'name' );
		$site_desc  = get_bloginfo( 'description' ) ? get_bloginfo( 'description' ) : $site_title;
		$logo_id    = get_theme_mod( 'custom_logo' );
		$data_logo  = $logo_id ? wp_get_attachment_image_src( $logo_id, 'full' ) : false;

		// 1. WebSite + SearchAction (Spanish / LATAM targeting)
		$website_schema = array(
			'@context'        => 'https://schema.org',
			'@type'           => 'WebSite',
			'name'            => $site_title,
			'alternateName'   => $site_desc,
			'inLanguage'      => 'es',
			'url'             => $site_url,
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => array(
					'@type'       => 'EntryPoint',
					'urlTemplate' => home_url( '/?s={search_term_string}' ),
				),
				'query-input' => 'required name=search_term_string',
			),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $website_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";

		if ( ! is_singular( array( 'post', 'page', 'serie', 'pelicula', 'actor' ) ) ) {
			return;
		}

		$post_id       = get_the_ID();
		$post_type     = get_post_type( $post_id );
		$raw_content   = get_post_field( 'post_content', $post_id );
		$permalink     = get_permalink( $post_id );
		$seo_img_id    = (int) get_post_meta( $post_id, '_cinelibre_seo_image_id', true );
		$thumb_url     = $seo_img_id
			? wp_get_attachment_image_url( $seo_img_id, 'full' )
			: ( has_post_thumbnail( $post_id ) ? get_the_post_thumbnail_url( $post_id, 'large' ) : '' );
		$cast          = cinelibre_find_block_attrs( $raw_content, 'orbital/cast' );
		$watch_url     = trim( (string) get_post_meta( $post_id, '_cinelibre_watch_url', true ) );
		$custom_schema = get_post_meta( $post_id, '_cinelibre_seo_schema', true );

		// If user has saved/auto-populated key-value JSON-LD rows in SEO Meta Box, build structured graph from them
		if ( is_array( $custom_schema ) && ! empty( $custom_schema ) ) {
			$schema = array(
				'@context'         => 'https://schema.org',
				'@type'            => 'Article',
				'inLanguage'       => 'es',
				'url'              => $permalink,
				'mainEntityOfPage' => array(
					'@type'      => 'WebPage',
					'@id'        => $permalink,
					'inLanguage' => 'es',
				),
				'datePublished'    => get_the_date( 'c', $post_id ),
				'dateModified'     => get_the_modified_date( 'c', $post_id ),
			);

			foreach ( $custom_schema as $row ) {
				$k = isset( $row['key'] ) ? trim( (string) $row['key'] ) : '';
				$v = isset( $row['value'] ) ? trim( (string) $row['value'] ) : '';
				if ( '' === $k || '' === $v ) {
					continue;
				}
				if ( 'inLanguage' === $k ) {
					$schema[ $k ] = 'es';
				} elseif ( 'genre' === $k ) {
					$schema[ $k ] = array_map( 'trim', explode( ',', $v ) );
				} elseif ( 'director' === $k || 'author' === $k ) {
					$schema[ $k ] = array( '@type' => 'Person', 'name' => $v );
				} elseif ( 'countryOfOrigin' === $k ) {
					$schema[ $k ] = array( '@type' => 'Country', 'name' => $v );
				} elseif ( 'productionCompany' === $k ) {
					$schema[ $k ] = array( '@type' => 'Organization', 'name' => $v );
				} else {
					$schema[ $k ] = $v;
				}
			}

			if ( ! empty( $thumb_url ) && empty( $schema['image'] ) ) {
				$schema['image'] = $thumb_url;
			}

			if ( ( 'serie' === $post_type || 'pelicula' === $post_type ) && ! empty( $cast['members'] ) && is_array( $cast['members'] ) ) {
				$actors = array();
				foreach ( $cast['members'] as $m ) {
					$aid = isset( $m['id'] ) ? absint( $m['id'] ) : 0;
					if ( $aid && 'publish' === get_post_status( $aid ) ) {
						$actors[] = array(
							'@type' => 'Person',
							'name'  => function_exists( 'cinelibre_get_card_title' ) ? cinelibre_get_card_title( $aid ) : get_the_title( $aid ),
							'url'   => get_permalink( $aid ),
						);
					}
				}
				if ( ! empty( $actors ) ) {
					$schema['actor'] = $actors;
				}
			}

			if ( ! empty( $watch_url ) && ( 'serie' === $post_type || 'pelicula' === $post_type ) ) {
				$schema['potentialAction'] = array(
					'@type'  => 'WatchAction',
					'target' => $permalink,
				);
			}

			echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
			return;
		}

		$details      = cinelibre_find_block_attrs( $raw_content, 'orbital/details' );
		$synopsis     = cinelibre_find_block_attrs( $raw_content, 'orbital/synopsis' );
		$description  = ! empty( $synopsis['content'] )
			? wp_trim_words( wp_strip_all_tags( $synopsis['content'] ), 45, '...' )
			: wp_trim_words( wp_strip_all_tags( strip_shortcodes( get_the_excerpt( $post_id ) ) ), 35, '...' );

		// 2. Actor -> Person Schema
		if ( 'actor' === $post_type ) {
			$actor_details = cinelibre_find_block_attrs( $raw_content, 'orbital/actor-details' );
			$actor_name    = ! empty( $actor_details['nombre_artistico'] )
				? $actor_details['nombre_artistico']
				: ( function_exists( 'cinelibre_get_card_title' ) ? cinelibre_get_card_title( $post_id ) : get_the_title( $post_id ) );
			$person_schema = array(
				'@context'   => 'https://schema.org',
				'@type'      => 'Person',
				'inLanguage' => 'es',
				'name'       => $actor_name,
				'url'        => $permalink,
				'jobTitle'   => ! empty( $actor_details['profesion'] ) ? $actor_details['profesion'] : 'Actor',
			);
			if ( ! empty( $actor_details['nombre_real'] ) && $actor_details['nombre_real'] !== $actor_name ) {
				$person_schema['alternateName'] = $actor_details['nombre_real'];
			} elseif ( ! empty( $actor_details['nombre_original'] ) ) {
				$person_schema['alternateName'] = $actor_details['nombre_original'];
			}
			if ( ! empty( $actor_details['fecha_nacimiento'] ) ) {
				$person_schema['birthDate'] = $actor_details['fecha_nacimiento'];
			}
			if ( ! empty( $actor_details['lugar_nacimiento'] ) ) {
				$person_schema['birthPlace'] = array( '@type' => 'Place', 'name' => $actor_details['lugar_nacimiento'] );
			}
			if ( ! empty( $actor_details['nacionalidad'] ) ) {
				$person_schema['nationality'] = array( '@type' => 'Country', 'name' => $actor_details['nacionalidad'] );
			}
			if ( ! empty( $actor_details['estatura'] ) ) {
				$person_schema['height'] = $actor_details['estatura'];
			}
			if ( ! empty( $thumb_url ) ) {
				$person_schema['image'] = $thumb_url;
			}
			if ( ! empty( $description ) ) {
				$person_schema['description'] = $description;
			}
			echo '<script type="application/ld+json">' . wp_json_encode( $person_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
			return;
		}

		// 3. Serie / Película -> TVSeries / Movie Schema
		if ( 'serie' === $post_type || 'pelicula' === $post_type ) {
			$schema_type  = ( 'pelicula' === $post_type ) ? 'Movie' : 'TVSeries';
			$media_schema = array(
				'@context'         => 'https://schema.org',
				'@type'            => $schema_type,
				'name'             => ! empty( $details['titulo'] ) ? $details['titulo'] : ( function_exists( 'cinelibre_get_card_title' ) ? cinelibre_get_card_title( $post_id ) : get_the_title( $post_id ) ),
				'url'              => $permalink,
				'mainEntityOfPage' => array(
					'@type' => 'WebPage',
					'@id'   => $permalink,
				),
				'datePublished'    => get_the_date( 'c', $post_id ),
				'dateModified'     => get_the_modified_date( 'c', $post_id ),
			);

			if ( ! empty( $details['titulo_original'] ) ) {
				$media_schema['alternateName'] = $details['titulo_original'];
			} elseif ( ! empty( $details['titulo_internacional'] ) ) {
				$media_schema['alternateName'] = $details['titulo_internacional'];
			}

			if ( ! empty( $thumb_url ) ) {
				$media_schema['image'] = $thumb_url;
			}
			if ( ! empty( $description ) ) {
				$media_schema['description'] = $description;
			}
			if ( ! empty( $details['pais'] ) ) {
				$media_schema['countryOfOrigin'] = array(
					'@type' => 'Country',
					'name'  => $details['pais'],
				);
			}
			$media_schema['inLanguage'] = 'es';
			if ( ! empty( $details['genero'] ) ) {
				$media_schema['genre'] = array_map( 'trim', explode( ',', $details['genero'] ) );
			}
			if ( ! empty( $details['director'] ) ) {
				$media_schema['director'] = array(
					'@type' => 'Person',
					'name'  => $details['director'],
				);
			}
			if ( ! empty( $details['guionista'] ) ) {
				$media_schema['author'] = array(
					'@type' => 'Person',
					'name'  => $details['guionista'],
				);
			}
			if ( ! empty( $details['productora'] ) ) {
				$media_schema['productionCompany'] = array(
					'@type' => 'Organization',
					'name'  => $details['productora'],
				);
			}

			// Actors from orbital/cast block
			if ( ! empty( $cast['members'] ) && is_array( $cast['members'] ) ) {
				$actors = array();
				foreach ( $cast['members'] as $m ) {
					$aid = isset( $m['id'] ) ? absint( $m['id'] ) : 0;
					if ( $aid && 'publish' === get_post_status( $aid ) ) {
						$actors[] = array(
							'@type' => 'Person',
							'name'  => function_exists( 'cinelibre_get_card_title' ) ? cinelibre_get_card_title( $aid ) : get_the_title( $aid ),
							'url'   => get_permalink( $aid ),
						);
					}
				}
				if ( ! empty( $actors ) ) {
					$media_schema['actor'] = $actors;
				}
			}

			// WatchAction SEO signal (points to the canonical page, never exposing raw stream URL)
			if ( ! empty( $watch_url ) ) {
				$media_schema['potentialAction'] = array(
					'@type'  => 'WatchAction',
					'target' => $permalink,
				);
			}

			echo '<script type="application/ld+json">' . wp_json_encode( $media_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
			return;
		}

		// 4. Default Article Schema for legacy 'post'
		$article_schema = array(
			'@context'         => 'https://schema.org',
			'@type'            => 'Article',
			'headline'         => get_the_title( $post_id ),
			'mainEntityOfPage' => array(
				'@type' => 'WebPage',
				'@id'   => $permalink,
			),
			'datePublished'    => get_the_date( 'c', $post_id ),
			'dateModified'     => get_the_modified_date( 'c', $post_id ),
			'wordCount'        => str_word_count( wp_strip_all_tags( $raw_content ) ),
			'author'           => array(
				'@type' => 'Person',
				'name'  => get_the_author(),
			),
			'publisher'        => array(
				'@type' => 'Organization',
				'name'  => $site_title,
			),
		);

		if ( ! empty( $thumb_url ) ) {
			$article_schema['image'] = array(
				'@type' => 'ImageObject',
				'url'   => $thumb_url,
			);
		}
		if ( $data_logo && ! empty( $data_logo[0] ) ) {
			$article_schema['publisher']['logo'] = array(
				'@type' => 'ImageObject',
				'url'   => $data_logo[0],
			);
		}
		if ( ! empty( $description ) ) {
			$article_schema['description'] = $description;
		}

		echo '<script type="application/ld+json">' . wp_json_encode( $article_schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
	}

endif;

/*
 * Auto-generate FAQ JSON-LD from <details> and <summary> tags
 */
if ( ! function_exists( 'samyy_generate_faq_json_ld' ) ) :
	function samyy_generate_faq_json_ld() {
		if ( is_singular() ) {
			global $post;
			$content = $post->post_content;

			if ( preg_match_all( '/<details[^>]*>(.*?)<\/details>/is', $content, $matches ) ) {
				$faqs = array();
				foreach ( $matches[1] as $detail_content ) {
					if ( preg_match( '/<summary[^>]*>(.*?)<\/summary>/is', $detail_content, $summary_match ) ) {
						$question    = wp_strip_all_tags( $summary_match[1] );
						$answer_html = str_replace( $summary_match[0], '', $detail_content );
						$answer      = wp_kses( $answer_html, array(
							'a'      => array( 'href' => array(), 'title' => array(), 'target' => array() ),
							'p'      => array(),
							'br'     => array(),
							'strong' => array(),
							'em'     => array(),
							'ul'     => array(),
							'li'     => array(),
							'ol'     => array(),
						) );

						if ( ! empty( $question ) && ! empty( wp_strip_all_tags( $answer_html ) ) ) {
							$faqs[] = array(
								'@type'          => 'Question',
								'name'           => trim( $question ),
								'acceptedAnswer' => array(
									'@type' => 'Answer',
									'text'  => trim( $answer ),
								),
							);
						}
					}
				}

				if ( ! empty( $faqs ) ) {
					$schema = array(
						'@context'   => 'https://schema.org',
						'@type'      => 'FAQPage',
						'mainEntity' => $faqs,
					);

					echo "\n" . '<script type="application/ld+json">' . "\n";
					echo wp_json_encode( $schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
					echo "\n" . '</script>' . "\n";
				}
			}
		}
	}
endif;
add_action( 'wp_head', 'samyy_generate_faq_json_ld', 50 );
