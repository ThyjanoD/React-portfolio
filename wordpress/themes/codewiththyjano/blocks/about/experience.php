<?php
/**
 * About experience. REST: acf.about_experience
 *
 * work_tasks is edited as rows and returned to the app as a string array.
 *
 * @package CodeWithThyjano
 */

defined('ABSPATH') || exit;

return cwt_block([
	'page' => 'about',
	'name' => 'about_experience',
	'title' => 'About — Experience',
	'menu_order' => 30,
	'fields' => [
		cwt_text('about_experience_title', 'Title', ['required' => 1]),
		cwt_link('download_cv', 'Download CV'),
		cwt_repeater('work_experience', 'Experience', [
			cwt_text('employment_date', 'Date', ['required' => 1]),
			cwt_text('employer_position', 'Role', ['required' => 1]),
			cwt_repeater('work_tasks', 'Tasks', [
				cwt_text('task', 'Task', ['required' => 1]),
			], [
				'layout' => 'table',
				'button_label' => 'Add task',
			]),
		]),
	],
]);
