<?php
/**
 * Helpers that turn a short block file into an ACF field group.
 *
 * @package CodeWithThyjano
 */

defined('ABSPATH') || exit;

/**
 * @param array<string, mixed> $meta
 */
function cwt_register_block_meta(array $meta): void {
	if (!isset($GLOBALS['cwt_block_registry']) || !is_array($GLOBALS['cwt_block_registry'])) {
		$GLOBALS['cwt_block_registry'] = [];
	}

	$GLOBALS['cwt_block_registry'][] = $meta;
}

/**
 * @return array<int, array<string, string>>
 */
function cwt_block_registry(): array {
	$registry = $GLOBALS['cwt_block_registry'] ?? [];

	if (!is_array($registry)) {
		return [];
	}

	$public = [];

	foreach ($registry as $block) {
		if (!is_array($block)) {
			continue;
		}

		unset($block['schema']);
		$public[] = $block;
	}

	return $public;
}

/**
 * Field order for each page block, used to map existing ACF values onto field names.
 *
 * @return array<string, array<int, array<string, mixed>>>
 */
function cwt_block_schemas(): array {
	$registry = $GLOBALS['cwt_block_registry'] ?? [];
	$schemas = [];

	if (!is_array($registry)) {
		return $schemas;
	}

	foreach ($registry as $block) {
		if (!is_array($block) || ($block['location'] ?? '') !== 'page' || empty($block['schema']) || !is_array($block['schema'])) {
			continue;
		}

		$schemas[(string) $block['name']] = $block['schema'];
	}

	return $schemas;
}

/**
 * @param array<int, array<string, mixed>> $fields
 * @return array<int, array<string, mixed>>
 */
function cwt_field_schema(array $fields): array {
	$schema = [];

	foreach ($fields as $field) {
		if (!is_array($field) || empty($field['name']) || !is_string($field['name'])) {
			continue;
		}

		$entry = [
			'name' => $field['name'],
			'type' => isset($field['type']) && is_string($field['type']) ? $field['type'] : 'text',
		];

		if (!empty($field['sub_fields']) && is_array($field['sub_fields'])) {
			$entry['sub_fields'] = cwt_field_schema($field['sub_fields']);
		}

		$schema[] = $entry;
	}

	return $schema;
}

function cwt_key_part(string $value): string {
	$value = strtolower($value);
	$value = str_replace('-', '_', $value);

	return preg_replace('/[^a-z0-9_]/', '', $value) ?? '';
}

/**
 * @param array<int, array<string, mixed>> $fields
 * @return array<int, array<string, mixed>>
 */
function cwt_assign_keys(array $fields, string $prefix): array {
	$assigned = [];

	foreach ($fields as $field) {
		if (!is_array($field) || empty($field['name']) || !is_string($field['name'])) {
			continue;
		}

		$field['key'] = 'field_' . $prefix . '_' . $field['name'];

		if (!empty($field['sub_fields']) && is_array($field['sub_fields'])) {
			$field['sub_fields'] = cwt_assign_keys($field['sub_fields'], $prefix . '_' . $field['name']);
		}

		$assigned[] = $field;
	}

	return $assigned;
}

/**
 * Page block. Fields are nested in one group so REST exposes them as acf.{name}.
 *
 * @param array{page: string, name: string, title?: string, menu_order?: int, fields: array<int, array<string, mixed>>} $config
 * @return array<string, mixed>
 */
function cwt_block(array $config): array {
	$page = $config['page'];
	$name = $config['name'];
	$title = $config['title'] ?? ucwords(str_replace(['_', '-'], ' ', $page . ' ' . $name));
	$prefix = cwt_key_part($page) . '_' . cwt_key_part($name);

	cwt_register_block_meta([
		'location' => 'page',
		'page' => $page,
		'name' => $name,
		'title' => $title,
		'rest' => 'acf.' . $name,
		'schema' => cwt_field_schema($config['fields']),
	]);

	return [
		'key' => 'group_' . $prefix,
		'title' => $title,
		'fields' => [
			[
				'key' => 'field_' . $prefix,
				'label' => $title,
				'name' => $name,
				'type' => 'group',
				'layout' => 'block',
				'sub_fields' => cwt_assign_keys($config['fields'], $prefix),
			],
		],
		'location' => [
			[
				[
					'param' => 'page_slug',
					'operator' => '==',
					'value' => $page,
				],
			],
		],
		'menu_order' => $config['menu_order'] ?? 0,
		'position' => 'acf_after_title',
		'style' => 'default',
		'label_placement' => 'top',
		'instruction_placement' => 'label',
		'hide_on_screen' => [
			'the_content',
			'excerpt',
			'discussion',
			'comments',
			'author',
			'format',
			'categories',
			'tags',
			'send-trackbacks',
		],
		'active' => true,
		'show_in_rest' => 1,
	];
}

/**
 * Fields for the Site options screen.
 * wrap=false keeps the keys at the root of /portfolio/v1/options (job, email, ...).
 * wrap=true nests them under {name}, which is what the block script generates.
 *
 * @param array{name: string, title?: string, wrap?: bool, menu_order?: int, fields: array<int, array<string, mixed>>} $config
 * @return array<string, mixed>
 */
