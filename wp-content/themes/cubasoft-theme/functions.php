<?php

/**
 * Orbital functions and definitions
 *
 * Eventually, some of the functionality here could be replaced by core features.
 *
 * @package WordPress
 * @subpackage Orbital
 * @since 1.0
 */

if ( file_exists( $autoloadFile = __DIR__ . '/vendor/autoload.php' ) ) {
	require_once $autoloadFile;
}

/**
 * Define theme version
 */

if ( ! defined( 'THEME_VERSION' ) ) {
	define( 'THEME_VERSION', wp_get_theme()->get( 'Version' ) );
}
/**
 * Define theme updater URI - Telemetry/Updater disabled
 */


/*
 * Compability System
 */

if (version_compare($GLOBALS['wp_version'], '4.7', '<')) {
    require get_template_directory() . '/inc/back-compat.php';
    return;
}

/*
 * Theme Setup
 */

if (!function_exists('orbital_setup')) :

    function orbital_setup() {

        $domain  = 'hostinger-affiliate-theme';
        $locale  = apply_filters( 'theme_locale', determine_locale(), $domain );
        $mo_file = $domain . '-' . $locale . '.mo';
        $path    = get_template_directory() . '/languages/' . $mo_file;
        load_textdomain( $domain, $path, $locale );

        add_theme_support('automatic-feed-links');
        add_theme_support('title-tag');
        add_theme_support('post-thumbnails');
        add_theme_support('align-wide');
        add_theme_support('editor-styles');
        add_theme_support('wp-block-styles');
        add_theme_support('responsive-embeds');
        add_editor_style('assets/css/editor-style.css');
        add_theme_support('customize-selective-refresh-widgets');
        register_nav_menus(array(
            'primary'      => esc_html__('Primary Menu', 'hostinger-affiliate-theme'),
            'footer-legal' => esc_html__('Footer: Menú Legal', 'hostinger-affiliate-theme'),
        ));

        add_theme_support('html5', array(
            'search-form',
            'comment-form',
            'comment-list',
            'gallery',
            'caption',
        ));

        add_theme_support('custom-logo', array(
            'height' => 90,
            'width' => 450,
            'flex-height' => true,
            'flex-width' => true,
        ));

        add_theme_support('post-formats', array(
            'aside',
            'image',
            'video',
            'quote',
            'link',
            'gallery',
            'audio',
        ));

        $defaults = array(
            'default-image' => '',
            'width' => 1920,
            'height' => 400,
            'flex-height' => true,
            'flex-width' => true,
            'uploads' => true,
            'random-default' => false,
            'header-text' => true,
        );

        add_theme_support('custom-header', $defaults);
        add_theme_support('custom-background');
        add_theme_support('wc-product-gallery-zoom');
        add_theme_support('wc-product-gallery-lightbox');
        add_theme_support('wc-product-gallery-slider');


        add_image_size(
                'thumbnail-center',
                360,
                540,
                array('center', 'top')
        );

        add_theme_support('starter-content', array(
            'widgets' => array(
                'posts' => array(
                    'recent-posts-orbital' => array('recent-posts-orbital', array(
                            'title' => esc_html__('Lasts Posts', 'hostinger-affiliate-theme'),
                            'thumbnail' => true,
                        )),
                ),
            ),
        ));
    }

endif;
add_action('after_setup_theme', 'orbital_setup');


/*
 * Content Width Definition
 */

if (!function_exists('orbital_content_width')) :

    function orbital_content_width() {

        if (orbital_customize_option('orbital_layout_container')) {
            $container = orbital_customize_option('orbital_layout_container') * 16;
        } else {
            $container = 768;
        }

        $GLOBALS['content_width'] = apply_filters('orbital_content_width', $container);
    }

endif;
add_action('after_setup_theme', 'orbital_content_width', 0);


/*
 * Widget Area Register
 */

