<?php if (is_active_sidebar('widget-footer-1')
	|| is_active_sidebar('widget-footer-2')
	|| is_active_sidebar('widget-footer-3')
	|| is_active_sidebar('widget-footer-4')) : ?>
	<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 pb-6 mb-6 border-b border-slate-200">

		<?php if (is_active_sidebar('widget-footer-1')) : ?>
			<div class="space-y-3 text-sm">
				<?php dynamic_sidebar('widget-footer-1'); ?>
			</div>
		<?php endif; ?>

		<?php if (is_active_sidebar('widget-footer-2')) : ?>
			<div class="space-y-3 text-sm">
				<?php dynamic_sidebar('widget-footer-2'); ?>
			</div>
		<?php endif; ?>

		<?php if (is_active_sidebar('widget-footer-3')) : ?>
			<div class="space-y-3 text-sm">
				<?php dynamic_sidebar('widget-footer-3'); ?>
			</div>
		<?php endif; ?>

		<?php if (is_active_sidebar('widget-footer-4')) : ?>
			<div class="space-y-3 text-sm">
				<?php dynamic_sidebar('widget-footer-4'); ?>
			</div>
		<?php endif; ?>

	</div>
<?php endif; ?>
