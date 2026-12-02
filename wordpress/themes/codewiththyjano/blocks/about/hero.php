<?php
/**
 * About hero. REST: acf.about_hero
 *
 * @package CodeWithThyjano
 */

defined('ABSPATH') || exit;

return cwt_block([
	'page' => 'about',
	'name' => 'about_hero',
	'title' => 'About — Hero',
	'menu_order' => 0,
	'fields' => [
		cwt_textarea('about_hero_title', 'Title', [
			'required' => 1,
			'rows' => 3,
			'instructions' => 'Line breaks stay visible. Wrap a word in [e]like this[/e] for the italic style.',
		]),
		cwt_image('about_hero_image', 'Image'),
	],
]);
