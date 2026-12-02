#!/usr/bin/env php
<?php
/**
 * Scaffolds an ACF block for the headless theme and a matching TypeScript type.
 *
 * Usage:
 *   php wordpress/scripts/make-block.php <page> <name> [--title="Title"] [--fields="title:text,image:image"]
 *   npm run make:block -- home quote --fields="quote:textarea,author:text"
 *
 * Field types:
 *   text, textarea, image, file, link, url, email, number, true_false, wysiwyg
 *   select[available|Available,employed|Employed]
 *   repeater[title:text,body:textarea]
 *
 * Page blocks show up as page.acf.<name> on the WordPress page with that slug.
 * Options blocks (page "options") show up on /portfolio/v1/options under <name>.
 */

declare(strict_types=1);

const CWT_FIELD_TYPES = [
	'text',
	'textarea',
	'image',
	'file',
	'link',
	'url',
	'email',
	'number',
	'true_false',
	'wysiwyg',
	'select',
	'repeater',
];

main($argv);

/**
 * @param string[] $argv
 */
function main(array $argv): void {
	try {
		$parsed = cwt_parse_args(array_slice($argv, 1));

		if ($parsed['help'] || $parsed['page'] === null || $parsed['name'] === null) {
			fwrite(STDOUT, cwt_help());
			exit($parsed['help'] ? 0 : 1);
		}

		$page = cwt_validate_page($parsed['page']);
		$name = cwt_validate_name($parsed['name']);
		$fields = $parsed['fields'] === ''
			? [
				['name' => 'title', 'type' => 'text'],
				['name' => 'content', 'type' => 'textarea'],
			]
			: cwt_parse_fields($parsed['fields']);

		if ($fields === []) {
			throw new InvalidArgumentException('Geef minstens één veld mee via --fields.');
		}

		$is_options = $page === 'options';
		$title = $parsed['title'] !== ''
			? $parsed['title']
			: ucwords(str_replace(['_', '-'], ' ', $page)) . ' — ' . cwt_label($name);

		$theme_dir = dirname(__DIR__) . '/themes/codewiththyjano';
		$block_dir = $theme_dir . '/blocks/' . $page;
		$block_file = $block_dir . '/' . str_replace('_', '-', $name) . '.php';
		$repo_root = dirname(__DIR__, 2);
		$type_dir = $repo_root . '/src/services/api/blocks/' . $page;
		$type_file = $type_dir . '/' . str_replace('_', '-', $name) . '.ts';

		if (is_file($block_file)) {
			throw new RuntimeException("Blok bestaat al: {$block_file}");
		}

		$menu_order = cwt_next_menu_order($block_dir);
		$php = $is_options
			? cwt_options_php($name, $title, $fields, $menu_order)
			: cwt_page_php($page, $name, $title, $fields, $menu_order);
		$ts = cwt_typescript($page, $name, $title, $fields, $is_options);

		if (!is_dir($block_dir) && !mkdir($block_dir, 0755, true) && !is_dir($block_dir)) {
			throw new RuntimeException("Kon map niet maken: {$block_dir}");
		}

		if (file_put_contents($block_file, $php) === false) {
			throw new RuntimeException("Kon blok niet schrijven: {$block_file}");
		}

		$type_written = false;

		if (is_file($type_file)) {
			fwrite(STDOUT, "TypeScript-type bestond al en is niet aangepast:\n  {$type_file}\n");
		} else {
			if (!is_dir($type_dir) && !mkdir($type_dir, 0755, true) && !is_dir($type_dir)) {
				throw new RuntimeException("Kon map niet maken: {$type_dir}");
			}

			if (file_put_contents($type_file, $ts) === false) {
				throw new RuntimeException("Kon type niet schrijven: {$type_file}");
			}

			$type_written = true;
		}

		$rest = $is_options
			? "/wp-json/portfolio/v1/options → {$name}"
			: "/wp-json/wp/v2/pages?slug={$page} → acf.{$name}";

		fwrite(STDOUT, "Blok toegevoegd.\n\n");
		fwrite(STDOUT, "  PHP  {$block_file}\n");

		if ($type_written) {
			fwrite(STDOUT, "  Type {$type_file}\n");
		}

		fwrite(STDOUT, "\nREST: {$rest}\n");

		if (!$is_options) {
			fwrite(STDOUT, "\nZorg dat er een gepubliceerde WordPress-pagina is met slug \"{$page}\".\n");
			fwrite(STDOUT, "Lees het blok in de React-pagina als page.acf.{$name}.\n");
		} else {
			fwrite(STDOUT, "\nHet blok staat op Site options en komt terug onder \"{$name}\".\n");
		}
	} catch (InvalidArgumentException | RuntimeException $exception) {
		fwrite(STDERR, $exception->getMessage() . "\n\n");
		fwrite(STDERR, cwt_help());
		exit(1);
	}
}

