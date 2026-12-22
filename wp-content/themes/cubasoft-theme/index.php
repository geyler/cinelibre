<?php
/**
 * Main Index Template — 100% Tailwind CSS
 *
 * @package WordPress
 * @subpackage Orbital
 */

get_header(); ?>

<main id="content" class="flex-1">
	<div id="content-wrapper" class="max-w-6xl mx-auto px-3 sm:px-6 lg:px-12 xl:px-16 py-8 sm:py-12">
		<div class="flex flex-col lg:flex-row items-start gap-8">

			<div class="flex-1 min-w-0 w-full">
				<?php if (have_posts()) : ?>
					<?php do_action('orbital_before_page_home_content'); ?>

					<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-5">
						<?php
						while (have_posts()) :
							the_post();
							get_template_part('template-parts/loops/loop', 'grid');
						endwhile;
						?>
					</div>

					<?php orbital_pagination(); ?>
					<?php do_action('orbital_after_page_home_content'); ?>

				<?php else : ?>
					<?php get_template_part('template-parts/none/content', 'none'); ?>
				<?php endif; ?>
			</div>

			<?php if (is_active_sidebar('page-home')) : ?>
				<aside class="w-full lg:w-80 shrink-0 space-y-5">
					<?php get_template_part('template-parts/widgets/widget', 'page-home'); ?>
				</aside>
			<?php endif; ?>

		</div>
	</div>
</main>

<?php get_footer();
