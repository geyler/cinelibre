<main id="content" <?php post_class('flex-1'); ?>>

	<?php get_template_part('template-parts/header/header', 'default'); ?>

	<?php do_action('orbital_before_single_header'); ?>
	<?php do_action('orbital_after_single_header'); ?>

	<div id="ficha-contenido" class="max-w-6xl mx-auto px-3 sm:px-6 lg:px-12 xl:px-16" style="padding-top:var(--cl-flow-gap);padding-bottom:var(--cl-flow-gap);">
		<div class="flex flex-col lg:flex-row items-start gap-8">

			<article class="flex-1 min-w-0 w-full">
				<div class="entry-content cl-prose">
					<?php do_action('orbital_before_single_content'); ?>

					<?php the_content(); ?>

					<?php wp_link_pages(array('next_or_number' => 'next')); ?>

					<?php do_action('orbital_after_single_content'); ?>
				</div>

				<?php if (is_singular('actor')) :
					global $wpdb;
					$actor_id   = get_the_ID();
					$like_id    = '%"id":' . (int) $actor_id . '%';
					$film_ids   = $wpdb->get_col($wpdb->prepare(
						"SELECT ID FROM {$wpdb->posts}
						 WHERE post_type IN ('serie','pelicula')
						   AND post_status = 'publish'
						   AND post_content LIKE %s
						 ORDER BY post_date DESC
						 LIMIT 24",
						$like_id
					));

					if (!empty($film_ids)) :
						$film_q = new WP_Query(array(
							'post_type'           => array('serie', 'pelicula'),
							'post__in'            => array_map('intval', $film_ids),
							'orderby'             => 'post__in',
							'posts_per_page'      => 24,
							'ignore_sticky_posts' => true,
							'no_found_rows'       => true,
						));
						if ($film_q->have_posts()) : ?>
							<section class="cl-actor-filmography" style="margin-top:var(--cl-flow-gap);" aria-label="<?php esc_attr_e('Series y películas en CineLibre', 'hostinger-affiliate-theme'); ?>">
								<h2 class="font-display text-xl sm:text-2xl font-bold text-slate-900 mb-5 pl-3 border-l-4 border-[#1877F2]">
									<?php printf(esc_html__('Series y películas de %s en CineLibre', 'hostinger-affiliate-theme'), esc_html(get_the_title($actor_id))); ?>
								</h2>
								<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-5">
									<?php while ($film_q->have_posts()) : $film_q->the_post();
										get_template_part('template-parts/loops/loop', 'related');
									endwhile; ?>
								</div>
							</section>
						<?php endif;
						wp_reset_postdata();
					endif;
				endif; ?>

				<footer class="entry-footer border-t border-slate-200" style="margin-top:var(--cl-flow-gap);padding-top:var(--cl-flow-gap);">
					<?php do_action('orbital_before_single_comments'); ?>

					<?php if (comments_open() || get_comments_number()) : ?>
						<div class="mt-8">
							<?php comments_template(); ?>
						</div>
					<?php endif; ?>

					<?php do_action('orbital_after_single_comments'); ?>
				</footer>
			</article>

			<?php if (is_active_sidebar('posts') && orbital_get_option_page('sidebar', true)) : ?>
				<aside class="w-full lg:w-80 shrink-0 space-y-5">
					<?php get_template_part('template-parts/widgets/widget', 'posts'); ?>
				</aside>
			<?php endif; ?>

		</div>
	</div>
</main>
