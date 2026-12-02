<?php
/**
 * Work hero. REST: acf.work_hero
 *
 * Line breaks and [e]emphasis[/e] are kept as plain text for the React app.
 *
 * @package CodeWithThyjano
 */

defined('ABSPATH') || exit;

return cwt_block([
	'page' => 'work',
	'name' => 'work_hero',
	'title' => 'Work — Hero',
	'menu_order' => 0,
	'fields' => [
		cwt_textarea('work_hero_title', 'Title', [
			'required' => 1,
			'rows' => 3,
			'instructions' => 'Line breaks stay visible. Wrap a word in [e]like this[/e] for the italic style.',
		]),
	],
]);
