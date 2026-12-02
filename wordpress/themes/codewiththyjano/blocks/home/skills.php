<?php
/**
 * Home skills. REST: acf.skills
 *
 * @package CodeWithThyjano
 */

defined('ABSPATH') || exit;

return cwt_block([
	'page' => 'home',
	'name' => 'skills',
	'title' => 'Home — Skills',
	'menu_order' => 20,
	'fields' => [
		cwt_text('skills_title', 'Title', ['required' => 1]),
		cwt_textarea('skills_content', 'Content'),
		cwt_textarea('skills_outro', 'Outro'),
		cwt_link('skills_cv_download', 'CV download'),
		cwt_repeater('skill', 'Skills', [
			cwt_text('skill_title', 'Title', ['required' => 1]),
			cwt_textarea('skill_content', 'Content'),
		]),
	],
]);
