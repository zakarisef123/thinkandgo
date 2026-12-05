<?php $tg = tg_ctx(); ?><!DOCTYPE html>
<html lang="<?php echo esc_attr(tg_html_lang()); ?>">
<head>
<?php if ($tg['known']) : echo tg_partial('head'); else : ?>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php if (!tg_seo_plugin()) : ?><title><?php echo esc_html(wp_get_document_title()); ?></title><?php endif; ?>
<meta name="theme-color" content="#0f1114">
<link rel="icon" type="image/png" sizes="32x32" href="<?php echo esc_url(get_template_directory_uri() . '/assets/img/favicon-32.png'); ?>">
<script>document.documentElement.classList.add('js');</script>
<?php endif; ?>
<?php wp_head(); ?>
</head>
<body data-page="<?php echo esc_attr($tg['known'] ? $tg['slug'] : 'page'); ?>"<?php if (is_admin_bar_showing()) echo ' class="admin-bar"'; ?>>
<?php wp_body_open(); ?>
<?php echo tg_partial('header'); ?>
