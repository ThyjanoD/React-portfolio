<?php
/**
 * About full-width text. REST: acf.full_width_text
 *
 * @package CodeWithThyjano
 */

defined('ABSPATH') || exit;

return cwt_block([
	'page' => 'about',
	'name' => 'full_width_text',
	'title' => 'About — Full width text',
	'menu_order' => 10,
	'fields' => [
		cwt_text('fw_title', 'Title', ['required' => 1]),
		cwt_textarea('fw_content', 'Content'),
	],
]);
