<?php
/**
 * Work about. REST: acf.work_about
 *
 * @package CodeWithThyjano
 */

defined('ABSPATH') || exit;

return cwt_block([
	'page' => 'work',
	'name' => 'work_about',
	'title' => 'Work — About',
	'menu_order' => 10,
	'fields' => [
		cwt_text('work_about_title', 'Title', ['required' => 1]),
		cwt_textarea('work_about_content', 'Content'),
		cwt_image('work_about_image', 'Image'),
	],
]);
