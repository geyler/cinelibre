<?php
/**
 * The header — Tailwind CSS + YouTube-Style Shell
 *
 * @package WordPress
 * @subpackage Orbital
 */

$show_header = true;
if (is_singular(array('post', 'page'))) {
    $show_header = orbital_get_option_page('header');
}
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> class="scroll-smooth">
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="profile" href="http://gmpg.org/xfn/11">
	<script>(function(){var r=document.documentElement;r.classList.add('cl-loading');setTimeout(function(){r.classList.remove('cl-loading');},1400);})();</script>
	<?php wp_head(); ?>
</head>
<body <?php body_class('bg-[#F0F2F5] text-slate-800 font-sans antialiased overflow-x-hidden'); ?>>
<?php wp_body_open(); ?>
<div id="cl-top-progress" aria-hidden="true"></div>
<a class="screen-reader-text" href="#content"><?php _e('Skip to content', 'hostinger-affiliate-theme'); ?></a>

<?php if ($show_header) : ?>
	<?php get_template_part('template-parts/navbar/navbar', 'top'); ?>
<?php endif; ?>

<div class="cl-main-shell <?php echo $show_header ? 'pt-16' : ''; ?> min-h-screen flex flex-col">