if (!function_exists('orbital_widgets_init')) :

    function orbital_widgets_init() {
        register_sidebar(array(
            'name' => esc_html__('Posts Sidebar', 'hostinger-affiliate-theme'),
            'id' => 'posts',
            'description' => esc_html__('Add widgets here.', 'hostinger-affiliate-theme'),
            'before_widget' => '<section id="%1$s" class="widget %2$s">',
            'after_widget' => '</section>',
            'before_title' => '<h4 class="widget-title n-m-t">',
            'after_title' => '</h4>',
        ));
        register_sidebar(array(
            'name' => esc_html__('Pages Sidebar', 'hostinger-affiliate-theme'),
            'id' => 'pages',
            'description' => esc_html__('Add widgets here.', 'hostinger-affiliate-theme'),
            'before_widget' => '<section id="%1$s" class="widget %2$s">',
            'after_widget' => '</section>',
            'before_title' => '<h4 class="widget-title n-m-t">',
            'after_title' => '</h4>',
        ));

        register_sidebar(array(
            'name' => esc_html__('Pillar Pages Sidebar', 'hostinger-affiliate-theme'),
            'id' => 'pilar',
            'description' => esc_html__('Add widgets here.', 'hostinger-affiliate-theme'),
            'before_widget' => '<section id="%1$s" class="widget %2$s">',
            'after_widget' => '</section>',
            'before_title' => '<h4 class="widget-title n-m-t">',
            'after_title' => '</h4>',
        ));

        register_sidebar(array(
            'name' => esc_html__('Page Home Sidebar', 'hostinger-affiliate-theme'),
            'id' => 'page-home',
            'description' => esc_html__('Add widgets here.', 'hostinger-affiliate-theme'),
            'before_widget' => '<section id="%1$s" class="widget %2$s">',
            'after_widget' => '</section>',
            'before_title' => '<h4 class="widget-title n-m-t">',
            'after_title' => '</h4>',
        ));
        register_sidebar(array(
            'name' => esc_html__('No advertisement Sidebar', 'hostinger-affiliate-theme'),
            'id' => 'no-ads',
            'description' => esc_html__('Add widgets here.', 'hostinger-affiliate-theme'),
            'before_widget' => '<section id="%1$s" class="widget %2$s">',
            'after_widget' => '</section>',
            'before_title' => '<h4 class="widget-title n-m-t">',
            'after_title' => '</h4>',
        ));
        register_sidebar(array(
            'name' => esc_html__('Archives Sidebar', 'hostinger-affiliate-theme'),
            'id' => 'archives',
            'description' => esc_html__('Add widgets here.', 'hostinger-affiliate-theme'),
            'before_widget' => '<section id="%1$s" class="widget %2$s">',
            'after_widget' => '</section>',
            'before_title' => '<h4 class="widget-title n-m-t">',
            'after_title' => '</h4>',
        ));
        register_sidebar(array(
            'name' => esc_html__('Footer Widget Area 1', 'hostinger-affiliate-theme'),
            'id' => 'widget-footer-1',
            'description' => esc_html__('Add widgets here.', 'hostinger-affiliate-theme'),
            'before_widget' => '<section id="%1$s" class="widget %2$s">',
            'after_widget' => '</section>',
            'before_title' => '<h4 class="widget-title n-m-t">',
            'after_title' => '</h4>',
        ));
        register_sidebar(array(
            'name' => esc_html__('Footer Widget Area 2', 'hostinger-affiliate-theme'),
            'id' => 'widget-footer-2',
            'description' => esc_html__('Add widgets here.', 'hostinger-affiliate-theme'),
            'before_widget' => '<section id="%1$s" class="widget %2$s">',
            'after_widget' => '</section>',
            'before_title' => '<h4 class="widget-title n-m-t">',
            'after_title' => '</h4>',
        ));
        register_sidebar(array(
            'name' => esc_html__('Footer Widget Area 3', 'hostinger-affiliate-theme'),
            'id' => 'widget-footer-3',
            'description' => esc_html__('Add widgets here.', 'hostinger-affiliate-theme'),
            'before_widget' => '<section id="%1$s" class="widget %2$s">',
            'after_widget' => '</section>',
            'before_title' => '<h4 class="widget-title n-m-t">',
            'after_title' => '</h4>',
        ));
        register_sidebar(array(
            'name' => esc_html__('Footer Widget Area 4', 'hostinger-affiliate-theme'),
            'id' => 'widget-footer-4',
            'description' => esc_html__('Add widgets here.', 'hostinger-affiliate-theme'),
            'before_widget' => '<section id="%1$s" class="widget %2$s">',
            'after_widget' => '</section>',
            'before_title' => '<h4 class="widget-title n-m-t">',
            'after_title' => '</h4>',
        ));

        register_sidebar(array(
            'name' => esc_html__('Content 404', 'hostinger-affiliate-theme'),
            'id' => 'sidebar-404',
            'description' => esc_html__('Add widgets here.', 'hostinger-affiliate-theme'),
            'before_widget' => '<section id="%1$s" class="widget %2$s">',
            'after_widget' => '</section>',
            'before_title' => '<h4 class="widget-title n-m-t">',
            'after_title' => '</h4>',
        ));

        register_sidebar(array(
            'name' => esc_html__('Shop Sidebar', 'hostinger-affiliate-theme'),
            'id' => 'shop',
            'description' => esc_html__('Add widgets here.', 'hostinger-affiliate-theme'),
            'before_widget' => '<section id="%1$s" class="widget %2$s">',
            'after_widget' => '</section>',
            'before_title' => '<h4 class="widget-title n-m-t">',
            'after_title' => '</h4>',
        ));
    }

