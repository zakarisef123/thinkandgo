<?php
/**
 * Anciennes adresses du site (Divi) → nouvelles pages, en redirection permanente (301).
 * Les anciennes pages restent dans WordPress mais ne sont plus visibles ni listées dans le sitemap.
 */
if (!defined('ABSPATH')) exit;

function tg_old_urls() {
	return array(
		'acquisition-entreprise' => array('fr', 'acquisition', ''),
		'cession-entreprise' => array('fr', 'cession', ''),
		'acquisition-cession-entreprise' => array('fr', 'index', ''),
		'declaration-de-confidentialite' => array('fr', 'confidentialite', ''),
		'politique-de-cookies-ue' => array('fr', 'confidentialite', '#cookies'),
		'contact-ancien' => array('fr', 'contact', ''),
		'contact-ancien-2' => array('fr', 'contact', ''),
		'contacts' => array('fr', 'contact', ''),
		'thinkgo-homepage' => array('en', 'index', ''),
		'business-acquisition' => array('en', 'acquisition', ''),
		'business-sales' => array('en', 'cession', ''),
		'about-us' => array('en', 'a-propos', ''),
		'privacy-statement' => array('en', 'confidentialite', ''),
		'cookie-policy-eu' => array('en', 'confidentialite', '#cookies'),
		'thinkgo-homepage-de' => array('de', 'index', ''),
		'unternehmensakquisition' => array('de', 'acquisition', ''),
		'unternehmensverkauf' => array('de', 'cession', ''),
		'ueber-uns' => array('de', 'a-propos', ''),
		'kontakt' => array('de', 'contact', ''),
		'datenschutzerklaerung' => array('de', 'confidentialite', ''),
		'cookie-richtlinie-eu' => array('de', 'confidentialite', '#cookies'),
	);
}

function tg_request_slug() {
	$path = (string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
	$home = rtrim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
	if ($home !== '' && strpos($path, $home) === 0) $path = substr($path, strlen($home));
	return trim($path, '/');
}

add_action('template_redirect', function () {
	if (is_admin() || (is_singular('page') && get_post_meta(get_queried_object_id(), '_tg_page', true))) return;
	$map = tg_old_urls();
	$slug = tg_request_slug();
	if (!isset($map[$slug]) && preg_match('#^(?:(en|de)/)?(acquisition|cession|revue|a-propos|contact|confidentialite|accueil)-(?:ancien(?:-\d+)?|\d+)$#', $slug, $m)) {
		$map[$slug] = array($m[1] ?: 'fr', $m[2] === 'accueil' ? 'index' : $m[2], '');
	}
	if (isset($map[$slug])) {
		list($lang, $page, $frag) = $map[$slug];
		wp_safe_redirect(tg_page_url($lang, $page, $frag), 301);
		exit;
	}
}, 1);

/* Sitemap Yoast : ni les anciennes pages, ni les numéros de la revue (affichés dans la page Revue M&A). */
function tg_hidden_ids() {
	static $ids = null;
	if ($ids !== null) return $ids;
	global $wpdb;
	$slugs = array_keys(tg_old_urls());
	$in = implode(',', array_fill(0, count($slugs), '%s'));
	$ids = array_map('intval', $wpdb->get_col($wpdb->prepare("SELECT p.ID FROM $wpdb->posts p LEFT JOIN $wpdb->postmeta m ON m.post_id = p.ID AND m.meta_key = '_tg_page' WHERE p.post_type = 'page' AND m.meta_id IS NULL AND p.post_name IN ($in)", $slugs)));
	foreach (TG_REVUE_CATS as $c) {
		$ids = array_merge($ids, get_posts(array('post_type' => 'post', 'category_name' => $c['slug'], 'posts_per_page' => -1, 'fields' => 'ids')));
	}
	return $ids;
}
add_filter('wpseo_exclude_from_sitemap_by_post_ids', function ($ids) { return array_merge((array) $ids, tg_hidden_ids()); });
add_filter('wpseo_exclude_from_sitemap_by_term_ids', function ($ids) {
	foreach (TG_REVUE_CATS as $c) { $t = get_term_by('slug', $c['slug'], 'category'); if ($t) $ids[] = (int) $t->term_id; }
	return $ids;
});
