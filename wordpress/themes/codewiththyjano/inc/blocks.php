<?php
/**
 * Loads every PHP file in /blocks as an ACF field group.
 *
 * @package CodeWithThyjano
 */

defined('ABSPATH') || exit;

add_action('acf/include_fields', static function (): void {
	if (!function_exists('acf_add_local_field_group')) {
		return;
	}

	$directory = CWT_THEME_DIR . '/blocks';

	if (!is_dir($directory)) {
		return;
	}

	$files = new RecursiveIteratorIterator(
		new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)
	);

	$paths = [];

	foreach ($files as $file) {
		if (!$file instanceof SplFileInfo || !$file->isFile()) {
			continue;
		}

		if ($file->getExtension() !== 'php' || str_starts_with($file->getFilename(), '_')) {
			continue;
		}

		$paths[] = $file->getPathname();
	}

	sort($paths);

	foreach ($paths as $path) {
		$config = include $path;

		if (!is_array($config) || empty($config['key'])) {
			continue;
		}

		if (cwt_field_group_is_blocked($config) || cwt_field_group_already_stored($config)) {
			if (!isset($GLOBALS['cwt_skipped_groups']) || !is_array($GLOBALS['cwt_skipped_groups'])) {
				$GLOBALS['cwt_skipped_groups'] = [];
			}

			$GLOBALS['cwt_skipped_groups'][] = isset($config['title']) ? (string) $config['title'] : (string) $config['key'];
			continue;
		}

		acf_add_local_field_group($config);
	}
}, 10);

/**
 * These groups already exist in ACF. A second copy uses other field keys and a save
 * writes empty values over the real ones.
 *
 * @return string[]
 */
function cwt_blocked_group_keys(): array {
	return [
		'group_home_hero',
		'group_home_about',
		'group_home_skills',
		'group_work_work_hero',
		'group_work_work_about',
		'group_about_about_hero',
		'group_about_full_width_text',
		'group_about_about_motivation',
		'group_about_about_experience',
		'group_options_site',
	];
}

/**
 * Top-level field keys for the blocked groups. Saving them is ignored.
 *
 * @return string[]
 */
function cwt_blocked_field_keys(): array {
	return [
		'field_home_hero',
		'field_home_about',
		'field_home_skills',
		'field_work_work_hero',
		'field_work_work_about',
		'field_about_about_hero',
		'field_about_full_width_text',
		'field_about_about_motivation',
		'field_about_about_experience',
		'field_options_site_job_status',
		'field_options_site_job',
		'field_options_site_instagram',
		'field_options_site_linkedin',
		'field_options_site_phone_number',
		'field_options_site_email',
		'field_options_site_download_cv',
	];
}

/**
 * @param array<string, mixed> $config
 */
function cwt_field_group_is_blocked(array $config): bool {
	$key = isset($config['key']) ? (string) $config['key'] : '';

	return in_array($key, cwt_blocked_group_keys(), true);
}

/**
 * Existing ACF groups keep their field keys. Registering them again with new keys
 * makes the REST API return empty names and a save can wipe the stored values.
 *
 * @param array<string, mixed> $config
 */
function cwt_field_group_already_stored(array $config): bool {
	$names = [];

	if (!empty($config['fields']) && is_array($config['fields'])) {
		foreach ($config['fields'] as $field) {
			if (is_array($field) && !empty($field['name']) && is_string($field['name'])) {
				$names[] = $field['name'];
			}
		}
	}

	if ($names === [] || !post_type_exists('acf-field-group') || !post_type_exists('acf-field')) {
		return false;
	}

	$stored = cwt_stored_field_names();

	foreach ($names as $name) {
		if (isset($stored[$name])) {
			return true;
		}
	}

	return false;
}

/**
 * @return array<string, true>
 */
function cwt_stored_field_names(): array {
	$groups = get_posts([
		'post_type' => 'acf-field-group',
		'post_status' => 'publish',
		'posts_per_page' => -1,
		'suppress_filters' => true,
	]);

	if (!is_array($groups) || $groups === []) {
		return [];
	}

	$group_ids = [];

	foreach ($groups as $group) {
		if ($group instanceof WP_Post) {
			$group_ids[] = $group->ID;
		}
	}

	if ($group_ids === []) {
		return [];
	}

	$fields = get_posts([
		'post_type' => 'acf-field',
		'post_status' => ['publish', 'acf-disabled'],
		'post_parent__in' => $group_ids,
		'posts_per_page' => -1,
		'suppress_filters' => true,
	]);

	$names = [];

	if (!is_array($fields)) {
		return $names;
	}

	foreach ($fields as $field) {
		if (!$field instanceof WP_Post) {
			continue;
		}

		$data = maybe_unserialize($field->post_content);

		if (!is_array($data)) {
			$decoded = json_decode($field->post_content, true);
			$data = is_array($decoded) ? $decoded : [];
		}

		if (!empty($data['name']) && is_string($data['name'])) {
			$names[$data['name']] = true;
		}
	}

	return $names;
}

/**
 * Drop the theme copy when ACF already has that field. Otherwise both copies
 * are saved and the empty one overwrites the content.
 *
 * @param mixed $groups
 * @return mixed
 */
function cwt_remove_duplicate_local_groups($groups) {
	if (!is_array($groups) || !function_exists('acf_get_local_fields')) {
		return $groups;
	}

	$stored = cwt_stored_field_names();

	if ($stored === []) {
		return $groups;
	}

	$kept = [];

	foreach ($groups as $group) {
		if (!is_array($group) || empty($group['local']) || empty($group['key'])) {
			$kept[] = $group;
			continue;
		}

		$names = [];
		$fields = acf_get_local_fields($group['key']);

		if (is_array($fields)) {
			foreach ($fields as $field) {
				if (!is_array($field) || empty($field['name']) || !is_string($field['name'])) {
					continue;
				}

				if (($field['parent'] ?? '') !== $group['key']) {
					continue;
				}

				$names[] = $field['name'];
			}
		}

		$overlap = false;

		foreach ($names as $name) {
			if (isset($stored[$name])) {
				$overlap = true;
				break;
			}
		}

		if ($overlap || in_array((string) $group['key'], cwt_blocked_group_keys(), true)) {
			continue;
		}

		$kept[] = $group;
	}

	return $kept;
}

add_filter('acf/load_field_groups', 'cwt_remove_duplicate_local_groups', 99);

add_filter('acf/pre_update_value', static function ($check, $value, $post_id, $field) {
	unset($value, $post_id);

	if ($check !== null) {
		return $check;
	}

	$key = (is_array($field) && isset($field['key'])) ? (string) $field['key'] : '';

	if (!in_array($key, cwt_blocked_field_keys(), true)) {
		return null;
	}

	return true;
}, 10, 4);

add_action('acf/include_fields', static function (): void {
	if (!function_exists('acf_remove_local_field_group')) {
		return;
	}

	foreach (cwt_blocked_group_keys() as $key) {
		acf_remove_local_field_group($key);
	}
}, 100);

add_action('admin_notices', static function (): void {
	if (!current_user_can('manage_options')) {
		return;
	}

	$skipped = $GLOBALS['cwt_skipped_groups'] ?? [];

	if (!is_array($skipped) || $skipped === []) {
		return;
	}

	$titles = esc_html(implode(', ', $skipped));
	echo '<div class="notice notice-info"><p>Existing ACF fields were kept for: ' . $titles . '. The theme did not register a second copy, so the current content stays linked to those fields.</p></div>';
});