endif;
add_action('widgets_init', 'orbital_widgets_init');


/*
 * URL Fonts Register
 */

if (!function_exists('orbital_fonts_url')) :

    function orbital_fonts_url() {
        $fonts_url = '';
        $fonts = array();
        $subsets = 'latin,latin-ext';

        if (orbital_customize_option('orbital_typo_headings')) {
            $fonts[] = orbital_customize_option('orbital_typo_headings');
        }
        if (orbital_customize_option('orbital_typo_body')) {
            $fonts[] = orbital_customize_option('orbital_typo_body');
        }
        if (orbital_customize_option('orbital_typo_logo')) {
            $fonts[] = orbital_customize_option('orbital_typo_logo');
        }
        if ($fonts) {
            $fonts_url = add_query_arg(array(
                'family' => urlencode(implode('|', $fonts)),
                'subset' => urlencode($subsets),
                'display' => 'swap'
                    ), 'https://fonts.googleapis.com/css');

            //md5 downaloded file (function download_url wp
            /*
              $tmp_filename = download_url('https://pagespeed.ninja/api/getcss?' . http_build_query($data), 60);
              if (is_string($tmp_filename)) {
              $css = @file_get_contents($tmp_filename);
              @unlink($tmp_filename);
              return $css;
              }
              return '';
             */
        }
        return $fonts_url;
    }

endif;


/*
 * URL Fonts Register
 */