function cwt_help(): string {
	return <<<HELP
Gebruik:
  npm run make:block -- <pagina> <blok> [--title="Titel"] [--fields="title:text,image:image"]

Voorbeelden:
  npm run make:block -- home quote --fields="quote:textarea,author:text"
  npm run make:block -- about clients --fields="title:text,logos:repeater[name:text,url:url]"
  npm run make:block -- options announcement --fields="text:textarea"

Veldtypes:
  text, textarea, image, file, link, url, email, number, true_false, wysiwyg
  select[available|Available,employed|Employed]
  repeater[title:text,body:textarea]

Een paginablok komt in de REST-response als acf.<blok>.
Een options-blok komt in /portfolio/v1/options onder <blok>.
Zonder --fields krijg je title (text) en content (textarea).

HELP;
}

/**
 * @param string[] $args
 * @return array{help: bool, page: ?string, name: ?string, title: string, fields: string}
 */
function cwt_parse_args(array $args): array {
	$positional = [];
	$options = [
		'title' => '',
		'fields' => '',
	];
	$help = false;

	foreach ($args as $arg) {
		if ($arg === '--help' || $arg === '-h') {
			$help = true;
			continue;
		}

		if (!str_starts_with($arg, '--')) {
			$positional[] = $arg;
			continue;
		}

		$body = substr($arg, 2);

		if (!str_contains($body, '=')) {
			throw new InvalidArgumentException("Optie --{$body} heeft een waarde nodig.");
		}

		[$key, $value] = explode('=', $body, 2);

		if (!array_key_exists($key, $options)) {
			throw new InvalidArgumentException("Onbekende optie --{$key}.");
		}

		$options[$key] = $value;
	}

	return [
		'help' => $help,
		'page' => $positional[0] ?? null,
		'name' => $positional[1] ?? null,
		'title' => $options['title'],
		'fields' => $options['fields'],
	];
}

function cwt_validate_page(string $page): string {
	if (!preg_match('/^[a-z][a-z0-9_-]*$/', $page)) {
		throw new InvalidArgumentException('Paginanaam moet beginnen met een letter en mag alleen kleine letters, cijfers, _ en - bevatten.');
	}

	return $page;
}

function cwt_validate_name(string $name): string {
	if (!preg_match('/^[a-z][a-z0-9_]*$/', $name)) {
		throw new InvalidArgumentException('Bloknaam moet snake_case zijn, bijvoorbeeld quote of full_width_text.');
	}

	return $name;
}

/**
 * @return array<int, array<string, mixed>>
 */
function cwt_parse_fields(string $input): array {
	$input = trim($input);
	$fields = [];
	$length = strlen($input);
	$index = 0;

	while ($index < $length) {
		if ($input[$index] === ',' || ctype_space($input[$index])) {
			$index++;
			continue;
		}

		$name = '';

		while ($index < $length && $input[$index] !== ':') {
			$name .= $input[$index];
			$index++;
		}

		$name = trim($name);

		if ($index >= $length || $input[$index] !== ':') {
			throw new InvalidArgumentException("Veld \"{$name}\" mist een type. Gebruik naam:type.");
		}

		$index++;
		$type = '';

		while ($index < $length && $input[$index] !== ',' && $input[$index] !== '[') {
			$type .= $input[$index];
			$index++;
		}

		$type = trim($type);
		cwt_validate_name($name);

		if (!in_array($type, CWT_FIELD_TYPES, true)) {
			throw new InvalidArgumentException("Onbekend veldtype \"{$type}\" voor {$name}.");
		}

		$field = [
			'name' => $name,
			'type' => $type,
		];

		if ($index < $length && $input[$index] === '[') {
			$index++;
			$depth = 1;
			$inner = '';

			while ($index < $length && $depth > 0) {
				$char = $input[$index];

				if ($char === '[') {
					$depth++;
				} elseif ($char === ']') {
					$depth--;
				}

				if ($depth > 0) {
					$inner .= $char;
				}

				$index++;
			}

			if ($depth !== 0) {
				throw new InvalidArgumentException("Haakje niet gesloten bij veld {$name}.");
			}

			if ($type === 'repeater') {
				$nested = cwt_parse_fields($inner);

				if ($nested === []) {
					throw new InvalidArgumentException("Repeater {$name} heeft subvelden nodig.");
				}

				$field['fields'] = $nested;
			} elseif ($type === 'select') {
				$field['choices'] = cwt_parse_choices($inner);

				if ($field['choices'] === []) {
					throw new InvalidArgumentException("Select {$name} heeft keuzes nodig.");
				}
			} else {
				throw new InvalidArgumentException("Veldtype {$type} gebruikt geen [...].");
			}
		} elseif ($type === 'repeater' || $type === 'select') {
			throw new InvalidArgumentException("Veld {$name} ({$type}) heeft opties tussen [] nodig.");
		}

		$fields[] = $field;
	}

	return $fields;
}

