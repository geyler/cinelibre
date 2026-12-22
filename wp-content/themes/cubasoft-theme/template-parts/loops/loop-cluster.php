<?php
$links     = get_query_var('links');
$target    = get_query_var('target');
$nofollow  = ($links === 'nofollow') ? 'nofollow' : '';
$openlink  = ($target === '_blank') ? 'target="_blank"' : '';
$post_cats = get_the_category(get_the_ID());
?>
<article class="entry-item group bg-white border border-slate-200 rounded-xl overflow-hidden flex flex-col hover:border-slate-300 hover:shadow-md transition-all">
	<a href="<?php echo esc_url(get_permalink()); ?>" rel="bookmark <?php echo esc_attr($nofollow); ?>" <?php echo $openlink; ?> class="block aspect-[2/3] w-full overflow-hidden bg-slate-100 no-underline">
		<?php echo orbital_get_post_thumbnail_with_fallback(get_the_ID(), 'thumbnail-center', array('class' => 'lazy w-full h-full object-cover object-top group-hover:scale-105 transition-transform duration-300')); ?>
	</a>

	<div class="p-3 flex-1 flex flex-col">
		<?php $card_title = function_exists('cinelibre_get_card_title') ? cinelibre_get_card_title(get_the_ID()) : get_the_title(); ?>
		<a href="<?php echo esc_url(get_permalink()); ?>" rel="bookmark <?php echo esc_attr($nofollow); ?>" <?php echo $openlink; ?> class="block no-underline">
			<h3 class="cl-card-title font-display text-[13.5px] font-bold text-slate-950 leading-snug truncate m-0" title="<?php echo esc_attr($card_title); ?>">
				<?php echo esc_html($card_title); ?>
			</h3>
		</a>

		<?php if (!empty($post_cats) && !is_wp_error($post_cats)) : ?>
			<div class="flex flex-wrap items-center gap-1 mt-1.5">
				<?php foreach (array_slice($post_cats, 0, 2) as $pcat) : ?>
					<a href="<?php echo esc_url(get_category_link($pcat->term_id)); ?>" class="inline-block px-2 py-0.5 rounded-md bg-slate-100 text-[11px] font-medium text-slate-500 hover:text-slate-900 no-underline truncate max-w-[110px]">
						<?php echo esc_html($pcat->name); ?>
					</a>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<div class="mt-auto pt-3">
			<a href="<?php echo esc_url(get_permalink()); ?>" rel="bookmark <?php echo esc_attr($nofollow); ?>" <?php echo $openlink; ?> class="cl-card-details-btn block w-full text-center py-1.5 px-3 rounded-lg bg-slate-100 text-slate-600 border border-slate-200 text-xs font-semibold no-underline hover:bg-[#1877F2] hover:text-white hover:border-[#1877F2] transition-colors">
				<?php esc_html_e('Detalles', 'hostinger-affiliate-theme'); ?>
			</a>
		</div>
	</div>
</article>
