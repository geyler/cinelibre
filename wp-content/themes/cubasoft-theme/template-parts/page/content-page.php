<main id="content" <?php post_class('flex-1'); ?>>

	<?php get_template_part('template-parts/header/header', 'default'); ?>

	<?php do_action('orbital_before_page_header'); ?>
	<?php do_action('orbital_after_page_header'); ?>

	<div id="ficha-contenido" class="max-w-6xl mx-auto px-3 sm:px-6 lg:px-12 xl:px-16 py-8 sm:py-12">
		<div class="flex flex-col lg:flex-row items-start gap-8">

			<div class="entry-content cl-prose flex-1 min-w-0 w-full">
				<?php do_action('orbital_before_page_content'); ?>

				<?php the_content(); ?>

				<?php wp_link_pages(array('next_or_number' => 'next')); ?>

				<?php do_action('orbital_after_page_content'); ?>

				<?php if (comments_open() || get_comments_number()) : ?>
					<footer class="entry-footer mt-8 pt-6 border-t border-slate-200">
						<?php do_action('orbital_before_page_comments'); ?>
						<?php comments_template(); ?>
						<?php do_action('orbital_after_page_comments'); ?>
					</footer>
				<?php endif; ?>
			</div>

			<?php if (!is_front_page() && is_active_sidebar('pages') && orbital_get_option_page('sidebar', true)) : ?>
				<aside class="w-full lg:w-80 shrink-0 space-y-5">
					<?php get_template_part('template-parts/widgets/widget', 'pages'); ?>
				</aside>
			<?php endif; ?>

		</div>
	</div>

</main>
