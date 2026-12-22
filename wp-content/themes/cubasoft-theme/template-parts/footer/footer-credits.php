<?php
/**
 * Footer Credits — Tailwind CSS
 */
$site_name = get_bloginfo('name');
$year      = date('Y');
?>
<div class="flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
	<p class="m-0">
		&copy; <?php echo esc_html($year); ?> <strong class="text-slate-700"><?php echo esc_html($site_name); ?></strong>.
		<?php esc_html_e('Todos los derechos reservados.', 'hostinger-affiliate-theme'); ?>
	</p>
	<?php if (has_nav_menu('footer-legal')) : ?>
		<nav class="flex flex-wrap items-center gap-4 [&_ul]:flex [&_ul]:gap-4 [&_a]:text-slate-500 [&_a:hover]:text-[#1877F2]" aria-label="<?php esc_attr_e('Menú legal', 'hostinger-affiliate-theme'); ?>">
			<?php wp_nav_menu(array('theme_location' => 'footer-legal', 'container' => false, 'depth' => 1)); ?>
		</nav>
	<?php endif; ?>
</div>
