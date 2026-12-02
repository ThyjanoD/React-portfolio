<?php
/**
 * Shapes ACF values so they match the React app.
 *
 * @package CodeWithThyjano
 */

defined('ABSPATH') || exit;

/**
 * @return array{title: string, url: string, target: string}
 */
function cwt_empty_link(): array {
	return [
		'title' => '',
		'url' => '',
		'target' => '',
	];
}

/**
 * @return array{id: int, url: string, alt: string}
 */
function cwt_empty_image(): array {
	return [
		'id' => 0,
		'url' => '',
		'alt' => '',
	];
}

/**
 * @param array<string, mixed> $value
 */
function cwt_is_list(array $value): bool {
	if ($value === []) {
		return true;
	}

	return array_keys($value) === range(0, count($value) - 1);
}

/**
 * @param mixed $value
 * @return mixed
 */
function cwt_normalize_value($value) {
	if (!is_array($value)) {
		return $value;
	}

	if (cwt_is_list($value)) {
		return array_map('cwt_normalize_value', $value);
	}

	if (isset($value['ID'], $value['url'], $value['filename'])) {
		return [
			'id' => (int) $value['ID'],
			'url' => (string) $value['url'],
			'alt' => isset($value['alt']) ? (string) $value['alt'] : '',
		];
	}

	if (isset($value['url'], $value['title']) && array_key_exists('target', $value) && !isset($value['ID'])) {
		return [
			'title' => (string) $value['title'],
			'url' => (string) $value['url'],
			'target' => (string) $value['target'],
		];
	}

	$choice_keys = array_keys($value);
	sort($choice_keys);

	if ($choice_keys === ['label', 'value']) {
		return [
			'value' => (string) $value['value'],
			'label' => (string) $value['label'],
		];
	}

	$normalized = [];

	foreach ($value as $key => $item) {
		$normalized[$key] = cwt_normalize_value($item);
	}

	return $normalized;
}

/**
 * Tasks are a repeater of labels in the editor, and {value, label} in the app.
 *
 * @param mixed $tasks
 * @return array<int, array{value: string, label: string}>
 */
function cwt_normalize_tasks($tasks): array {
	if (!is_array($tasks)) {
		return [];
	}

	$normalized = [];

	foreach ($tasks as $task) {
		if (is_string($task)) {
			$label = $task;
		} elseif (is_array($task) && isset($task['value'], $task['label'])) {
			$normalized[] = [
				'value' => (string) $task['value'],
				'label' => (string) $task['label'],
			];
			continue;
		} elseif (is_array($task) && isset($task['label'])) {
			$label = (string) $task['label'];
		} else {
			continue;
		}

		$normalized[] = [
			'value' => sanitize_title($label),
			'label' => $label,
		];
	}

	return $normalized;
}

/**
 * @param array<string, mixed> $link
 * @return array{title: string, url: string, target: string}
 */
function cwt_absolute_url(string $url): string {
	if ($url === '' || preg_match('#^(https?:|mailto:|tel:)#i', $url) === 1) {
		return $url;
	}

	if (str_starts_with($url, '//')) {
		return 'https:' . $url;
	}

	if (str_starts_with($url, '/')) {
		return home_url($url);
	}

	return $url;
}

function cwt_link_or_empty($link): array {
	if (!is_array($link) || !isset($link['url'])) {
		return cwt_empty_link();
	}

	return [
		'title' => isset($link['title']) ? (string) $link['title'] : '',
		'url' => cwt_absolute_url((string) $link['url']),
		'target' => isset($link['target']) ? (string) $link['target'] : '',
	];
}

/**
 * True when a stored ACF value still has text, an id, or a nested value.
 *
 * @param mixed $value
 */
function cwt_value_has_content($value): bool {
	if (is_string($value)) {
		return trim($value) !== '';
	}

	if (is_int($value) || is_float($value)) {
		return (float) $value !== 0.0;
	}

	if (is_bool($value) || $value === null) {
		return false;
	}

	if (!is_array($value)) {
		return !empty($value);
	}

	foreach ($value as $item) {
		if (cwt_value_has_content($item)) {
			return true;
		}
	}

	return false;
}

/**
 * Fill empty groups from an older copy. Lists are kept once they have a value.
 *
 * @param mixed $current
 * @param mixed $previous
 * @return mixed
 */
