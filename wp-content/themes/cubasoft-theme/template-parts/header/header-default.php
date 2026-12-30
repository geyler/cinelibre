<?php
/**
 * Full-Width Edge-to-Edge Hero Header (Touches Topbar)
 * - Active on Home, Posts, Series, Películas, Actores, Pages, Categories, Tags, CPT Archives, and Search.
 * - Diagonal Bottom-Left -> Top-Right Dark Scrim + Dark Fallback when no cover.
 * - Displays 2:3 Poster on the right (PC) and right below inside the Hero (Mobile).
 * - Watch Now button resolves URL via JS on click (no raw URL in HTML source) with full SEO semantics.
 */

$hero_bg_url   = '';
$poster_html   = '';
$hero_desc     = '';
$cta_label     = __('Explorar contenido', 'hostinger-affiliate-theme');
$cta_href      = '#ficha-contenido';
$has_watch     = false;
$post_id       = 0;
$is_actor      = is_singular('actor');
$archive_badge = __('Colección', 'hostinger-affiliate-theme');
$archive_title = '';
$archive_count = 0;

if (is_front_page()) {
	$post_id = get_queried_object_id();
	if ($post_id && has_post_thumbnail($post_id)) {
		$thumb_id    = get_post_thumbnail_id($post_id);
		$hero_bg_url = wp_get_attachment_image_url($thumb_id, 'full');
		$poster_html = wp_get_attachment_image($thumb_id, 'thumbnail-center', false, array(
			'class'         => 'w-full h-full object-cover object-top',
			'alt'           => get_bloginfo('name'),
			'loading'       => 'eager',
			'fetchpriority' => 'high',
		));
	} else {
		$latest_media = get_posts(array(
			'post_type'      => array('serie', 'pelicula'),
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'meta_key'       => '_thumbnail_id',
			'no_found_rows'  => true,
		));
		if (!empty($latest_media) && has_post_thumbnail($latest_media[0]->ID)) {
			$thumb_id    = get_post_thumbnail_id($latest_media[0]->ID);
			$hero_bg_url = wp_get_attachment_image_url($thumb_id, 'full');
			$poster_html = wp_get_attachment_image($thumb_id, 'thumbnail-center', false, array(
				'class'         => 'w-full h-full object-cover object-top',
				'alt'           => get_the_title($latest_media[0]->ID),
				'loading'       => 'eager',
				'fetchpriority' => 'high',
			));
		}
	}

	$home_excerpt = ($post_id && has_excerpt($post_id)) ? wp_strip_all_tags(get_the_excerpt($post_id)) : '';
	$hero_desc    = !empty($home_excerpt)
		? $home_excerpt
		: __('Descubre los mejores K-Dramas, C-Dramas, J-Dramas, películas asiáticas y biografías completas de actores online en español.', 'hostinger-affiliate-theme');
	$cta_label    = __('Explorar catálogo', 'hostinger-affiliate-theme');
} elseif (is_singular()) {
	$post_id = get_queried_object_id();
	if (has_post_thumbnail($post_id)) {
		$thumb_id    = get_post_thumbnail_id($post_id);
		$hero_bg_url = wp_get_attachment_image_url($thumb_id, 'full');
		$poster_html = wp_get_attachment_image($thumb_id, 'thumbnail-center', false, array(
			'class'         => 'w-full h-full object-cover object-top',
			'alt'           => get_the_title($post_id),
			'loading'       => 'eager',
			'fetchpriority' => 'high',
		));
	}

	$subtitle = function_exists('orbital_get_option_page') ? orbital_get_option_page('subtitle', false) : false;
	$raw_content = get_post_field('post_content', $post_id);
	$excerpt_raw = has_excerpt($post_id) ? wp_strip_all_tags(get_the_excerpt($post_id)) : '';
	// Ignore legacy key-value dumps accidentally saved as excerpt (e.g. "Nombre artístico: ...")
	if (preg_match('/(Nombre\s+art[ií]stico\s*:|T[ií]tulo\s+original\s*[:|])/iu', $excerpt_raw)) {
		$excerpt_raw = '';
	}

	if (!empty($subtitle)) {
		$hero_desc = wp_strip_all_tags($subtitle);
	} elseif (!empty($excerpt_raw)) {
		$hero_desc = $excerpt_raw;
	} else {
		$synopsis_attrs = function_exists('cinelibre_find_block_attrs') ? cinelibre_find_block_attrs($raw_content, 'orbital/synopsis') : array();
		if (!empty($synopsis_attrs['content'])) {
			$hero_desc = wp_trim_words(wp_strip_all_tags($synopsis_attrs['content']), 28, '...');
		} elseif (function_exists('cinelibre_extract_first_paragraph')) {
			$hero_desc = cinelibre_extract_first_paragraph($raw_content);
		} else {
			$hero_desc = wp_trim_words(wp_strip_all_tags(strip_shortcodes($raw_content)), 26, '...');
		}
	}

	if ($is_actor) {
		$cta_label = __('Ver ficha y filmografía', 'hostinger-affiliate-theme');
	} else {
		$saved_watch = trim((string) get_post_meta($post_id, '_cinelibre_watch_url', true));
		if (empty($saved_watch) && is_single() && function_exists('cinelibre_extract_first_button_url')) {
			$saved_watch = cinelibre_extract_first_button_url(get_post_field('post_content', $post_id));
		}
		$saved_lbl = trim((string) get_post_meta($post_id, '_cinelibre_watch_label', true));

		if (!empty($saved_watch)) {
			$has_watch = true;
			$cta_label = !empty($saved_lbl) ? $saved_lbl : __('Ver ahora', 'hostinger-affiliate-theme');
			wp_enqueue_style('orbital-watch-modal');
			wp_enqueue_script('orbital-watch-modal-js');
		} elseif (is_single()) {
			$cta_label = __('Ver detalles ahora', 'hostinger-affiliate-theme');
		}
	}
} elseif (is_archive()) {
	global $wp_query;
	$archive_count      = isset($wp_query->found_posts) ? (int) $wp_query->found_posts : 0;
	$archive_count_text = '';

	$is_actor_arch   = is_post_type_archive('actor') || is_category('actores');
	$is_serie_arch   = is_post_type_archive('serie') || is_category(array('series', 'k-drama', 'c-drama', 'j-drama'));
	$is_movie_arch   = is_post_type_archive('pelicula') || is_category('peliculas');

	if (is_category()) {
		$archive_badge = __('Categoría', 'hostinger-affiliate-theme');
		$archive_title = single_cat_title('', false);
	} elseif (is_tag()) {
		$archive_badge = __('Etiqueta', 'hostinger-affiliate-theme');
		$archive_title = '#' . single_tag_title('', false);
	} elseif (is_post_type_archive()) {
		$archive_title = post_type_archive_title('', false);
		$archive_badge = __('Catálogo', 'hostinger-affiliate-theme');
	} else {
		$archive_title = wp_strip_all_tags(get_the_archive_title());
	}

	if ($is_actor_arch) {
		$archive_badge      = __('Elenco Asiático', 'hostinger-affiliate-theme');
		$archive_count_text = sprintf(_n('%d actor / actriz', '%d actrices y actores', $archive_count, 'hostinger-affiliate-theme'), $archive_count);
		$cta_label          = __('Ver actores y actrices', 'hostinger-affiliate-theme');
	} elseif ($is_movie_arch) {
		$archive_badge      = __('Cine Asiático', 'hostinger-affiliate-theme');
		$archive_count_text = sprintf(_n('%d película', '%d películas', $archive_count, 'hostinger-affiliate-theme'), $archive_count);
		$cta_label          = __('Ver películas', 'hostinger-affiliate-theme');
	} elseif ($is_serie_arch) {
		$archive_badge      = is_category() ? __('Series', 'hostinger-affiliate-theme') : __('Catálogo de Series', 'hostinger-affiliate-theme');
		$archive_count_text = sprintf(_n('%d serie', '%d series', $archive_count, 'hostinger-affiliate-theme'), $archive_count);
		$cta_label          = __('Ver series', 'hostinger-affiliate-theme');
	} else {
		$archive_count_text = sprintf(_n('%d título', '%d títulos', $archive_count, 'hostinger-affiliate-theme'), $archive_count);
		$cta_label          = __('Ver títulos', 'hostinger-affiliate-theme');
	}

	// Apply custom CPT archive settings (Películas / Series / Actores) if configured
	$custom_arch = array();
	$custom_img_id = 0;
	if (is_post_type_archive(array('pelicula', 'serie', 'actor')) && function_exists('cinelibre_get_archive_setting')) {
		$curr_pt = get_query_var('post_type');
		if (is_array($curr_pt)) {
			$curr_pt = reset($curr_pt);
		}
		if ($curr_pt) {
			$custom_arch = cinelibre_get_archive_setting($curr_pt);
			if (!empty($custom_arch['title'])) {
				$archive_title = $custom_arch['title'];
			}
			if (!empty($custom_arch['badge'])) {
				$archive_badge = $custom_arch['badge'];
			}
			if (!empty($custom_arch['cta_label'])) {
				$cta_label = $custom_arch['cta_label'];
			}
			if (!empty($custom_arch['image_id'])) {
				$custom_img_id = absint($custom_arch['image_id']);
			}
		}
	} elseif (is_category() || is_tag()) {
		$curr_term = get_queried_object();
		if ($curr_term && !is_wp_error($curr_term) && isset($curr_term->term_id)) {
			$custom_img_id = absint(get_term_meta($curr_term->term_id, '_cl_term_hero_image_id', true));
		}
	}

	if ($custom_img_id > 0) {
		$hero_bg_url = wp_get_attachment_image_url($custom_img_id, 'full');
		$poster_html = wp_get_attachment_image($custom_img_id, 'thumbnail-center', false, array(
			'class'         => 'w-full h-full object-cover object-top',
			'alt'           => $archive_title,
			'loading'       => 'eager',
			'fetchpriority' => 'high',
		));
	} elseif (!empty($wp_query->posts)) {
		// Fallback: grab featured image from the first post in the archive for a rich visual Hero
		foreach ($wp_query->posts as $arch_post) {
			if (has_post_thumbnail($arch_post->ID)) {
				$thumb_id    = get_post_thumbnail_id($arch_post->ID);
				$hero_bg_url = wp_get_attachment_image_url($thumb_id, 'full');
				$poster_html = wp_get_attachment_image($thumb_id, 'thumbnail-center', false, array(
					'class'         => 'w-full h-full object-cover object-top',
					'alt'           => $archive_title,
					'loading'       => 'eager',
					'fetchpriority' => 'high',
				));
				break;
			}
		}
	}

	$term_desc = get_the_archive_description();
	if (!empty($custom_arch['description'])) {
		$hero_desc = $custom_arch['description'];
	} elseif (!empty($term_desc)) {
		$hero_desc = wp_trim_words(wp_strip_all_tags($term_desc), 28, '...');
	} elseif ($is_actor_arch) {
		$hero_desc = __('Descubre biografías, fichas personales, edad, curiosidades y filmografía completa de tus actores y actrices favoritos en español.', 'hostinger-affiliate-theme');
	} elseif ($is_movie_arch) {
		$hero_desc = __('Descubre las mejores películas asiáticas online en español con sinopsis, ficha técnica y reparto completo.', 'hostinger-affiliate-theme');
	} elseif ($is_serie_arch) {
		$hero_desc = sprintf(
			__('Explora el catálogo completo de %s online en español con sinopsis, ficha técnica, reparto y episodios.', 'hostinger-affiliate-theme'),
			ltrim($archive_title, '#')
		);
	} else {
		$hero_desc = sprintf(
			__('Explora las mejores series, películas y fichas completas de %s en español.', 'hostinger-affiliate-theme'),
			ltrim($archive_title, '#')
		);
	}
} elseif (is_search()) {
	$hero_desc = sprintf(__('Resultados encontrados en el catálogo para tu búsqueda "%s".', 'hostinger-affiliate-theme'), get_search_query());
	$cta_label = __('Ver resultados', 'hostinger-affiliate-theme');
}

