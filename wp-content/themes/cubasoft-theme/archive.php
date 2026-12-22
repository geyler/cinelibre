<?php
/**
 * Archive Template — 100% Tailwind CSS
 *
 * @package WordPress
 * @subpackage Orbital
 */

get_header(); ?>

<main id="content" class="flex-1">
	<?php get_template_part('template-parts/header/header', 'default'); ?>

	<div id="ficha-contenido" class="max-w-6xl mx-auto px-3 sm:px-6 lg:px-12 xl:px-16 py-8 sm:py-12">
		<div class="flex flex-col lg:flex-row items-start gap-8">

			<div class="flex-1 min-w-0 w-full">
				<?php if (!is_paged() && function_exists('orbital_category_top_description')) : ?>
					<div class="cl-prose mb-6"><?php orbital_category_top_description(); ?></div>
				<?php endif; ?>

				<?php do_action('orbital_before_archive_loop'); ?>

				<?php if (have_posts()) : ?>
					<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-5">
						<?php
						while (have_posts()) :
							the_post();
							get_template_part('template-parts/loops/loop', 'grid');
						endwhile;
						?>
					</div>

					<?php orbital_pagination(); ?>
					<?php do_action('orbital_before_archive_content'); ?>

					<?php if (!is_paged()) : ?>
						<?php the_archive_description('<div class="cl-prose mt-8 bg-white border border-slate-200 rounded-2xl p-6">', '</div>'); ?>
					<?php endif; ?>

					<?php do_action('orbital_after_archive_content'); ?>
				<?php else : ?>
					<?php get_template_part('template-parts/none/content', 'none'); ?>
				<?php endif; ?>
			</div>

			<?php if (is_active_sidebar('archives')) : ?>
				<aside class="w-full lg:w-80 shrink-0 space-y-5">
					<?php get_template_part('template-parts/widgets/widget', 'archives'); ?>
				</aside>
			<?php endif; ?>

		</div>
	</div>
</main>

<?php get_footer();
