<?php
/**
 * Site-wide fields. REST: /wp-json/portfolio/v1/options
 *
 * Phone and email are link fields. Use tel:+31... and mailto:you@example.com as the URL.
 *
 * @package CodeWithThyjano
 */

defined('ABSPATH') || exit;

return cwt_options([
	'name' => 'site',
	'title' => 'Site',
	'wrap' => false,
	'menu_order' => 0,
	'fields' => [
		cwt_select('job_status', 'Job status', [
			'available' => 'Available',
			'employed' => 'Employed',
			'freelance' => 'Freelance',
			'unavailable' => 'Unavailable',
		], [
			'required' => 1,
			'default_value' => 'available',
			'instructions' => 'The value drives the header color. The label is the text in the header.',
		]),
		cwt_repeater('job', 'Work', [
			cwt_text('company_name', 'Company', ['required' => 1]),
			cwt_textarea('company_content', 'Content'),
			cwt_repeater('tasks', 'Tasks', [
				cwt_text('label', 'Task', ['required' => 1]),
			], [
				'layout' => 'table',
				'button_label' => 'Add task',
			]),
			cwt_text('date', 'Date'),
			cwt_link('preview', 'Preview'),
			cwt_image('image', 'Image', [
				'return_format' => 'array',
				'required' => 1,
			]),
		]),
		cwt_link('instagram', 'Instagram'),
		cwt_link('linkedin', 'LinkedIn'),
		cwt_link('phone_number', 'Phone', [
			'instructions' => 'Set the URL to tel:+31612345678 and the title to the number you want to show.',
		]),
		cwt_link('email', 'Email', [
			'instructions' => 'Set the URL to mailto:you@example.com and the title to the address you want to show.',
		]),
		cwt_link('download_cv', 'Download CV'),
	],
]);
