<?php
/**
 * Headless portfolio theme.
 *
 * Field groups live in /blocks and are loaded on acf/init.
 * Add one with: npm run make:block -- home quote --fields="title:text,body:textarea"
 *
 * @package CodeWithThyjano
 */

defined('ABSPATH') || exit;

define('CWT_THEME_DIR', get_template_directory());
define('CWT_THEME_VERSION', '1.0.0');
define('CWT_CONTENT_VERSION', '1');

require CWT_THEME_DIR . '/inc/fields.php';
require CWT_THEME_DIR . '/inc/setup.php';
require CWT_THEME_DIR . '/inc/cors.php';
require CWT_THEME_DIR . '/inc/blocks.php';
require CWT_THEME_DIR . '/inc/options.php';
require CWT_THEME_DIR . '/inc/rest.php';
require CWT_THEME_DIR . '/inc/contact.php';
