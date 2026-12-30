<?php
/**
 * YouTube-Style Fixed Topbar + Collapsible Sidebar (Desktop & Mobile)
 * 100% Tailwind CSS utility classes with unique semantic SVG icons per menu/category.
 */
do_action('orbital_before_navbar');

if (!function_exists('cinelibre_sidebar_icon')) {
	function cinelibre_sidebar_icon($label, $index = 0) {
		$key = strtolower(remove_accents((string) $label));

		// Film / Movies
		if (strpos($key, 'pelicul') !== false || strpos($key, 'cine') !== false || strpos($key, 'film') !== false) {
			return '<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="2.18" ry="2.18"/><line x1="7" y1="2" x2="7" y2="22"/><line x1="17" y1="2" x2="17" y2="22"/><line x1="2" y1="12" x2="22" y2="12"/><line x1="2" y1="7" x2="7" y2="7"/><line x1="2" y1="17" x2="7" y2="17"/><line x1="17" y1="17" x2="22" y2="17"/><line x1="17" y1="7" x2="22" y2="7"/></svg>';
		}
		// Series / TV
		if (strpos($key, 'serie') !== false || strpos($key, 'tv') !== false) {
			return '<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="15" rx="2" ry="2"/><polyline points="17 2 12 7 7 2"/></svg>';
		}
		// Estrenos / New / Trending
		if (strpos($key, 'estreno') !== false || strpos($key, 'nuevo') !== false || strpos($key, 'tendenc') !== false) {
			return '<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/></svg>';
		}
		// Recomendaciones / Top
		if (strpos($key, 'recomend') !== false || strpos($key, 'top') !== false || strpos($key, 'mejor') !== false) {
			return '<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>';
		}
		// Actores / Cast
		if (strpos($key, 'actor') !== false || strpos($key, 'reparto') !== false || strpos($key, 'elenco') !== false) {
			return '<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
		}
		// K-drama / Coreanas
		if (strpos($key, 'k-drama') !== false || strpos($key, 'kdrama') !== false) {
			return '<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>';
		}
		// Coreanas
		if (strpos($key, 'corea') !== false) {
			return '<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>';
		}
		// C-Drama / Chinas
		if (strpos($key, 'c-drama') !== false || strpos($key, 'cdrama') !== false || strpos($key, 'china') !== false) {
			return '<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"/></svg>';
		}
		// J-Drama / Japonesas
		if (strpos($key, 'j-drama') !== false || strpos($key, 'jdrama') !== false || strpos($key, 'japon') !== false) {
			return '<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/></svg>';
		}
		// Anime / Animacion
		if (strpos($key, 'anime') !== false || strpos($key, 'animac') !== false) {
			return '<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>';
		}
		// Accion / Aventura
		if (strpos($key, 'accion') !== false || strpos($key, 'aventur') !== false) {
			return '<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="6"/><circle cx="12" cy="12" r="2"/></svg>';
		}
		// Romance / Amor
		if (strpos($key, 'romanc') !== false || strpos($key, 'amor') !== false) {
			return '<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/></svg>';
		}
		// Terror / Suspenso / Misterio
		if (strpos($key, 'terror') !== false || strpos($key, 'suspen') !== false || strpos($key, 'mister') !== false || strpos($key, 'horror') !== false) {
			return '<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>';
		}
		// Comedia
		if (strpos($key, 'comedi') !== false || strpos($key, 'humor') !== false) {
			return '<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M8 14s1.5 2 4 2 4-2 4-2"/><line x1="9" y1="9" x2="9.01" y2="9"/><line x1="15" y1="9" x2="15.01" y2="9"/></svg>';
		}
		// Ciencia Ficcion / Fantasia
		if (strpos($key, 'ficcion') !== false || strpos($key, 'fantas') !== false || strpos($key, 'sci-fi') !== false) {
			return '<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.912 5.813a2 2 0 0 0 1.275 1.275L21 12l-5.813 1.912a2 2 0 0 0-1.275 1.275L12 21l-1.912-5.813a2 2 0 0 0-1.275-1.275L3 12l5.813-1.912a2 2 0 0 0 1.275-1.275L12 3z"/></svg>';
		}
		// Documental / Historia / Noticias
		if (strpos($key, 'documen') !== false || strpos($key, 'histor') !== false || strpos($key, 'notici') !== false) {
			return '<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>';
		}
		// Musical / OST
		if (strpos($key, 'music') !== false || strpos($key, 'ost') !== false) {
			return '<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18V5l12-2v13"/><circle cx="6" cy="18" r="3"/><circle cx="18" cy="16" r="3"/></svg>';
		}
		// Crimen / Policiaco / Thriller
		if (strpos($key, 'crimen') !== false || strpos($key, 'thriller') !== false || strpos($key, 'polic') !== false) {
			return '<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>';
		}

		// 12 Reserve Icons assigned automatically to any new custom category
		$fallbacks = array(
			'<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>',
			'<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>',
			'<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>',
			'<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>',
			'<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/></svg>',
			'<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>',
			'<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polygon points="10 8 16 12 10 16 10 8"/></svg>',
			'<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>',
			'<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 11a9 9 0 0 1 9 9"/><path d="M4 4a16 16 0 0 1 16 16"/><circle cx="5" cy="19" r="1"/></svg>',
			'<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>',
			'<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>',
			'<svg class="w-5 h-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
		);
		$hash = abs(crc32($key)) + (int) $index;
		return $fallbacks[ $hash % count( $fallbacks ) ];
	}
}
?>