if (!function_exists('orbital_scripts')) :

    function orbital_scripts() {

        // Google Fonts (Inter + Outfit)
        wp_enqueue_style(
            'cinelibre-google-fonts',
            'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@500;600;700;800&display=swap',
            array(),
            null
        );

        // Tailwind CSS (Full Preflight + Custom Font Families)
        wp_enqueue_script('cinelibre-tailwind', 'https://cdn.tailwindcss.com', array(), null, false);
        wp_add_inline_script(
            'cinelibre-tailwind',
            "tailwind.config = { theme: { extend: { fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'], display: ['Outfit', 'Inter', 'sans-serif'] } } } };",
            'after'
        );

        // Universal Skeleton Loading UI/UX (Shimmer + Progress Bar + Progressive Image Reveal)
        wp_enqueue_style(
            'cinelibre-skeleton',
            get_template_directory_uri() . '/assets/css/skeleton.css',
            array(),
            filemtime(get_template_directory() . '/assets/css/skeleton.css')
        );
        wp_enqueue_script(
            'cinelibre-skeleton-js',
            get_template_directory_uri() . '/assets/js/skeleton.js',
            array(),
            filemtime(get_template_directory() . '/assets/js/skeleton.js'),
            true
        );

        // Minimal Tailwind companion CSS (Gutenberg prose, WP pagination & sidebar state)
        wp_enqueue_style(
            'cinelibre-tailwind-theme',
            get_template_directory_uri() . '/assets/css/tailwind-theme.css',
            array(),
            filemtime(get_template_directory() . '/assets/css/tailwind-theme.css')
        );

        // Modern 2:3 Gallery Grid (4 PC / 3 Tablet / 2 Mobile) & Clickable Lightbox
        wp_enqueue_style(
            'cinelibre-gallery-lightbox',
            get_template_directory_uri() . '/assets/css/gallery-lightbox.css',
            array(),
            filemtime(get_template_directory() . '/assets/css/gallery-lightbox.css')
        );
        wp_enqueue_script(
            'cinelibre-gallery-lightbox-js',
            get_template_directory_uri() . '/assets/js/gallery-lightbox.js',
            array(),
            filemtime(get_template_directory() . '/assets/js/gallery-lightbox.js'),
            true
        );

        // YouTube-style Collapsible Sidebar Navigation JS
        wp_enqueue_script(
            'cinelibre-yt-nav',
            get_template_directory_uri() . '/assets/js/yt-nav.js',
            array(),
            filemtime(get_template_directory() . '/assets/js/yt-nav.js'),
            true
        );

        if (orbital_check_woocommerce()) {
            wp_enqueue_style('orbital-woocommerce', get_template_directory_uri() . '/assets/css/woocommerce.min.css', array(), THEME_VERSION);
        }

        if (orbital_customize_option('orbital_gdpr_general_active')) {
            wp_enqueue_script('orbital-gdpr-js', get_template_directory_uri() . '/assets/js/gdpr.min.js', array(), THEME_VERSION, false);
        }

        wp_enqueue_script('orbital-social', get_template_directory_uri() . '/assets/js/social.min.js', false, THEME_VERSION, true);

        if (is_singular() && comments_open() && get_option('thread_comments')) {
            wp_enqueue_script('comment-reply');
        }
    }

endif;
add_action('wp_enqueue_scripts', 'orbital_scripts');

/** ADDED TAG rel=preload in fonts * */
if (!function_exists('orbital_add_preload_tag_fonts')) :

    function orbital_add_preload_tag_fonts($html, $handle) {
        if (strpos($handle, 'orbital-font') !== false) {
            $preload = str_replace("rel='stylesheet'",
                    " rel='preload' as='style'  ", $html);
            $style = $html;
            return $preload . $style;
        }
        return $html;
    }

endif;
add_filter('style_loader_tag', 'orbital_add_preload_tag_fonts', 10, 2);


/*
 * Add Extra Funcionality
 */
require get_template_directory() . '/inc/orbital-minifier.php';
require get_template_directory() . '/inc/template-tags.php';
require get_template_directory() . '/inc/extras.php';
require get_template_directory() . '/inc/meta-box.php';
require get_template_directory() . '/inc/actions.php';
require get_template_directory() . '/inc/jetpack.php';
require get_template_directory() . '/inc/shortcodes.php';
require get_template_directory() . '/inc/wpgallery.php';
require get_template_directory() . '/inc/widgets.php';
require get_template_directory() . '/inc/woocommerce-filters.php';
require get_template_directory() . '/inc/woocommerce-tags.php';
require get_template_directory() . '/inc/comments-walker.php';
require get_template_directory() . '/inc/json-ld.php';
require get_template_directory() . '/inc/seo-suite.php';
require get_template_directory() . '/inc/seo-ai.php';
require get_template_directory() . '/inc/media-webp.php';
require get_template_directory() . '/inc/custom-post-types.php';
require get_template_directory() . '/inc/watch-resolver.php';
require get_template_directory() . '/inc/legacy-migrator.php';
require get_template_directory() . '/inc/customizer.php';
// Disable legacy Orbital inline CSS that overrides Tailwind widths/header colors
remove_action('wp_head', 'orbital_customize_css');
remove_action('wp_head', 'orbital_fonts_head');
require get_template_directory() . '/inc/advertisment.php';
require get_template_directory() . '/inc/social.php';
require get_template_directory() . '/inc/toc.php';