$show_hero = !empty($hero_bg_url);
?>

<header class="cl-site-hero relative w-full border-0 rounded-none overflow-hidden flex items-center text-white <?php echo $show_hero ? 'min-h-[380px] sm:min-h-[430px] bg-slate-950 bg-cover bg-center' : 'cl-hero-no-bg min-h-[260px] sm:min-h-[320px]'; ?>"
	<?php if ($show_hero) : ?> style="background-image: url('<?php echo esc_url($hero_bg_url); ?>');"<?php endif; ?>>

	<!-- Diagonal Bottom-Left to Top-Right Dark Scrim for 100% Legibility -->
	<div class="cl-hero-scrim" aria-hidden="true"></div>

	<div class="relative z-10 w-full max-w-6xl mx-auto px-4 sm:px-6 lg:px-12 xl:px-16 py-10 sm:py-14">
		<div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-8">

			<!-- Left Column: Category, Tags, H1, Short Description, CTA -->
			<div class="flex-1 min-w-0 max-w-2xl space-y-4">

				<?php if (is_front_page()) : ?>
					<?php
					$home_title = $post_id ? get_the_title($post_id) : __('Tu mundo de Series y Películas Asiáticas', 'hostinger-affiliate-theme');
					$home_title = str_replace('Tú mundo', 'Tu mundo', $home_title);
					?>
					<div class="flex flex-wrap items-center gap-2">
						<span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-[#1877F2] text-white">
							<?php esc_html_e('CineLibre · Catálogo Asiático', 'hostinger-affiliate-theme'); ?>
						</span>
					</div>
					<h1 class="font-display text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-tight text-white">
						<?php echo esc_html($home_title); ?>
					</h1>
					<?php if (!empty($hero_desc)) : ?>
						<p class="text-sm sm:text-base text-slate-200 leading-relaxed"><?php echo esc_html($hero_desc); ?></p>
					<?php endif; ?>
					<div class="flex flex-wrap items-center gap-3 pt-1">
						<a href="<?php echo esc_url($cta_href); ?>" class="inline-flex items-center gap-2.5 px-6 py-3 rounded-full bg-[#1877F2] hover:bg-[#166FE5] text-white font-display font-bold text-sm shadow-lg shadow-[#1877F2]/30 transition-all">
							<svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="6 4 20 12 6 20 6 4"></polygon></svg>
							<span><?php echo esc_html($cta_label); ?></span>
						</a>
					</div>

				<?php elseif (is_single()) : ?>
					<?php do_action('orbital_before_single_title'); ?>

					<!-- Category & Tags Row -->
					<div class="flex flex-wrap items-center gap-2">
						<?php if ($is_actor) : ?>
							<span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-purple-500 text-white">
								<?php esc_html_e('Actor / Actriz', 'hostinger-affiliate-theme'); ?>
							</span>
						<?php elseif (get_theme_mod('orbital_posts_show_category', true) && orbital_get_option_page('category', true)) : ?>
							<span class="inline-flex items-center [&>a]:inline-flex [&>a]:items-center [&>a]:px-3 [&>a]:py-1 [&>a]:rounded-full [&>a]:text-xs [&>a]:font-bold [&>a]:uppercase [&>a]:tracking-wider [&>a]:bg-[#1877F2] [&>a]:text-white [&>a]:hover:bg-[#166FE5] [&>a]:transition-colors">
								<?php
								if (function_exists('orbital_the_category_link')) {
									echo orbital_the_category_link();
								} else {
									the_category(' ');
								}
								?>
							</span>
						<?php endif; ?>

						<?php
						$post_tags = get_the_tags();
						if (!empty($post_tags) && !is_wp_error($post_tags)) :
							foreach (array_slice($post_tags, 0, 5) as $tag) : ?>
								<a href="<?php echo esc_url(get_tag_link($tag->term_id)); ?>"
								   class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-white/15 hover:bg-white/25 text-white border border-white/20 backdrop-blur-xs transition-colors">
									#<?php echo esc_html($tag->name); ?>
								</a>
							<?php endforeach;
						endif;
						?>
					</div>

					<?php if (orbital_get_option_page('title')) : ?>
						<?php the_title('<h1 class="font-display text-2xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-tight text-white">', '</h1>'); ?>
					<?php endif; ?>

					<?php if (!empty($hero_desc)) : ?>
						<p class="text-sm sm:text-base text-slate-200 leading-relaxed">
							<?php echo esc_html($hero_desc); ?>
						</p>
					<?php endif; ?>

					<!-- Meta + CTA Row -->
					<div class="flex flex-wrap items-center gap-4 pt-1">
						<?php if ($has_watch && !$is_actor) : ?>
							<button type="button"
							        class="cl-watch-btn inline-flex items-center gap-2.5 px-6 py-3 rounded-full bg-[#1877F2] hover:bg-[#166FE5] text-white font-display font-bold text-sm shadow-lg shadow-[#1877F2]/30 transition-all cursor-pointer"
							        data-watch-post="<?php echo esc_attr($post_id); ?>"
							        data-watch-title="<?php echo esc_attr(get_the_title($post_id)); ?>"
							        aria-label="<?php echo esc_attr(sprintf('%s %s', $cta_label, get_the_title($post_id))); ?>">
								<svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="6 4 20 12 6 20 6 4"></polygon></svg>
								<span><?php echo esc_html($cta_label); ?></span>
							</button>
						<?php else : ?>
							<a href="<?php echo esc_url($cta_href); ?>"
							   class="inline-flex items-center gap-2.5 px-6 py-3 rounded-full bg-[#1877F2] hover:bg-[#166FE5] text-white font-display font-bold text-sm shadow-lg shadow-[#1877F2]/30 transition-all">
								<?php if ($is_actor) : ?>
									<svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
								<?php else : ?>
									<svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="6 4 20 12 6 20 6 4"></polygon></svg>
								<?php endif; ?>
								<span><?php echo esc_html($cta_label); ?></span>
							</a>
						<?php endif; ?>

						<?php if (orbital_get_option_page('meta')) : ?>
							<div class="flex flex-wrap items-center gap-3 text-xs sm:text-sm text-slate-300">
								<?php orbital_posted_on(); ?>
							</div>
						<?php endif; ?>
					</div>

					<?php do_action('orbital_after_single_title'); ?>

				<?php elseif (is_page()) : ?>
					<?php do_action('orbital_before_page_title'); ?>
					<div class="flex flex-wrap items-center gap-2">
						<span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-[#1877F2] text-white">
							<?php esc_html_e('CineLibre', 'hostinger-affiliate-theme'); ?>
						</span>
					</div>
					<?php if (orbital_get_option_page('title')) : ?>
						<?php the_title('<h1 class="font-display text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-tight text-white">', '</h1>'); ?>
					<?php endif; ?>
					<?php if (!empty($hero_desc)) : ?>
						<p class="text-sm sm:text-base text-slate-200 leading-relaxed"><?php echo esc_html($hero_desc); ?></p>
					<?php endif; ?>
					<div class="flex flex-wrap items-center gap-4 pt-1">
						<?php if ($has_watch) : ?>
							<button type="button"
							        class="cl-watch-btn inline-flex items-center gap-2.5 px-6 py-3 rounded-full bg-[#1877F2] hover:bg-[#166FE5] text-white font-display font-bold text-sm shadow-lg shadow-[#1877F2]/30 transition-all cursor-pointer"
							        data-watch-post="<?php echo esc_attr($post_id); ?>"
							        data-watch-title="<?php echo esc_attr(get_the_title($post_id)); ?>">
								<svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="6 4 20 12 6 20 6 4"></polygon></svg>
								<span><?php echo esc_html($cta_label); ?></span>
							</button>
						<?php else : ?>
							<a href="<?php echo esc_url($cta_href); ?>" class="inline-flex items-center gap-2.5 px-6 py-3 rounded-full bg-[#1877F2] hover:bg-[#166FE5] text-white font-display font-bold text-sm shadow-lg shadow-[#1877F2]/30 transition-all">
								<svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/></svg>
								<span><?php echo esc_html($cta_label); ?></span>
							</a>
						<?php endif; ?>
					</div>
					<?php do_action('orbital_after_page_title'); ?>

				<?php elseif (is_archive()) : ?>
					<?php do_action('orbital_before_archive_title'); ?>
					<div class="flex flex-wrap items-center gap-2">
						<span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-[#1877F2] text-white">
							<?php echo esc_html($archive_badge); ?>
						</span>
						<?php if ($archive_count > 0) : ?>
							<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-white/15 text-white border border-white/20 backdrop-blur-xs">
								<?php echo esc_html($archive_count_text); ?>
							</span>
						<?php endif; ?>
					</div>
					<h1 class="font-display text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight leading-tight text-white">
						<?php echo esc_html($archive_title); ?>
					</h1>
					<?php if (!empty($hero_desc)) : ?>
						<p class="text-sm sm:text-base text-slate-200 leading-relaxed"><?php echo esc_html($hero_desc); ?></p>
					<?php endif; ?>
					<div class="pt-1">
						<a href="<?php echo esc_url($cta_href); ?>" class="inline-flex items-center gap-2.5 px-6 py-3 rounded-full bg-[#1877F2] hover:bg-[#166FE5] text-white font-display font-bold text-sm shadow-lg shadow-[#1877F2]/30 transition-all">
							<svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="6 4 20 12 6 20 6 4"></polygon></svg>
							<span><?php echo esc_html($cta_label); ?></span>
						</a>
					</div>
					<?php do_action('orbital_after_archive_title'); ?>

				<?php elseif (is_search()) : ?>
					<span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-[#1877F2] text-white">
						<?php esc_html_e('Búsqueda', 'hostinger-affiliate-theme'); ?>
					</span>
					<h1 class="font-display text-3xl sm:text-4xl font-extrabold tracking-tight text-white">
						<?php printf(esc_html__('Resultados para: "%s"', 'hostinger-affiliate-theme'), esc_html(get_search_query())); ?>
					</h1>
					<?php if (!empty($hero_desc)) : ?>
						<p class="text-sm sm:text-base text-slate-200 leading-relaxed"><?php echo esc_html($hero_desc); ?></p>
					<?php endif; ?>
				<?php endif; ?>
			</div>

			<!-- Right Column (PC) / Full-Width 2:3 Poster inside Hero (Mobile) -->
			<?php if (!empty($poster_html)) : ?>
				<div class="w-full lg:w-auto shrink-0 flex justify-start lg:justify-end">
					<div class="w-full sm:w-1/2 sm:max-w-[50%] lg:w-56 lg:max-w-none aspect-[2/3] rounded-2xl overflow-hidden shadow-2xl ring-2 ring-white/20 bg-slate-900">
						<?php echo $poster_html; ?>
					</div>
				</div>
			<?php endif; ?>

		</div>
	</div>
</header>
