<?php
/**
 * Public visits land here. The portfolio itself is the React app.
 *
 * @package CodeWithThyjano
 */

defined('ABSPATH') || exit;

?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<main style="font-family: system-ui, sans-serif; max-width: 40rem; margin: 4rem auto; padding: 0 1.5rem; line-height: 1.5;">
	<h1 style="font-size: 1.5rem;"><?php bloginfo('name'); ?></h1>
	<p>This WordPress install is the CMS. The public site is rendered by the React app from the REST API.</p>
	<p><a href="<?php echo esc_url(admin_url()); ?>">Open the editor</a></p>
</main>
<?php wp_footer(); ?>
</body>
</html>
