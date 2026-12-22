<?php
$links = get_query_var('links');
$excerpt = get_query_var('excerpt');
$target = get_query_var('target');
$nofollow = '';
$openlink = '';

if ($links == 'nofollow') {
	$nofollow = $links;
}

if ($target == '_blank') {
	$openlink = 'target="_blank"';
}

?>

<article id="post-<?php the_ID(); ?>" class="featured-item">
	<div class="featured-wrapper">
		<a href="<?php echo esc_url(get_permalink()); ?>" rel="bookmark">
			<?php
			echo orbital_get_post_thumbnail_with_fallback(get_the_ID(), 'thumbnail-featured');
			the_title('<h3 class="entry-title">', '</h3>');
			?>
		</a>
	</div>
</article>