/**
 * @return array<string, string>
 */
function cwt_parse_choices(string $input): array {
	$choices = [];

	foreach (explode(',', $input) as $part) {
		$part = trim($part);

		if ($part === '') {
			continue;
		}

		if (str_contains($part, '|')) {
			[$value, $label] = explode('|', $part, 2);
			$value = trim($value);
			$label = trim($label);
		} else {
			$value = $part;
			$label = cwt_label($part);
		}

		if (!preg_match('/^[a-z0-9_-]+$/', $value)) {
			throw new InvalidArgumentException("Select-waarde \"{$value}\" mag alleen kleine letters, cijfers, _ en - bevatten.");
		}

		$choices[$value] = $label;
	}

	return $choices;
}

function cwt_label(string $name): string {
	return ucwords(str_replace(['_', '-'], ' ', $name));
}

function cwt_next_menu_order(string $directory): int {
	if (!is_dir($directory)) {
		return 0;
	}

	$files = glob($directory . '/*.php');

	if (!is_array($files)) {
		return 0;
	}

	return count($files) * 10;
}

function cwt_php_string(string $value): string {
	return "'" . str_replace(['\\', "'"], ['\\\\', "\\'"], $value) . "'";
}

/**
 * @param array<string, string> $choices
 */
function cwt_php_array(array $choices, int $indent): string {
	$pad = str_repeat("\t", $indent);
	$lines = ['['];

	foreach ($choices as $value => $label) {
		$lines[] = $pad . "\t" . cwt_php_string((string) $value) . ' => ' . cwt_php_string((string) $label) . ',';
	}

	$lines[] = $pad . ']';

	return implode("\n", $lines);
}

/**
 * @param array<string, mixed> $field
 */
function cwt_php_field(array $field, int $indent, bool $options): string {
	$pad = str_repeat("\t", $indent);
	$name = cwt_php_string((string) $field['name']);
	$label = cwt_php_string(cwt_label((string) $field['name']));
	$type = (string) $field['type'];

	switch ($type) {
		case 'text':
			return "{$pad}cwt_text({$name}, {$label})";
		case 'textarea':
			return "{$pad}cwt_textarea({$name}, {$label})";
		case 'image':
			if ($options) {
				return "{$pad}cwt_image({$name}, {$label}, ['return_format' => 'array'])";
			}

			return "{$pad}cwt_image({$name}, {$label})";
		case 'file':
			if ($options) {
				return "{$pad}cwt_file({$name}, {$label}, ['return_format' => 'array'])";
			}

			return "{$pad}cwt_file({$name}, {$label})";
		case 'link':
			return "{$pad}cwt_link({$name}, {$label})";
		case 'url':
			return "{$pad}cwt_url({$name}, {$label})";
		case 'email':
			return "{$pad}cwt_email({$name}, {$label})";
		case 'number':
			return "{$pad}cwt_number({$name}, {$label})";
		case 'true_false':
			return "{$pad}cwt_true_false({$name}, {$label})";
		case 'wysiwyg':
			return "{$pad}cwt_wysiwyg({$name}, {$label})";
		case 'select':
			$choices = cwt_php_array($field['choices'], $indent);

			return "{$pad}cwt_select({$name}, {$label}, {$choices})";
		case 'repeater':
			$subs = [];

			foreach ($field['fields'] as $sub) {
				$subs[] = cwt_php_field($sub, $indent + 1, $options);
			}

			$inner = implode(",\n", $subs);

			return "{$pad}cwt_repeater({$name}, {$label}, [\n{$inner},\n{$pad}])";
		default:
			throw new InvalidArgumentException("Onbekend veldtype {$type}.");
	}
}

