<?php
/**
 * About motivation. REST: acf.about_motivation
 *
 * @package CodeWithThyjano
 */

defined('ABSPATH') || exit;

return cwt_block([
	'page' => 'about',
	'name' => 'about_motivation',
	'title' => 'About — Motivation',
	'menu_order' => 20,
	'fields' => [
		cwt_text('about_motivation_title', 'Title', ['required' => 1]),
		cwt_repeater('motivations', 'Motivations', [
			cwt_text('motivation_title', 'Title', ['required' => 1]),
			cwt_textarea('motivation_content', 'Content'),
		]),
	],
]);
