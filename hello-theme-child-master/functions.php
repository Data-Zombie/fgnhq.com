<?php
/**
 * Theme functions and definitions.
 *
 * For additional information on potential customization options,
 * read the developers' documentation:
 *
 * https://developers.elementor.com/docs/hello-elementor-theme/
 *
 * @package HelloElementorChild
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

define( 'HELLO_ELEMENTOR_CHILD_VERSION', '2.0.0' );

/**
 * Load child theme scripts & styles.
 *
 * @return void
 */
function hello_elementor_child_scripts_styles() {

	wp_enqueue_style(
		'hello-elementor-child-style',
		get_stylesheet_directory_uri() . '/style.css',
		[
			'hello-elementor-theme-style',
		],
		HELLO_ELEMENTOR_CHILD_VERSION
	);

}
add_action( 'wp_enqueue_scripts', 'hello_elementor_child_scripts_styles', 20 );


//NEW FUNCTION.PHP

/**
 * functions.php — Hello Child FGNHQ
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'html5', [ 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ] );
} );

add_action( 'wp_enqueue_scripts', function () {
	$theme_dir = get_stylesheet_directory();
	$theme_uri = get_stylesheet_directory_uri();

	$css_path = $theme_dir . '/assets/css/fgnhq-header.css';
	$js_path  = $theme_dir . '/assets/js/fgnhq-header.js';

	$css_ver  = file_exists($css_path) ? (string) filemtime($css_path) : '1.0';
	$js_ver   = file_exists($js_path)  ? (string) filemtime($js_path)  : '1.0';

	wp_enqueue_style( 'fgnhq-header', $theme_uri . '/assets/css/fgnhq-header.css', [], $css_ver );
	wp_enqueue_script( 'fgnhq-header', $theme_uri . '/assets/js/fgnhq-header.js', ['jquery'], $js_ver, true );

	if ( is_user_logged_in() ) {
		wp_enqueue_media();
	}

	wp_localize_script( 'fgnhq-header', 'FGNHQ_HEADER', [
		'ajax_url'  => admin_url( 'admin-ajax.php' ),
		'nonce'     => wp_create_nonce( 'fgnhq_header_nonce' ),
		'csv_url'   => trailingslashit( $theme_uri ) . 'assets/img/borbone_pattina_pixels_xy_rgba.csv',
		'v_css'     => $css_ver,
		'v_js'      => $js_ver,
	] );
} );

add_action( 'wp_ajax_fgnhq_save_profile_image', function () {
	if ( ! is_user_logged_in() ) {
		wp_send_json_error( 'Non autorizzato.' );
	}
	if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'fgnhq_header_nonce' ) ) {
		wp_send_json_error( 'Nonce non valida.' );
	}

	$user_id = get_current_user_id();
	$new_id  = isset( $_POST['attachment_id'] ) ? (int) $_POST['attachment_id'] : 0;
	if ( ! $new_id ) {
		wp_send_json_error( 'ID allegato non valido.' );
	}

	$mime = get_post_mime_type( $new_id );
	if ( ! $mime || strpos( $mime, 'image/' ) !== 0 ) {
		wp_send_json_error( 'File non valido.' );
	}

	$old_id = (int) get_user_meta( $user_id, 'fgnhq_profile_image_id', true );
	update_user_meta( $user_id, 'fgnhq_profile_image_id', $new_id );
	if ( $old_id && $old_id !== $new_id ) {
		wp_delete_attachment( $old_id, true );
	}

	$url = wp_get_attachment_image_url( $new_id, 'thumbnail' );
	wp_send_json_success( [ 'url' => $url ] );
} );