if (orbital_customize_option('orbital_performance_lazy_load')) {
    require get_template_directory() . '/inc/lazy-load.php';
}

if (!function_exists('orbital_gutenberg_initialize')) {
    require get_template_directory() . '/inc/gutenberg/gutenberg.php';
}

if (orbital_customize_option('orbital_quicklink_active')) {
    require get_template_directory() . '/inc/quicklink.php';
}


/*
 * Editor Style Register (Gutenberg + Classic)
 */

if (!function_exists('orbital_theme_add_editor_styles')) :

    function orbital_theme_add_editor_styles() {
        add_editor_style('assets/css/editor-style.css');
    }

endif;
add_action('admin_init', 'orbital_theme_add_editor_styles');

if (!function_exists('cinelibre_enqueue_block_editor_assets')) :

    function cinelibre_enqueue_block_editor_assets() {
        wp_enqueue_style(
            'cinelibre-editor-fonts',
            'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap',
            array(),
            THEME_VERSION
        );
    }

endif;
add_action('enqueue_block_editor_assets', 'cinelibre_enqueue_block_editor_assets');


/*
 * Orbital Get Template Part
 */

if (!function_exists('orbital_get_template_part')) :

    function orbital_get_template_part($slug, $extension = 'php') {
        do_action("get_template_part_{$slug}", $slug);
        $templates = array();
        $templates[] = "{$slug}.{$extension}";
        locate_template($templates, true, false);
    }
endif;

function hasAttribute($attribute, $array){

    foreach ( $array as $element ) {
        if ( $attribute == $element->$attribute ) {
            return true;
        }
    }

    return false;
}

/*
 * Orbital Menu
 */
require get_template_directory() . '/inc/menu-functions.php';
require get_template_directory() . '/inc/class-orbital-menu-walker.php';

add_action('admin_footer', 'add_custom_script_to_footer');

function add_custom_script_to_footer() {
	?>
	<script>
		jQuery(document).ready(function($) {
			$('#option-page').addClass('closed');
		});
	</script>
	<?php
}










// 1. Agregar la nueva columna al listado de entradas y páginas
add_filter('manage_posts_columns', 'agregar_columna_imagen_destacada');
add_filter('manage_pages_columns', 'agregar_columna_imagen_destacada');

function agregar_columna_imagen_destacada($columns) {
    // Inserta la columna 'imagen_destacada' justo después de la casilla de verificación (cb)
    $nuevas_columnas = array();
    foreach($columns as $key => $title) {
        if ($key == 'title') {
            $nuevas_columnas['imagen_destacada'] = 'Imagen'; // Título de la columna
        }
        $nuevas_columnas[$key] = $title;
    }
    return $nuevas_columnas;
}

// 2. Mostrar la miniatura de la imagen destacada en la columna
add_action('manage_posts_custom_column', 'mostrar_imagen_destacada_columna', 10, 2);
add_action('manage_pages_custom_column', 'mostrar_imagen_destacada_columna', 10, 2);

function mostrar_imagen_destacada_columna($column_name, $post_id) {
    if ($column_name === 'imagen_destacada') {
        if (has_post_thumbnail($post_id)) {
            echo get_the_post_thumbnail($post_id, 'thumbnail-center', array(
                'style' => 'width:56px;height:84px;object-fit:cover;object-position:top center;border-radius:6px;display:block;box-shadow:0 1px 4px rgba(0,0,0,0.15);'
            ));
        } else {
            echo '—';
        }
    }
}

add_action('admin_head', function () {
    echo '<style>.wp-list-table .column-imagen_destacada { width: 72px; }</style>';
});