<header class="cl-topbar fixed top-0 left-0 right-0 z-50 h-16 bg-white/95 backdrop-blur-md border-b border-slate-200">
	<div class="flex items-center justify-between h-full px-3 sm:px-4 lg:px-5 gap-3">

		<!-- Left: Hamburger + Logo -->
		<div class="flex items-center gap-2 sm:gap-3 shrink-0">
			<button id="cl-sidebar-toggle"
			        type="button"
			        class="inline-flex items-center justify-center w-10 h-10 rounded-full text-slate-700 hover:bg-slate-100 active:bg-slate-200 transition-colors cursor-pointer"
			        aria-label="<?php esc_attr_e('Mostrar u ocultar menú', 'hostinger-affiliate-theme'); ?>"
			        aria-expanded="true"
			        aria-controls="cl-sidebar">
				<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<line x1="3" y1="6" x2="21" y2="6"></line>
					<line x1="3" y1="12" x2="21" y2="12"></line>
					<line x1="3" y1="18" x2="21" y2="18"></line>
				</svg>
			</button>

			<div class="site-logo flex items-center [&_img]:h-8 [&_img]:w-auto [&_img]:block">
				<?php if (has_custom_logo()) : ?>
					<?php orbital_the_custom_logo(); ?>
				<?php else : ?>
					<a href="<?php echo esc_url(home_url('/')); ?>" class="font-display text-xl font-extrabold tracking-tight text-slate-900 no-underline flex items-center gap-1.5">
						<span class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-[#1877F2] text-white text-xs">▶</span>
						<span><?php bloginfo('name'); ?></span>
					</a>
				<?php endif; ?>
			</div>
		</div>

		<!-- Center: YouTube-Style Pill Search Bar (Desktop/Tablet) -->
		<form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" class="hidden md:flex items-center flex-1 max-w-xl mx-2">
			<div class="flex items-center w-full h-10 rounded-full border border-slate-300 bg-slate-50 focus-within:bg-white focus-within:border-[#1877F2] focus-within:ring-2 focus-within:ring-[#1877F2]/20 overflow-hidden transition-all">
				<input type="search"
				       name="s"
				       value="<?php echo esc_attr(get_search_query()); ?>"
				       placeholder="<?php esc_attr_e('Buscar películas, series, actores...', 'hostinger-affiliate-theme'); ?>"
				       aria-label="<?php esc_attr_e('Buscar', 'hostinger-affiliate-theme'); ?>"
				       class="flex-1 min-w-0 h-full px-4 text-sm text-slate-900 bg-transparent border-0 focus:outline-none placeholder:text-slate-400" />
				<button type="submit"
				        aria-label="<?php esc_attr_e('Buscar', 'hostinger-affiliate-theme'); ?>"
				        class="h-full px-4 bg-slate-100 hover:bg-slate-200 text-slate-600 hover:text-slate-900 border-l border-slate-300 inline-flex items-center justify-center shrink-0 transition-colors cursor-pointer">
					<svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<circle cx="11" cy="11" r="8"></circle>
						<line x1="21" y1="21" x2="16.65" y2="16.65"></line>
					</svg>
				</button>
			</div>
		</form>

		<!-- Right: Mobile Search Toggle & Quick Catalog CTA -->
		<div class="flex items-center gap-2 shrink-0">
			<button id="cl-mobile-search-toggle"
			        type="button"
			        class="md:hidden inline-flex items-center justify-center w-10 h-10 rounded-full text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer"
			        aria-label="<?php esc_attr_e('Buscar', 'hostinger-affiliate-theme'); ?>">
				<svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
					<circle cx="11" cy="11" r="8"></circle>
					<line x1="21" y1="21" x2="16.65" y2="16.65"></line>
				</svg>
			</button>

			<a href="<?php echo esc_url(home_url('/estrenos/')); ?>" class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-[#E7F3FF] text-[#1877F2] border border-[#BBD6FE] hover:bg-[#1877F2] hover:text-white hover:border-[#1877F2] transition-colors no-underline">
				<svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5z"/></svg>
				<span><?php esc_html_e('Estrenos', 'hostinger-affiliate-theme'); ?></span>
			</a>
		</div>
	</div>

	<!-- Mobile Expandable Search Bar -->
	<div id="cl-mobile-search-bar" class="hidden md:hidden px-3 py-2.5 bg-white border-b border-slate-200 shadow-sm">
		<form role="search" method="get" action="<?php echo esc_url(home_url('/')); ?>" class="flex items-center w-full h-10 rounded-full border border-slate-300 bg-slate-50 overflow-hidden">
			<input type="search"
			       name="s"
			       value="<?php echo esc_attr(get_search_query()); ?>"
			       placeholder="<?php esc_attr_e('Buscar películas, series...', 'hostinger-affiliate-theme'); ?>"
			       class="flex-1 min-w-0 h-full px-4 text-sm text-slate-900 bg-transparent border-0 focus:outline-none" />
			<button type="submit" class="h-full px-4 bg-slate-100 text-slate-700 border-l border-slate-300 inline-flex items-center justify-center shrink-0">
				<svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
			</button>
		</form>
	</div>
</header>

<!-- Mobile Backdrop -->
<div id="cl-sidebar-backdrop" class="hidden fixed inset-0 bg-slate-900/40 backdrop-blur-[2px] z-40 lg:hidden"></div>

<!-- YouTube-Style Collapsible Left Sidebar -->
<aside id="cl-sidebar"
       class="fixed top-16 left-0 bottom-0 z-40 w-60 bg-white border-r border-slate-200 overflow-y-auto transition-all duration-200"
       aria-label="<?php esc_attr_e('Menú lateral', 'hostinger-affiliate-theme'); ?>">

	<nav class="p-2.5 space-y-1" role="navigation">
		<?php if (is_user_logged_in() && current_user_can('edit_posts')) :
			$cl_edit_url   = '';
			$cl_edit_label = '';

			if (is_singular()) {
				$cl_obj_id = get_queried_object_id();
				$cl_edit_url = get_edit_post_link($cl_obj_id);
				$cl_pt = get_post_type($cl_obj_id);
				$cl_pt_labels = array(
					'pelicula' => 'Editar película',
					'serie'    => 'Editar serie',
					'actor'    => 'Editar actor',
					'page'     => 'Editar página',
					'post'     => 'Editar entrada',
				);
				if (isset($cl_pt_labels[$cl_pt])) {
					$cl_edit_label = $cl_pt_labels[$cl_pt];
				} else {
					$cl_pt_obj = get_post_type_object($cl_pt);
					$cl_edit_label = ($cl_pt_obj && !empty($cl_pt_obj->labels->singular_name))
						? 'Editar ' . mb_strtolower($cl_pt_obj->labels->singular_name, 'UTF-8')
						: 'Editar contenido';
				}
			} elseif (is_category() || is_tag() || is_tax()) {
				$cl_term = get_queried_object();
				if ($cl_term && !is_wp_error($cl_term) && isset($cl_term->term_id, $cl_term->taxonomy)) {
					$cl_edit_url = get_edit_term_link($cl_term->term_id, $cl_term->taxonomy);
					if ($cl_term->taxonomy === 'category') {
						$cl_edit_label = 'Editar categoría';
					} elseif ($cl_term->taxonomy === 'post_tag') {
						$cl_edit_label = 'Editar etiqueta';
					} else {
						$cl_tax_obj = get_taxonomy($cl_term->taxonomy);
						$cl_edit_label = ($cl_tax_obj && !empty($cl_tax_obj->labels->singular_name))
							? 'Editar ' . mb_strtolower($cl_tax_obj->labels->singular_name, 'UTF-8')
							: 'Editar término';
					}
				}
			} elseif (is_post_type_archive()) {
				$cl_pt = get_query_var('post_type');
				if (is_array($cl_pt)) {
					$cl_pt = reset($cl_pt);
				}
				if ($cl_pt) {
					$cl_edit_url = function_exists('cinelibre_get_archive_edit_url')
						? cinelibre_get_archive_edit_url($cl_pt)
						: admin_url('edit.php?post_type=' . rawurlencode($cl_pt));
					$cl_arc_labels = array(
						'pelicula' => 'Editar catálogo de películas',
						'serie'    => 'Editar catálogo de series',
						'actor'    => 'Editar catálogo de actores',
					);
					if (isset($cl_arc_labels[$cl_pt])) {
						$cl_edit_label = $cl_arc_labels[$cl_pt];
					} else {
						$cl_pt_obj = get_post_type_object($cl_pt);
						$cl_edit_label = ($cl_pt_obj && !empty($cl_pt_obj->labels->name))
							? 'Editar ' . mb_strtolower($cl_pt_obj->labels->name, 'UTF-8')
							: 'Editar listado';
					}
				}
			} elseif (is_home()) {
				$cl_posts_page = (int) get_option('page_for_posts');
				if ($cl_posts_page > 0 && get_edit_post_link($cl_posts_page)) {
					$cl_edit_url   = get_edit_post_link($cl_posts_page);
					$cl_edit_label = 'Editar página';
				} else {
					$cl_edit_url   = admin_url('edit.php');
					$cl_edit_label = 'Gestionar entradas';
				}
			} elseif (is_author()) {
				$cl_edit_url   = get_edit_user_link(get_queried_object_id());
				$cl_edit_label = 'Editar autor';
			}
		?>
			<!-- Mobile Admin Shortcuts (replaces WP Admin Bar on mobile) -->
			<div class="md:hidden pb-2 mb-2 border-b border-slate-200 flex flex-col gap-1.5">
				<a href="<?php echo esc_url(admin_url()); ?>"
				   class="w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-xl bg-[#1877F2] hover:bg-[#166FE5] text-white text-xs font-bold no-underline transition-colors">
					<svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
					<span><?php esc_html_e('Ir al Admin', 'hostinger-affiliate-theme'); ?></span>
				</a>
				<?php if (!empty($cl_edit_url) && !is_wp_error($cl_edit_url)) : ?>
					<a href="<?php echo esc_url($cl_edit_url); ?>"
					   class="w-full inline-flex items-center justify-center gap-2 px-3 py-2 rounded-xl bg-[#E7F3FF] hover:bg-[#1877F2] text-[#1877F2] hover:text-white border border-[#BBD6FE] text-xs font-bold no-underline transition-colors">
						<svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
						<span><?php echo esc_html($cl_edit_label); ?></span>
					</a>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<!-- Home Link -->
		<a href="<?php echo esc_url(home_url('/')); ?>"
		   title="<?php esc_attr_e('Inicio', 'hostinger-affiliate-theme'); ?>"
		   class="cl-nav-item flex items-center gap-3.5 px-3 py-2.5 rounded-xl text-sm transition-colors <?php echo is_front_page() ? 'bg-slate-100 text-slate-900 font-semibold' : 'text-slate-700 font-medium hover:bg-slate-100'; ?>">
			<svg class="w-5 h-5 shrink-0 text-slate-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
			<span class="cl-nav-label truncate"><?php esc_html_e('Inicio', 'hostinger-affiliate-theme'); ?></span>
		</a>

		<?php
		if (has_nav_menu('primary')) {
			$locations = get_nav_menu_locations();
			$menu_id   = isset($locations['primary']) ? $locations['primary'] : 0;
			$items     = $menu_id ? wp_get_nav_menu_items($menu_id) : array();

			if (!empty($items)) {
				$children_by_parent = array();
				$top_items          = array();
				foreach ($items as $item) {
					if ((int) $item->menu_item_parent === 0) {
						$top_items[] = $item;
					} else {
						$children_by_parent[(int) $item->menu_item_parent][] = $item;
					}
				}

				echo '<ul class="space-y-0.5">';
				foreach ($top_items as $idx => $top) {
					$has_children = !empty($children_by_parent[$top->ID]);
					$is_active    = (get_permalink() === $top->url);
					echo '<li class="cl-sidebar-li">';
					echo '<div class="flex items-center justify-between rounded-xl hover:bg-slate-100 transition-colors ' . ($is_active ? 'bg-slate-100 font-semibold' : '') . '">';
					echo '<a href="' . esc_url($top->url) . '" title="' . esc_attr($top->title) . '" class="cl-nav-item flex items-center gap-3.5 px-3 py-2.5 flex-1 min-w-0 text-sm font-medium text-slate-700 hover:text-slate-900">';
					echo cinelibre_sidebar_icon($top->title, $idx);
					echo '<span class="cl-nav-label truncate">' . esc_html($top->title) . '</span>';
					echo '</a>';
					if ($has_children) {
						echo '<button type="button" class="cl-submenu-toggle cl-nav-label inline-flex items-center justify-center w-8 h-8 mr-1 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-200/70 cursor-pointer transition-colors" aria-label="Submenú">▾</button>';
					}
					echo '</div>';

					if ($has_children) {
						echo '<ul class="cl-sidebar-submenu pl-9 pr-2 py-1 space-y-0.5">';
						foreach ($children_by_parent[$top->ID] as $child) {
							echo '<li><a href="' . esc_url($child->url) . '" class="block px-3 py-1.5 rounded-lg text-xs font-medium text-slate-600 hover:text-slate-900 hover:bg-slate-100 truncate">' . esc_html($child->title) . '</a></li>';
						}
						echo '</ul>';
					}
					echo '</li>';
				}
				echo '</ul>';
			}
		}
		?>

		<!-- Categories Section -->
		<div class="pt-3 mt-3 border-t border-slate-200">
			<div class="cl-sidebar-divider-label px-3 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
				<?php esc_html_e('Categorías', 'hostinger-affiliate-theme'); ?>
			</div>
			<?php
			$cats = get_categories(array(
				'orderby'    => 'count',
				'order'      => 'DESC',
				'number'     => 10,
				'hide_empty' => true,
			));
			foreach ($cats as $c_idx => $cat) : ?>
				<a href="<?php echo esc_url(get_category_link($cat->term_id)); ?>"
				   title="<?php echo esc_attr($cat->name); ?>"
				   class="cl-nav-item flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-sm text-slate-700 hover:bg-slate-100 hover:text-slate-900 transition-colors">
					<span class="flex items-center gap-3.5 min-w-0">
						<?php echo cinelibre_sidebar_icon($cat->name, $c_idx + 2); ?>
						<span class="cl-nav-label truncate"><?php echo esc_html($cat->name); ?></span>
					</span>
					<span class="cl-nav-label text-xs text-slate-400 tabular-nums"><?php echo (int) $cat->count; ?></span>
				</a>
			<?php endforeach; ?>
		</div>
	</nav>
</aside>

<?php
do_action('orbital_after_navbar');
