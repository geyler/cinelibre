<?php
/**
 * Editable Archive Covers & Texts for CPT Archives (Películas, Series, Actores)
 * + Custom Hero Image field for Categories & Tags.
 *
 * Allows editing Hero H1 title, badge, description, CTA label, Hero image,
 * and SEO title/description directly from the "Editar" button on mobile & desktop.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Retrieve saved archive settings for a CPT ('pelicula', 'serie', 'actor').
 */
if ( ! function_exists( 'cinelibre_get_archive_setting' ) ) {
	function cinelibre_get_archive_setting( $post_type ) {
		$all = get_option( 'cinelibre_archive_settings', array() );
		if ( ! is_array( $all ) || empty( $all[ $post_type ] ) || ! is_array( $all[ $post_type ] ) ) {
			return array();
		}
		return $all[ $post_type ];
	}
}

/**
 * Build direct edit URL for a CPT archive cover settings tab.
 */
if ( ! function_exists( 'cinelibre_get_archive_edit_url' ) ) {
	function cinelibre_get_archive_edit_url( $post_type ) {
		$allowed = array( 'pelicula', 'serie', 'actor' );
		if ( ! in_array( $post_type, $allowed, true ) ) {
			return admin_url( 'edit.php?post_type=' . rawurlencode( $post_type ) );
		}
		return admin_url( 'options-general.php?page=cl-archive-settings&tab=' . rawurlencode( $post_type ) );
	}
}

/**
 * Register Settings Page: Ajustes -> Portadas de Catálogos
 */
add_action( 'admin_menu', function () {
	add_options_page(
		'Portadas de Catálogos',
		'Portadas de Catálogos',
		'edit_posts',
		'cl-archive-settings',
		'cinelibre_render_archive_settings_page'
	);
} );

/**
 * Enqueue WP Media Picker on our settings page and on Category/Tag edit screens.
 */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	$is_archive_page = ( 'settings_page_cl-archive-settings' === $hook );
	$is_term_edit    = in_array( $hook, array( 'term.php', 'edit-tags.php' ), true );
	if ( ! $is_archive_page && ! $is_term_edit ) {
		return;
	}
	wp_enqueue_media();
	$js = <<<'JS'
	jQuery(function($){
		$(document).on('click', '.cl-media-pick-btn', function(e){
			e.preventDefault();
			var wrap = $(this).closest('.cl-media-field');
			var frame = wp.media({
				title: 'Seleccionar imagen de portada / Hero',
				button: { text: 'Usar esta imagen' },
				multiple: false,
				library: { type: 'image' }
			});
			frame.on('select', function(){
				var att = frame.state().get('selection').first().toJSON();
				wrap.find('.cl-media-id').val(att.id);
				var previewUrl = (att.sizes && att.sizes.medium) ? att.sizes.medium.url : att.url;
				wrap.find('.cl-media-preview').html('<img src="' + previewUrl + '" style="max-width:220px;max-height:220px;border-radius:10px;border:1px solid #cbd5e1;display:block;object-fit:cover;">');
				wrap.find('.cl-media-remove-btn').show();
			});
			frame.open();
		});
		$(document).on('click', '.cl-media-remove-btn', function(e){
			e.preventDefault();
			var wrap = $(this).closest('.cl-media-field');
			wrap.find('.cl-media-id').val('');
			wrap.find('.cl-media-preview').html('<span style="color:#64748b;font-size:12px;">Sin imagen personalizada (usa la primera imagen del listado)</span>');
			$(this).hide();
		});
	});
JS;
	wp_add_inline_script( 'jquery-core', $js );
} );

/**
 * Handle Settings Save & Render Page.
 */
