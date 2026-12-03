<?php
/**
 * Contact form endpoint. Spam is dropped before mail is sent.
 *
 * @package CodeWithThyjano
 */

defined('ABSPATH') || exit;

function cwt_contact_origin_allowed(): bool {
	$origin = get_http_origin();

	if (!is_string($origin) || $origin === '') {
		return false;
	}

	if (preg_match('#^https?://(localhost|127\.0\.0\.1)(:\d+)?$#', $origin)) {
		return true;
	}

	return in_array($origin, cwt_production_origins(), true);
}

function cwt_contact_ip(): string {
	$candidates = [
		$_SERVER['HTTP_CF_CONNECTING_IP'] ?? '',
		$_SERVER['HTTP_X_FORWARDED_FOR'] ?? '',
		$_SERVER['REMOTE_ADDR'] ?? '',
	];

	foreach ($candidates as $candidate) {
		if (!is_string($candidate) || $candidate === '') {
			continue;
		}

		$ip = trim(explode(',', $candidate)[0]);

		if (filter_var($ip, FILTER_VALIDATE_IP)) {
			return $ip;
		}
	}

	return '0.0.0.0';
}

function cwt_contact_token(int $started): string {
	return hash_hmac('sha256', (string) $started, wp_salt('nonce'));
}

function cwt_contact_notification_email(): string {
	if (function_exists('get_field')) {
		$email = get_field('email', 'option');

		if (is_array($email)) {
			$url = isset($email['url']) ? (string) $email['url'] : '';
			$title = isset($email['title']) ? (string) $email['title'] : '';
			$from_url = str_starts_with($url, 'mailto:') ? substr($url, 7) : '';
			$candidate = sanitize_email($from_url !== '' ? $from_url : $title);

			if ($candidate !== '' && is_email($candidate)) {
				return $candidate;
			}
		}
	}

	$admin = sanitize_email((string) get_option('admin_email'));

	return is_email($admin) ? $admin : '';
}

function cwt_contact_single_line(string $value, int $limit): string {
	$value = wp_strip_all_tags($value);
	$value = preg_replace("/[\r\n]+/", ' ', $value) ?? '';
	$value = trim($value);
	$value = str_replace(['"', '<', '>', '\\'], '', $value);

	if (mb_strlen($value) > $limit) {
		$value = mb_substr($value, 0, $limit);
	}

	return $value;
}

add_action('rest_api_init', static function (): void {
	register_rest_route('portfolio/v1', '/contact', [
		[
			'methods' => WP_REST_Server::READABLE,
			'permission_callback' => '__return_true',
			'callback' => static function (): WP_REST_Response {
				if (!cwt_contact_origin_allowed()) {
					return new WP_REST_Response(['message' => 'Origin is not allowed.'], 403);
				}

				$started = time();

				return rest_ensure_response([
					'started' => $started,
					'token' => cwt_contact_token($started),
				]);
			},
		],
		[
			'methods' => WP_REST_Server::CREATABLE,
			'permission_callback' => '__return_true',
			'callback' => 'cwt_handle_contact',
		],
	]);
});

function cwt_handle_contact(WP_REST_Request $request): WP_REST_Response {
	if (!cwt_contact_origin_allowed()) {
		return new WP_REST_Response(['message' => 'Origin is not allowed.'], 403);
	}

	$params = $request->get_json_params();

	if (!is_array($params)) {
		$params = [];
	}

	$ip_key = 'cwt_contact_' . md5(cwt_contact_ip());
	$attempts = (int) get_transient($ip_key);
	$honeypot = isset($params['website']) ? trim((string) $params['website']) : '';

	if ($honeypot !== '') {
		set_transient($ip_key, $attempts + 1, HOUR_IN_SECONDS);

		return rest_ensure_response(['ok' => true]);
	}

	$started = isset($params['started']) ? (int) $params['started'] : 0;
	$token = isset($params['token']) ? (string) $params['token'] : '';
	$now = time();
	$age = $now - $started;

	if ($started < 1 || $age > HOUR_IN_SECONDS || $age < 0 || !hash_equals(cwt_contact_token($started), $token)) {
		return new WP_REST_Response([
			'message' => 'This form expired. Refresh the page and try again.',
		], 400);
	}

	if ($attempts >= 5) {
		return new WP_REST_Response([
			'message' => 'Too many messages. Try again in an hour.',
		], 429);
	}

	if ($age < 3) {
		set_transient($ip_key, $attempts + 1, HOUR_IN_SECONDS);

		return rest_ensure_response(['ok' => true]);
	}

	$name = cwt_contact_single_line((string) ($params['name'] ?? ''), 80);
	$email = sanitize_email((string) ($params['email'] ?? ''));
	$organization = cwt_contact_single_line((string) ($params['organization'] ?? ''), 120);
	$message = trim(wp_strip_all_tags((string) ($params['message'] ?? '')));

	if (mb_strlen($message) > 5000) {
		$message = mb_substr($message, 0, 5000);
	}

	if ($name === '' || !is_email($email) || $message === '') {
		return new WP_REST_Response([
			'message' => 'Add your name, a valid email, and a message.',
		], 400);
	}

	if (preg_match_all('#https?://#i', $message) > 3) {
		set_transient($ip_key, $attempts + 1, HOUR_IN_SECONDS);

		return rest_ensure_response(['ok' => true]);
	}

	$to = cwt_contact_notification_email();

	if ($to === '') {
		return new WP_REST_Response([
			'message' => 'The message could not be sent.',
		], 500);
	}

	$subject = 'Portfolio message from ' . $name;
	$body = "Name: {$name}\nEmail: {$email}\n";

	if ($organization !== '') {
		$body .= "Organization: {$organization}\n";
	}

	$body .= "\n{$message}\n";

	$headers = [
		'Content-Type: text/plain; charset=UTF-8',
		'Reply-To: ' . $name . ' <' . $email . '>',
	];

	$sent = wp_mail($to, $subject, $body, $headers);

	if (!$sent) {
		return new WP_REST_Response([
			'message' => 'The message could not be sent.',
		], 500);
	}

	set_transient($ip_key, $attempts + 1, HOUR_IN_SECONDS);

	return rest_ensure_response(['ok' => true]);
}
