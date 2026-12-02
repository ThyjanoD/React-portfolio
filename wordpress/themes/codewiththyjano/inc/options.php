<?php
/**
 * ACF options page used by /portfolio/v1/options.
 *
 * @package CodeWithThyjano
 */

defined('ABSPATH') || exit;

add_action('acf/init', static function (): void {
	if (!function_exists('acf_add_options_page')) {
		return;
	}

	acf_add_options_page([
		'page_title' => 'Site options',
		'menu_title' => 'Site options',
		'menu_slug' => 'site-options',
		'capability' => 'edit_posts',
		'redirect' => false,
		'position' => 30,
		'icon_url' => 'dashicons-admin-generic',
		'update_button' => 'Save options',
		'updated_message' => 'Site options saved.',
	]);
}, 5);
