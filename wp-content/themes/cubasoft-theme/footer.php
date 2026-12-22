<?php
/**
 * The footer — Tailwind CSS
 *
 * @package WordPress
 * @subpackage Orbital
 */
$show_footer = true;
if (is_singular(array('post', 'page'))) {
    $show_footer = orbital_get_option_page('footer');
}
do_action('orbital_before_footer');
?>
<?php if ($show_footer) : ?>
	<footer class="site-footer mt-12 bg-white border-t border-slate-200 text-slate-600">
		<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
			<?php get_template_part('template-parts/footer/footer', 'widgets'); ?>
			<?php get_template_part('template-parts/footer/footer', 'credits'); ?>
		</div>
	</footer>
<?php endif; ?>

</div><!-- .cl-main-shell -->

<?php do_action('orbital_after_footer'); ?>

<?php wp_footer(); ?>
<?php
if (!is_admin() && !wp_doing_ajax() && (get_theme_mod('orbital_enable_' . get_post_type()))) :
	if (orbital_get_option_page('orbital_toc')) {
		do_action('create_index');
	}
endif;
?>
</body>
</html>