/**
 * @param array<int, array<string, mixed>> $fields
 */
function cwt_field_body(array $fields, bool $options): string {
	$lines = [];

	foreach ($fields as $field) {
		$lines[] = cwt_php_field($field, 2, $options);
	}

	return implode(",\n", $lines);
}

/**
 * @param array<int, array<string, mixed>> $fields
 */
function cwt_page_php(string $page, string $name, string $title, array $fields, int $menu_order): string {
	$body = cwt_field_body($fields, false);
	$page_php = cwt_php_string($page);
	$name_php = cwt_php_string($name);
	$title_php = cwt_php_string($title);

	return <<<PHP
<?php
/**
 * {$title}. REST: acf.{$name}
 *
 * @package CodeWithThyjano
 */

defined('ABSPATH') || exit;

return cwt_block([
	'page' => {$page_php},
	'name' => {$name_php},
	'title' => {$title_php},
	'menu_order' => {$menu_order},
	'fields' => [
{$body},
	],
]);

PHP;
}

/**
 * @param array<int, array<string, mixed>> $fields
 */
function cwt_options_php(string $name, string $title, array $fields, int $menu_order): string {
	$body = cwt_field_body($fields, true);
	$name_php = cwt_php_string($name);
	$title_php = cwt_php_string($title);

	return <<<PHP
<?php
/**
 * {$title}. REST: /wp-json/portfolio/v1/options → {$name}
 *
 * @package CodeWithThyjano
 */

defined('ABSPATH') || exit;

return cwt_options([
	'name' => {$name_php},
	'title' => {$title_php},
	'menu_order' => {$menu_order},
	'fields' => [
{$body},
	],
]);

PHP;
}

/**
 * @param array<string, mixed> $field
 */
function cwt_ts_type(array $field, bool $options, int $indent): string {
	$pad = str_repeat(' ', $indent);
	$type = (string) $field['type'];

	switch ($type) {
		case 'image':
			return $options ? '{ id: number; url: string; alt: string }' : 'number';
		case 'file':
			return $options ? '{ id: number; url: string; alt: string }' : 'number';
		case 'link':
			return '{ title: string; url: string; target: string }';
		case 'true_false':
			return 'boolean';
		case 'number':
			return 'number';
		case 'select':
			$values = array_map(
				static fn (string $value): string => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
				array_keys($field['choices'])
			);
			$union = $values === [] ? 'string' : implode(' | ', $values);

			return '{ value: ' . $union . '; label: string }';
		case 'repeater':
			$lines = ['{'];

			foreach ($field['fields'] as $sub) {
				$lines[] = $pad . '    ' . $sub['name'] . ': ' . cwt_ts_type($sub, $options, $indent + 4) . ';';
			}

			$lines[] = $pad . '}[]';

			return implode("\n", $lines);
		default:
			return 'string';
	}
}

function cwt_studly(string $value): string {
	return str_replace(' ', '', ucwords(str_replace(['_', '-'], ' ', $value)));
}

/**
 * @param array<int, array<string, mixed>> $fields
 */
function cwt_typescript(string $page, string $name, string $title, array $fields, bool $options): string {
	$interface = cwt_studly($page) . cwt_studly($name) . 'Block';
	$rest = $options
		? "`{$name}` on `/wp-json/portfolio/v1/options`"
		: "`acf.{$name}` on `/wp-json/wp/v2/pages?slug={$page}`";
	$lines = [
		'/**',
		" * {$title}.",
		" * REST: {$rest}",
		' */',
		"export interface {$interface} {",
	];

	foreach ($fields as $field) {
		$lines[] = '    ' . $field['name'] . ': ' . cwt_ts_type($field, $options, 4) . ';';
	}

	$lines[] = '}';
	$lines[] = '';

	return implode("\n", $lines);
}