// 3. Ajustar el ancho de la columna con CSS para que no ocupe demasiado espacio
add_action('admin_head', 'estilo_columna_imagen_destacada');

function estilo_columna_imagen_destacada() {
    echo '<style>
        .column-imagen_destacada { width: 70px; text-align: center; }
        .column-imagen_destacada img { max-width: 100%; height: auto; border-radius: 4px; object-fit: cover; }
    </style>';
}





add_action('template_redirect', 'silo_category_to_page_redirect');
function silo_category_to_page_redirect() {
    // Comprobamos que estamos en una página de archivo de categoría
    if (is_category()) {
        $category = get_queried_object();
        
        // Buscamos la página que tenga exactamente el mismo slug (name)
        $pages = get_posts(array(
            'name'           => $category->slug,
            'post_type'      => 'page',
            'post_status'    => 'publish',
            'posts_per_page' => 1
        ));

        // Si la página existe, extraemos su URL y redirigimos
        if ($pages) {
            $page_url = get_permalink($pages[0]->ID);
            wp_safe_redirect($page_url, 301);
            exit;
        }
    }
}

/**
 * Get post thumbnail with clean local SVG placeholder fallback
 * (user silhouette for Actors, "SIN IMAGEN" 2:3 poster for Series/Películas/Posts).
 */
function orbital_get_post_thumbnail_with_fallback($post_id = null, $size = 'thumbnail-center', $attr = '') {
    if (!$post_id) {
        $post_id = get_the_ID();
    }

    if (has_post_thumbnail($post_id)) {
        return get_the_post_thumbnail($post_id, $size, $attr);
    }

    $post      = get_post($post_id);
    $post_type = $post ? $post->post_type : get_post_type($post_id);
    $file      = ('actor' === $post_type) ? 'placeholder-actor.svg' : 'placeholder-poster.svg';
    $fallback_url = get_template_directory_uri() . '/assets/img/' . $file;

    $class_attr = '';
    if (is_array($attr) && isset($attr['class'])) {
        $class_attr = $attr['class'];
    } elseif (is_string($attr)) {
        $class_attr = $attr;
    }

    $alt_text = $post ? $post->post_title : __('Sin imagen', 'hostinger-affiliate-theme');
    return '<img src="' . esc_url($fallback_url) . '" class="wp-post-image fallback-image ' . esc_attr($class_attr) . '" alt="' . esc_attr($alt_text) . '" loading="lazy" />';
}

/**
 * Añade id="first-paragraph" al primer párrafo del contenido para permitir el anclaje perfecto de los botones del Hero.
 */
function samyy_add_id_to_first_p($content) {
    if (is_singular() && in_the_loop() && is_main_query()) {
        // Buscamos el primer tag <p> que no esté vacío y le inyectamos id="first-paragraph"
        // Only match real <p> or <p ...> tags (never <path>, <picture>, <param>, etc.)
        $pattern = '/<p(\s[^>]*)?>/i';
        $replacement = '<p id="first-paragraph"$1>';
        $content = preg_replace($pattern, $replacement, $content, 1);
    }
    return $content;
}
add_filter('the_content', 'samyy_add_id_to_first_p');

/**
 * Dynamic URL Portability: automatically rewrites any stored local or legacy domain URLs
 * inside post content to the active home_url('/') so Git deploys work on ANY domain/subdirectory.
 */
function cinelibre_dynamic_site_urls( $content ) {
	if ( is_admin() || empty( $content ) ) {
		return $content;
	}
	$current = trailingslashit( home_url( '/' ) );
	$legacy  = array(
		'http://localhost/cinelibre/',
		'https://localhost/cinelibre/',
		'https://cinelibre.cubasoft.net/',
		'http://cinelibre.cubasoft.net/',
	);
	foreach ( $legacy as $old ) {
		if ( $old !== $current && false !== strpos( $content, $old ) ) {
			$content = str_replace( $old, $current, $content );
		}
	}
	return $content;
}
add_filter( 'the_content', 'cinelibre_dynamic_site_urls', 5 );