function cinelibre_render_archive_settings_page() {
	if ( ! current_user_can( 'edit_posts' ) ) {
		wp_die( esc_html__( 'No tienes permisos para acceder a esta página.', 'hostinger-affiliate-theme' ) );
	}

	$tabs = array(
		'pelicula' => array(
			'label' => 'Películas',
			'url'   => get_post_type_archive_link( 'pelicula' ),
			'list'  => admin_url( 'edit.php?post_type=pelicula' ),
			'ph_title' => 'Películas',
			'ph_badge' => 'Cine Asiático',
			'ph_cta'   => 'Ver películas',
			'ph_desc'  => 'Descubre las mejores películas online en español con sinopsis, ficha técnica y reparto completo.',
		),
		'serie' => array(
			'label' => 'Series',
			'url'   => get_post_type_archive_link( 'serie' ),
			'list'  => admin_url( 'edit.php?post_type=serie' ),
			'ph_title' => 'Series',
			'ph_badge' => 'Catálogo de Series',
			'ph_cta'   => 'Ver series',
			'ph_desc'  => 'Explora el catálogo completo de series online en español con sinopsis, ficha técnica, reparto y episodios.',
		),
		'actor' => array(
			'label' => 'Actores',
			'url'   => get_post_type_archive_link( 'actor' ),
			'list'  => admin_url( 'edit.php?post_type=actor' ),
			'ph_title' => 'Actores',
			'ph_badge' => 'Elenco Asiático',
			'ph_cta'   => 'Ver actores y actrices',
			'ph_desc'  => 'Descubre biografías, fichas personales, edad, curiosidades y filmografía completa de tus actores y actrices favoritos.',
		),
	);

	$active_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'pelicula';
	if ( ! isset( $tabs[ $active_tab ] ) ) {
		$active_tab = 'pelicula';
	}

	$saved_notice = false;
	if ( isset( $_POST['cl_archive_settings_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cl_archive_settings_nonce'] ) ), 'cl_save_archive_settings' ) ) {
		$target_tab = isset( $_POST['cl_target_tab'] ) ? sanitize_key( wp_unslash( $_POST['cl_target_tab'] ) ) : $active_tab;
		if ( isset( $tabs[ $target_tab ] ) ) {
			$all = get_option( 'cinelibre_archive_settings', array() );
			if ( ! is_array( $all ) ) {
				$all = array();
			}
			$all[ $target_tab ] = array(
				'title'       => isset( $_POST['cl_title'] ) ? sanitize_text_field( wp_unslash( $_POST['cl_title'] ) ) : '',
				'badge'       => isset( $_POST['cl_badge'] ) ? sanitize_text_field( wp_unslash( $_POST['cl_badge'] ) ) : '',
				'description' => isset( $_POST['cl_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['cl_description'] ) ) : '',
				'cta_label'   => isset( $_POST['cl_cta_label'] ) ? sanitize_text_field( wp_unslash( $_POST['cl_cta_label'] ) ) : '',
				'image_id'    => isset( $_POST['cl_image_id'] ) ? absint( $_POST['cl_image_id'] ) : 0,
				'seo_title'   => isset( $_POST['cl_seo_title'] ) ? sanitize_text_field( wp_unslash( $_POST['cl_seo_title'] ) ) : '',
				'seo_desc'    => isset( $_POST['cl_seo_desc'] ) ? sanitize_textarea_field( wp_unslash( $_POST['cl_seo_desc'] ) ) : '',
			);
			update_option( 'cinelibre_archive_settings', $all, false );
			$active_tab   = $target_tab;
			$saved_notice = true;
		}
	}

	$data = cinelibre_get_archive_setting( $active_tab );
	$meta = $tabs[ $active_tab ];
	$img_id  = ! empty( $data['image_id'] ) ? absint( $data['image_id'] ) : 0;
	$img_url = $img_id ? wp_get_attachment_image_url( $img_id, 'medium' ) : '';
	?>
	<div class="wrap" style="max-width:860px;">
		<h1 style="display:flex;align-items:center;gap:10px;margin-bottom:16px;">
			<span>Portadas de Catálogos (Hero, Textos e Imagen)</span>
		</h1>

		<?php if ( $saved_notice ) : ?>
			<div class="notice notice-success is-dismissible"><p><strong>¡Guardado!</strong> Los cambios de <em><?php echo esc_html( $meta['label'] ); ?></em> ya están activos en la web.</p></div>
		<?php endif; ?>

		<h2 class="nav-tab-wrapper" style="margin-bottom:20px;">
			<?php foreach ( $tabs as $key => $t ) : ?>
				<a href="<?php echo esc_url( admin_url( 'options-general.php?page=cl-archive-settings&tab=' . $key ) ); ?>"
				   class="nav-tab <?php echo $active_tab === $key ? 'nav-tab-active' : ''; ?>">
					<?php echo esc_html( $t['label'] ); ?>
				</a>
			<?php endforeach; ?>
		</h2>

		<div style="background:#fff;border:1px solid #dcdcde;border-radius:12px;padding:22px 24px;">
			<div style="display:flex;flex-wrap:wrap;gap:10px;justify-content:space-between;align-items:center;margin-bottom:18px;padding-bottom:14px;border-bottom:1px solid #f1f5f9;">
				<div>
					<strong style="font-size:16px;">Editando listado: <?php echo esc_html( $meta['label'] ); ?></strong>
					<p style="margin:4px 0 0;color:#64748b;">Si dejas algún campo vacío, se usará el valor automático del tema.</p>
				</div>
				<div style="display:flex;gap:8px;flex-wrap:wrap;">
					<?php if ( ! empty( $meta['url'] ) ) : ?>
						<a href="<?php echo esc_url( $meta['url'] ); ?>" target="_blank" class="button">Ver listado en la web ↗</a>
					<?php endif; ?>
					<a href="<?php echo esc_url( $meta['list'] ); ?>" class="button">Administrar <?php echo esc_html( mb_strtolower( $meta['label'], 'UTF-8' ) ); ?></a>
				</div>
			</div>

			<form method="post">
				<?php wp_nonce_field( 'cl_save_archive_settings', 'cl_archive_settings_nonce' ); ?>
				<input type="hidden" name="cl_target_tab" value="<?php echo esc_attr( $active_tab ); ?>" />

				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="cl_title">Título principal (H1)</label></th>
						<td>
							<input type="text" id="cl_title" name="cl_title" class="regular-text"
							       value="<?php echo esc_attr( $data['title'] ?? '' ); ?>"
							       placeholder="<?php echo esc_attr( $meta['ph_title'] ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="cl_badge">Etiqueta superior (Badge)</label></th>
						<td>
							<input type="text" id="cl_badge" name="cl_badge" class="regular-text"
							       value="<?php echo esc_attr( $data['badge'] ?? '' ); ?>"
							       placeholder="<?php echo esc_attr( $meta['ph_badge'] ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="cl_description">Texto / Descripción del Hero</label></th>
						<td>
							<textarea id="cl_description" name="cl_description" rows="3" class="large-text"
							          placeholder="<?php echo esc_attr( $meta['ph_desc'] ); ?>"><?php echo esc_textarea( $data['description'] ?? '' ); ?></textarea>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="cl_cta_label">Texto del botón principal</label></th>
						<td>
							<input type="text" id="cl_cta_label" name="cl_cta_label" class="regular-text"
							       value="<?php echo esc_attr( $data['cta_label'] ?? '' ); ?>"
							       placeholder="<?php echo esc_attr( $meta['ph_cta'] ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row">Imagen de portada / Hero</th>
						<td>
							<div class="cl-media-field">
								<input type="hidden" class="cl-media-id" name="cl_image_id" value="<?php echo esc_attr( $img_id ? $img_id : '' ); ?>" />
								<div class="cl-media-preview" style="margin-bottom:10px;">
									<?php if ( $img_url ) : ?>
										<img src="<?php echo esc_url( $img_url ); ?>" style="max-width:220px;max-height:220px;border-radius:10px;border:1px solid #cbd5e1;display:block;object-fit:cover;" />
									<?php else : ?>
										<span style="color:#64748b;font-size:12px;">Sin imagen personalizada (usa la primera imagen del listado)</span>
									<?php endif; ?>
								</div>
								<button type="button" class="button button-secondary cl-media-pick-btn">Elegir / Subir imagen</button>
								<button type="button" class="button cl-media-remove-btn" style="margin-left:6px;color:#b91c1c;<?php echo $img_url ? '' : 'display:none;'; ?>">Quitar imagen</button>
							</div>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="cl_seo_title">Título SEO (opcional)</label></th>
						<td>
							<input type="text" id="cl_seo_title" name="cl_seo_title" class="large-text"
							       value="<?php echo esc_attr( $data['seo_title'] ?? '' ); ?>"
							       placeholder="Ej: <?php echo esc_attr( $meta['ph_title'] . ' Online en Español | ' . get_bloginfo( 'name' ) ); ?>" />
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="cl_seo_desc">Meta descripción SEO (opcional)</label></th>
						<td>
							<textarea id="cl_seo_desc" name="cl_seo_desc" rows="2" class="large-text"
							          placeholder="Descripción para Google (150-160 caracteres)."><?php echo esc_textarea( $data['seo_desc'] ?? '' ); ?></textarea>
						</td>
					</tr>
				</table>

				<p class="submit">
					<button type="submit" class="button button-primary button-large" style="background:#1877F2;border-color:#1877F2;">
						Guardar cambios de <?php echo esc_html( $meta['label'] ); ?>
					</button>
				</p>
			</form>
		</div>
	</div>
	<?php
}

/**
 * Add 1-click "Editar portada" button in Desktop WP Admin Bar on CPT Archives.
 */
add_action( 'admin_bar_menu', function ( $wp_admin_bar ) {
	if ( is_admin() || ! is_post_type_archive( array( 'pelicula', 'serie', 'actor' ) ) || ! current_user_can( 'edit_posts' ) ) {
		return;
	}
	$pt = get_query_var( 'post_type' );
	if ( is_array( $pt ) ) {
		$pt = reset( $pt );
	}
	$labels = array(
		'pelicula' => 'Editar portada de Películas',
		'serie'    => 'Editar portada de Series',
		'actor'    => 'Editar portada de Actores',
	);
	if ( ! isset( $labels[ $pt ] ) ) {
		return;
	}
	$wp_admin_bar->add_node( array(
		'id'    => 'cl-edit-archive-cover',
		'title' => $labels[ $pt ],
		'href'  => cinelibre_get_archive_edit_url( $pt ),
	) );
}, 85 );

/**
 * Add Custom Hero Image field to Category & Tag Edit Screens.
 */
function cinelibre_render_term_hero_image_field( $term ) {
	$img_id  = absint( get_term_meta( $term->term_id, '_cl_term_hero_image_id', true ) );
	$img_url = $img_id ? wp_get_attachment_image_url( $img_id, 'medium' ) : '';
	?>
	<tr class="form-field">
		<th scope="row"><label>Imagen de portada / Hero</label></th>
		<td>
			<div class="cl-media-field">
				<input type="hidden" class="cl-media-id" name="cl_term_hero_image_id" value="<?php echo esc_attr( $img_id ? $img_id : '' ); ?>" />
				<div class="cl-media-preview" style="margin-bottom:10px;">
					<?php if ( $img_url ) : ?>
						<img src="<?php echo esc_url( $img_url ); ?>" style="max-width:200px;max-height:200px;border-radius:10px;border:1px solid #cbd5e1;display:block;object-fit:cover;" />
					<?php else : ?>
						<span style="color:#64748b;font-size:12px;">Sin imagen personalizada (usa la primera imagen del listado)</span>
					<?php endif; ?>
				</div>
				<button type="button" class="button button-secondary cl-media-pick-btn">Elegir / Subir imagen</button>
				<button type="button" class="button cl-media-remove-btn" style="margin-left:6px;color:#b91c1c;<?php echo $img_url ? '' : 'display:none;'; ?>">Quitar imagen</button>
				<p class="description">Imagen personalizada para el Hero de esta categoría/etiqueta.</p>
			</div>
		</td>
	</tr>
	<?php
}
add_action( 'category_edit_form_fields', 'cinelibre_render_term_hero_image_field', 10, 1 );
add_action( 'post_tag_edit_form_fields', 'cinelibre_render_term_hero_image_field', 10, 1 );

function cinelibre_save_term_hero_image_field( $term_id ) {
	if ( ! current_user_can( 'manage_categories' ) ) {
		return;
	}
	if ( isset( $_POST['cl_term_hero_image_id'] ) ) {
		$img_id = absint( $_POST['cl_term_hero_image_id'] );
		if ( $img_id > 0 ) {
			update_term_meta( $term_id, '_cl_term_hero_image_id', $img_id );
		} else {
			delete_term_meta( $term_id, '_cl_term_hero_image_id' );
		}
	}
}
add_action( 'edited_category', 'cinelibre_save_term_hero_image_field', 10, 1 );
add_action( 'edited_post_tag', 'cinelibre_save_term_hero_image_field', 10, 1 );