function cwt_options(array $config): array {
	$name = $config['name'];
	$title = $config['title'] ?? ucwords(str_replace(['_', '-'], ' ', $name));
	$wrap = $config['wrap'] ?? true;
	$prefix = 'options_' . cwt_key_part($name);
	$fields = cwt_assign_keys($config['fields'], $prefix);

	if ($wrap) {
		$fields = [
			[
				'key' => 'field_' . $prefix,
				'label' => $title,
				'name' => $name,
				'type' => 'group',
				'layout' => 'block',
				'sub_fields' => $fields,
			],
		];
	}

	cwt_register_block_meta([
		'location' => 'options',
		'page' => 'options',
		'name' => $name,
		'title' => $title,
		'rest' => $wrap ? $name : 'portfolio/v1/options',
	]);

	return [
		'key' => 'group_' . $prefix,
		'title' => $title,
		'fields' => $fields,
		'location' => [
			[
				[
					'param' => 'options_page',
					'operator' => '==',
					'value' => 'site-options',
				],
			],
		],
		'menu_order' => $config['menu_order'] ?? 0,
		'position' => 'normal',
		'style' => 'default',
		'label_placement' => 'top',
		'instruction_placement' => 'label',
		'active' => true,
		'show_in_rest' => 1,
	];
}

/**
 * @param array<string, mixed> $defaults
 * @param array<string, mixed> $extra
 * @return array<string, mixed>
 */
function cwt_field(string $type, string $name, string $label, array $defaults, array $extra): array {
	return array_merge(
		$defaults,
		[
			'label' => $label,
			'name' => $name,
			'type' => $type,
		],
		$extra
	);
}

/**
 * @param array<string, mixed> $extra
 * @return array<string, mixed>
 */
function cwt_text(string $name, string $label, array $extra = []): array {
	return cwt_field('text', $name, $label, [], $extra);
}

/**
 * @param array<string, mixed> $extra
 * @return array<string, mixed>
 */
function cwt_textarea(string $name, string $label, array $extra = []): array {
	return cwt_field('textarea', $name, $label, [
		'rows' => 4,
		'new_lines' => '',
	], $extra);
}

/**
 * @param array<string, mixed> $extra
 * @return array<string, mixed>
 */
function cwt_image(string $name, string $label, array $extra = []): array {
	return cwt_field('image', $name, $label, [
		'return_format' => 'id',
		'preview_size' => 'medium',
		'library' => 'all',
	], $extra);
}

/**
 * @param array<string, mixed> $extra
 * @return array<string, mixed>
 */
function cwt_file(string $name, string $label, array $extra = []): array {
	return cwt_field('file', $name, $label, [
		'return_format' => 'id',
		'library' => 'all',
	], $extra);
}

/**
 * @param array<string, mixed> $extra
 * @return array<string, mixed>
 */
function cwt_link(string $name, string $label, array $extra = []): array {
	return cwt_field('link', $name, $label, [
		'return_format' => 'array',
	], $extra);
}

/**
 * @param array<string, mixed> $extra
 * @return array<string, mixed>
 */
function cwt_url(string $name, string $label, array $extra = []): array {
	return cwt_field('url', $name, $label, [], $extra);
}

/**
 * @param array<string, mixed> $extra
 * @return array<string, mixed>
 */
function cwt_email(string $name, string $label, array $extra = []): array {
	return cwt_field('email', $name, $label, [], $extra);
}

/**
 * @param array<string, mixed> $extra
 * @return array<string, mixed>
 */
function cwt_number(string $name, string $label, array $extra = []): array {
	return cwt_field('number', $name, $label, [], $extra);
}

/**
 * @param array<string, mixed> $extra
 * @return array<string, mixed>
 */
function cwt_true_false(string $name, string $label, array $extra = []): array {
	return cwt_field('true_false', $name, $label, [
		'ui' => 1,
	], $extra);
}

/**
 * @param array<string, mixed> $extra
 * @return array<string, mixed>
 */
function cwt_wysiwyg(string $name, string $label, array $extra = []): array {
	return cwt_field('wysiwyg', $name, $label, [
		'media_upload' => 0,
		'toolbar' => 'basic',
		'tabs' => 'all',
	], $extra);
}

/**
 * @param array<string, string> $choices
 * @param array<string, mixed> $extra
 * @return array<string, mixed>
 */
function cwt_select(string $name, string $label, array $choices, array $extra = []): array {
	return cwt_field('select', $name, $label, [
		'choices' => $choices,
		'return_format' => 'array',
		'ui' => 1,
	], $extra);
}

/**
 * @param array<int, array<string, mixed>> $sub_fields
 * @param array<string, mixed> $extra
 * @return array<string, mixed>
 */
function cwt_repeater(string $name, string $label, array $sub_fields, array $extra = []): array {
	return cwt_field('repeater', $name, $label, [
		'layout' => 'block',
		'button_label' => 'Add ' . strtolower($label),
		'sub_fields' => $sub_fields,
	], $extra);
}
