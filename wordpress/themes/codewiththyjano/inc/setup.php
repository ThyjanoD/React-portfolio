<?php
/**
 * Theme supports, required pages, and editor notices.
 *
 * @package CodeWithThyjano
 */

defined('ABSPATH') || exit;

add_action('after_setup_theme', static function (): void {
	add_theme_support('title-tag');
	add_theme_support('post-thumbnails');
});

add_action('after_switch_theme', 'cwt_ensure_pages');

add_action('init', static function (): void {
	if (wp_installing()) {
		return;
	}

	if (get_option('cwt_content_version') === CWT_CONTENT_VERSION) {
		return;
	}

	cwt_ensure_pages();
	update_option('cwt_content_version', CWT_CONTENT_VERSION);
}, 20);

function cwt_ensure_pages(): void {
	$pages = [
		'home' => 'Home',
		'work' => 'Work',
		'about' => 'About',
		'contact' => 'Contact',
	];

	foreach ($pages as $slug => $title) {
		$existing = get_page_by_path($slug);

		if ($existing instanceof WP_Post) {
			continue;
		}

		wp_insert_post([
			'post_type' => 'page',
			'post_status' => 'publish',
			'post_title' => $title,
			'post_name' => $slug,
		]);
	}

	$home = get_page_by_path('home');

	if ($home instanceof WP_Post && get_option('show_on_front') !== 'page') {
		update_option('show_on_front', 'page');
		update_option('page_on_front', $home->ID);
	}
}

add_filter('acf/location/rule_types', static function ($choices) {
	if (!is_array($choices)) {
		return $choices;
	}

	if (!isset($choices['Page']) || !is_array($choices['Page'])) {
		$choices['Page'] = [];
	}

	$choices['Page']['page_slug'] = 'Page slug';

	return $choices;
});

add_filter('acf/location/rule_values/page_slug', static function ($choices) {
	if (!is_array($choices)) {
		$choices = [];
	}

	foreach (['home', 'work', 'about', 'contact'] as $slug) {
		$choices[$slug] = $slug;
	}

	$pages = get_pages([
		'sort_column' => 'post_title',
		'post_status' => ['publish', 'draft', 'private'],
	]);

	if (is_array($pages)) {
		foreach ($pages as $page) {
			if ($page instanceof WP_Post && $page->post_name !== '') {
				$choices[$page->post_name] = $page->post_title . ' (' . $page->post_name . ')';
			}
		}
	}

	return $choices;
});

add_filter('acf/location/rule_match/page_slug', static function ($match, $rule, $options): bool {
	unset($match);

	if (!is_array($rule) || !is_array($options)) {
		return false;
	}

	$post_id = isset($options['post_id']) ? (int) $options['post_id'] : 0;

	if ($post_id <= 0) {
		return false;
	}

	$slug = (string) get_post_field('post_name', $post_id);
	$value = isset($rule['value']) ? (string) $rule['value'] : '';
	$operator = isset($rule['operator']) ? (string) $rule['operator'] : '==';

	if ($operator === '!=') {
		return $slug !== $value;
	}

	return $slug === $value;
}, 10, 3);

add_action('admin_notices', static function (): void {
	if (!current_user_can('manage_options')) {
		return;
	}

	if (!function_exists('acf_add_local_field_group')) {
		echo '<div class="notice notice-error"><p>Code with Thyjano needs Advanced Custom Fields PRO before the portfolio fields and site options will show up.</p></div>';
	}

	if (get_option('permalink_structure') === '') {
		$link = admin_url('options-permalink.php');
		echo '<div class="notice notice-warning"><p>Set <a href="' . esc_url($link) . '">Permalinks</a> to Post name so the React app can call <code>/wp-json/</code>.</p></div>';
	}
});
