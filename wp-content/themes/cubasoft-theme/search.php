<?php
/**
 * Search Results Template — 100% Tailwind CSS
 *
 * @package WordPress
 * @subpackage Orbital
 */

get_header(); ?>

<main id="content" class="flex-1">
	<?php get_template_part('template-parts/header/header', 'default'); ?>

	<div class="max-w-6xl mx-auto px-3 sm:px-6 lg:px-12 xl:px-16 py-8 sm:py-12">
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
		<?php else : ?>
			<?php get_template_part('template-parts/none/content', 'none'); ?>
		<?php endif; ?>
	</div>
</main>

<?php get_footer();