function cwt_merge_missing($current, $previous) {
	if (!cwt_value_has_content($current) && cwt_value_has_content($previous)) {
		return $previous;
	}

	if (!is_array($current) || !is_array($previous) || cwt_is_list($current) || cwt_is_list($previous)) {
		return $current;
	}

	foreach ($previous as $key => $value) {
		if (!is_string($key) || str_starts_with($key, '_') || str_starts_with($key, 'field_')) {
			continue;
		}

		if (!array_key_exists($key, $current)) {
			if (cwt_value_has_content($value)) {
				$current[$key] = $value;
			}

			continue;
		}

		$current[$key] = cwt_merge_missing($current[$key], $value);
	}

	return $current;
}

/**
 * Home was saved empty after a duplicate field group. Older revisions can still
 * hold the copy the React app should show.
 *
 * @return array<string, mixed>
 */
function cwt_revision_fields(int $post_id): array {
	$cache_key = 'cwt_rev_fields_' . $post_id;
	$cached = get_transient($cache_key);

	if (is_array($cached)) {
		return $cached;
	}

	$found = [];

	if ($post_id > 0 && function_exists('get_fields')) {
		$revisions = wp_get_post_revisions($post_id, [
			'posts_per_page' => 15,
			'order' => 'DESC',
		]);

		if (is_array($revisions)) {
			foreach ($revisions as $revision) {
				if (!$revision instanceof WP_Post) {
					continue;
				}

				$fields = get_fields($revision->ID);

				if (is_array($fields) && cwt_value_has_content($fields)) {
					$found = $fields;
					break;
				}
			}
		}
	}

	set_transient($cache_key, $found, 10 * MINUTE_IN_SECONDS);

	return $found;
}

/**
 * @param array<string, mixed> $fields
 * @return array<string, mixed>
 */
function cwt_prepare_options(array $fields): array {
	$fields = cwt_normalize_value($fields);

	if (!is_array($fields)) {
		$fields = [];
	}

	foreach (['instagram', 'linkedin', 'phone_number', 'email', 'download_cv'] as $key) {
		$fields[$key] = cwt_link_or_empty($fields[$key] ?? null);
	}

	if (!is_array($fields['job_status'] ?? null) || !isset($fields['job_status']['value'], $fields['job_status']['label'])) {
		$fields['job_status'] = [
			'value' => 'unavailable',
			'label' => 'Unavailable',
		];
	}

	if (!is_array($fields['job'] ?? null)) {
		$fields['job'] = [];
	}

	foreach ($fields['job'] as $index => $job) {
		if (!is_array($job)) {
			continue;
		}

		$job['tasks'] = cwt_normalize_tasks($job['tasks'] ?? []);
		$job['preview'] = cwt_link_or_empty($job['preview'] ?? null);

		if (!is_array($job['image'] ?? null) || !isset($job['image']['url'])) {
			$job['image'] = cwt_empty_image();
		}

		$fields['job'][$index] = $job;
	}

	return $fields;
}

/**
 * about_experience.work_experience[].work_tasks is a string array in the app.
 *
 * @param array<string, mixed> $acf
 * @return array<string, mixed>
 */
function cwt_is_empty_value($value): bool {
	if ($value === null || $value === '' || $value === []) {
		return true;
	}

	if (is_array($value) && array_key_exists('url', $value) && !isset($value['ID']) && ($value['url'] === '' || $value['url'] === null)) {
		return true;
	}

	return false;
}

/**
 * ACF is still storing values under the original field keys. Copy those onto the
 * field names the React app reads when the name is empty.
 *
 * @param array<string, mixed> $value
 * @param array<int, array<string, mixed>> $schema
 * @return array<string, mixed>
 */
