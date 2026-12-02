<?php
/**
 * Home about. REST: acf.about
 *
 * @package CodeWithThyjano
 */

defined('ABSPATH') || exit;

return cwt_block([
	'page' => 'home',
	'name' => 'about',
	'title' => 'Home — About',
	'menu_order' => 10,
	'fields' => [
		cwt_text('title', 'Title', ['required' => 1]),
		cwt_textarea('content', 'Content', ['required' => 1]),
		cwt_image('image', 'Image', ['required' => 1]),
	],
]);
