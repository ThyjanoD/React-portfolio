<?php
/**
 * Lets the Vite dev server and the public site read the REST API.
 *
 * @package CodeWithThyjano
 */

defined('ABSPATH') || exit;

/**
 * Extra production origins. Localhost on any port is always allowed.
 *
 * @return string[]
 */
function cwt_production_origins(): array {
	$origins = [
		'https://codewiththyjano.nl',
		'https://www.codewiththyjano.nl',
	];

	$filtered = apply_filters('cwt_allowed_origins', $origins);

	return is_array($filtered) ? $filtered : $origins;
}

add_filter('allowed_http_origin', static function ($origin, $origin_arg) {
	$check = is_string($origin_arg) && $origin_arg !== '' ? $origin_arg : (is_string($origin) ? $origin : '');

	if ($check !== '' && preg_match('#^https?://(localhost|127\.0\.0\.1)(:\d+)?$#', $check)) {
		return $check;
	}

	if ($check !== '' && in_array($check, cwt_production_origins(), true)) {
		return $check;
	}

	return $origin;
}, 10, 2);