function cwt_fill_from_schema(array $value, array $schema): array {
	$legacy = [];

	foreach ($value as $key => $item) {
		if (is_string($key) && str_starts_with($key, 'field_')) {
			$legacy[] = $item;
		}
	}

	$filled = [];

	foreach ($schema as $index => $field) {
		if (!is_array($field) || empty($field['name']) || !is_string($field['name'])) {
			continue;
		}

		$name = $field['name'];
		$current = array_key_exists($name, $value) ? $value[$name] : null;
		$fallback = $legacy[$index] ?? null;
		$chosen = cwt_is_empty_value($current) ? $fallback : $current;
		$sub_fields = (isset($field['sub_fields']) && is_array($field['sub_fields'])) ? $field['sub_fields'] : [];

		if ($sub_fields !== [] && ($field['type'] ?? '') === 'repeater') {
			$rows = is_array($chosen) ? $chosen : [];
			$mapped = [];

			foreach ($rows as $row) {
				if (is_string($row) && count($sub_fields) === 1 && isset($sub_fields[0]['name'])) {
					$mapped[] = [$sub_fields[0]['name'] => $row];
					continue;
				}

				if (is_array($row)) {
					$mapped[] = cwt_fill_from_schema($row, $sub_fields);
				}
			}

			$filled[$name] = $mapped;
			continue;
		}

		if ($sub_fields !== [] && is_array($chosen)) {
			$filled[$name] = cwt_fill_from_schema($chosen, $sub_fields);
			continue;
		}

		if (($field['type'] ?? '') === 'image' && is_numeric($chosen)) {
			$chosen = (int) $chosen;
		}

		$filled[$name] = $chosen;
	}

	return $filled;
}

/**
 * @param array<string, mixed> $acf
 * @return array<string, mixed>
 */
function cwt_restore_page_fields(array $acf): array {
	foreach (cwt_block_schemas() as $name => $schema) {
		if (!isset($acf[$name]) || !is_array($acf[$name])) {
			continue;
		}

		$acf[$name] = cwt_fill_from_schema($acf[$name], $schema);
	}

	return $acf;
}

function cwt_prepare_page_acf(array $acf): array {
	$acf = cwt_restore_page_fields($acf);

	if (isset($acf['skills']) && is_array($acf['skills'])) {
		$acf['skills']['skills_cv_download'] = cwt_link_or_empty($acf['skills']['skills_cv_download'] ?? null);

		if (!is_array($acf['skills']['skill'] ?? null)) {
			$acf['skills']['skill'] = [];
		}
	}

	if (isset($acf['about_motivation']) && is_array($acf['about_motivation'])) {
		if (!is_array($acf['about_motivation']['motivations'] ?? null)) {
			$acf['about_motivation']['motivations'] = [];
		}
	}

	if (!isset($acf['about_experience']) || !is_array($acf['about_experience'])) {
		return $acf;
	}

	$acf['about_experience']['download_cv'] = cwt_link_or_empty($acf['about_experience']['download_cv'] ?? null);

	if (!is_array($acf['about_experience']['work_experience'] ?? null)) {
		$acf['about_experience']['work_experience'] = [];
		return $acf;
	}

	foreach ($acf['about_experience']['work_experience'] as $index => $row) {
		if (!is_array($row)) {
			continue;
		}

		$tasks = $row['work_tasks'] ?? [];
		$flat = [];

		if (is_array($tasks)) {
			foreach ($tasks as $task) {
				if (is_string($task)) {
					$flat[] = $task;
				} elseif (is_array($task) && isset($task['task'])) {
					$flat[] = (string) $task['task'];
				}
			}
		}

		$row['work_tasks'] = $flat;
		$acf['about_experience']['work_experience'][$index] = $row;
	}

	return $acf;
}

add_filter('rest_prepare_page', static function (WP_REST_Response $response): WP_REST_Response {
	$data = $response->get_data();

	if (!is_array($data) || !isset($data['acf']) || !is_array($data['acf'])) {
		return $response;
	}

	$post_id = isset($data['id']) ? (int) $data['id'] : 0;

	if ($post_id > 0) {
		$data['acf'] = cwt_merge_missing($data['acf'], cwt_revision_fields($post_id));

		if (!is_array($data['acf'])) {
			$data['acf'] = [];
		}
	}

	$data['acf'] = cwt_prepare_page_acf($data['acf']);
	$response->set_data($data);

	return $response;
});

add_action('rest_api_init', static function (): void {
	register_rest_route('portfolio/v1', '/options', [
		'methods' => WP_REST_Server::READABLE,
		'permission_callback' => '__return_true',
		'callback' => static function (): WP_REST_Response {
			if (!function_exists('get_fields')) {
				return new WP_REST_Response([
					'message' => 'Advanced Custom Fields is not active.',
				], 500);
			}

			$fields = get_fields('option');

			if (!is_array($fields)) {
				$fields = [];
			}

			return rest_ensure_response(cwt_prepare_options($fields));
		},
	]);

	register_rest_route('portfolio/v1', '/blocks', [
		'methods' => WP_REST_Server::READABLE,
		'permission_callback' => '__return_true',
		'callback' => static function (): WP_REST_Response {
			return rest_ensure_response(cwt_block_registry());
		},
	]);
});
