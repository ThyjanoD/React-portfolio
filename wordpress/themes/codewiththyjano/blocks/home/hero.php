<?php
/**
 * Home hero. REST: acf.hero
 *
 * @package CodeWithThyjano
 */

defined('ABSPATH') || exit;

return cwt_block([
	'page' => 'home',
	'name' => 'hero',
	'title' => 'Home — Hero',
	'menu_order' => 0,
	'fields' => [
		cwt_text('hero_title', 'Title', ['required' => 1]),
		cwt_image('hero_image', 'Image', ['required' => 1]),
	],
]);
