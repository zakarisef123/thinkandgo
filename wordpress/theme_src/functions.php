<?php
/**
 * Thème thinkGo.
 *
 * Structure :
 *  - partials/{fr,en,de}/{page}-head|header|footer.html : en-tête, menu et pied de page de chaque page ;
 *  - content/{fr,en,de}/{page}.html : contenu initial des pages (blocs Gutenberg), importé à l'activation ;
 *  - assets/ : CSS, JS, polices, images et vidéo.
 * Les pages françaises sont à la racine, les pages anglaises sous la page « en », les allemandes sous « de ».
 */
if (!defined('ABSPATH')) exit;

define('TG_VERSION', '1.1.6');
define('TG_LANGS', array('fr' => 'fr-CH', 'en' => 'en', 'de' => 'de-CH'));
define('TG_PAGES', array('index', 'acquisition', 'cession', 'revue', 'a-propos', 'contact', 'confidentialite'));

require_once __DIR__ . '/inc/revue.php';
require_once __DIR__ . '/inc/redirects.php';

/* ------------------------------------------------------------------ contexte (langue, page) */
function tg_ctx() {
	static $ctx = null;
	if ($ctx !== null) return $ctx;
	$lang = 'fr';
	$slug = 'index';
	if (!is_front_page() && is_page()) {
		$p = get_queried_object();
		$anc = get_post_ancestors($p);
		if ($anc) {
			$top = get_post(end($anc));
			if ($top && isset(TG_LANGS[$top->post_name]) && $top->post_name !== 'fr') $lang = $top->post_name;
			$slug = $p->post_name;
		} elseif ($p->post_name === 'en' || $p->post_name === 'de') {
			$lang = $p->post_name;
		} else {
			$slug = $p->post_name;
		}
	} elseif (!is_front_page()) {
		$slug = '';
	}
	$known = $slug !== '' && file_exists(get_template_directory() . "/partials/$lang/$slug-head.html");
	return $ctx = array('lang' => $lang, 'slug' => $slug, 'known' => $known);
}

function tg_html_lang() {
	$c = tg_ctx();
	return TG_LANGS[$c['lang']];
}

/* Adapte les chemins (/..., /wp-content/themes/thinkgo/...) à l'installation réelle. */
function tg_fix_urls($html) {
	$theme = wp_make_link_relative(get_template_directory_uri()) . '/';
	$html = str_replace('/wp-content/themes/thinkgo/', $theme, $html);
	$home = rtrim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
	if ($home !== '') {
		$html = preg_replace('#\b(href|action)="/(?!/|' . preg_quote(ltrim($home, '/'), '#') . '/|wp-content/)#', '$1="' . $home . '/', $html);
	}
	return $html;
}

function tg_partial($part) {
	$c = tg_ctx();
	$dir = get_template_directory() . '/partials/' . $c['lang'] . '/';
	$file = $dir . ($c['known'] ? $c['slug'] : 'index') . "-$part.html";
	if (!file_exists($file)) return '';
	$html = file_get_contents($file);
	if ($part === 'head' && tg_seo_plugin()) {
		// Yoast SEO / Rank Math gèrent le titre, la description, le canonical et les balises de partage.
		$html = preg_replace(array('#\s*<title>.*?</title>#s', '#\s*<meta name="description"[^>]*>#', '#\s*<link rel="canonical"[^>]*>#', '#\s*<meta (?:property="og:|name="twitter:)[^>]*>#'), '', $html);
	}
	return tg_fix_urls($html);
}

function tg_seo_plugin() {
	return defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION');
}

/* ------------------------------------------------------------------ head, scripts, styles */
add_action('after_setup_theme', function () {
	add_theme_support('editor-styles');
	add_editor_style(array('assets/css/fonts.css', 'assets/css/style.css', 'assets/css/editor.css'));
	add_theme_support('responsive-embeds');
	remove_theme_support('core-block-patterns');
});

add_action('wp_enqueue_scripts', function () {
	$u = get_template_directory_uri();
	wp_enqueue_style('thinkgo-fonts', "$u/assets/css/fonts.css", array(), TG_VERSION);
	wp_enqueue_style('thinkgo', "$u/assets/css/style.css", array('thinkgo-fonts'), TG_VERSION);
	wp_enqueue_script('thinkgo', "$u/assets/js/main.js", array(), TG_VERSION, array('in_footer' => true, 'strategy' => 'defer'));
	// Le site a ses propres styles : on retire ceux des blocs WordPress pour garder un rendu identique.
	foreach (array('wp-block-library', 'wp-block-library-theme', 'global-styles', 'classic-theme-styles', 'core-block-supports') as $h) {
		wp_dequeue_style($h);
		wp_deregister_style($h);
	}
}, 100);
add_filter('should_load_separate_core_block_assets', '__return_false');
add_filter('should_load_block_assets_on_demand', '__return_false');
remove_action('wp_enqueue_scripts', 'wp_enqueue_global_styles');
remove_action('wp_footer', 'wp_enqueue_global_styles', 1);
remove_action('wp_enqueue_scripts', 'wp_enqueue_classic_theme_styles');
add_action('wp_print_styles', function () {
	foreach (array('wp-block-library', 'global-styles', 'core-block-supports', 'wp-img-auto-sizes-contain') as $h) wp_dequeue_style($h);
}, 100);

add_action('wp_head', function () {
	$u = get_template_directory_uri();
	echo '<link rel="preload" href="' . esc_url("$u/assets/fonts/Newsreader-normal-latin.woff2") . '" as="font" type="font/woff2" crossorigin>' . "\n";
	echo '<link rel="preload" href="' . esc_url("$u/assets/fonts/InterTight-normal-latin.woff2") . '" as="font" type="font/woff2" crossorigin>' . "\n";
}, 1);

remove_action('wp_head', 'rel_canonical');
remove_action('wp_head', 'wp_generator');
remove_action('wp_head', 'wp_shortlink_wp_head');
remove_action('wp_head', 'print_emoji_detection_script', 7);
remove_action('wp_print_styles', 'print_emoji_styles');
remove_action('wp_head', 'wp_oembed_add_discovery_links');
add_action('after_setup_theme', function () {
	if (tg_seo_plugin()) add_theme_support('title-tag');
}, 20);
add_action('wp', function () {
	if (!tg_seo_plugin() && tg_ctx()['known']) remove_action('wp_head', '_wp_render_title_tag', 1);
});

/* Contenu : on garde le HTML tel quel (pas de typographie automatique ni d'attributs ajoutés). */
remove_filter('the_content', 'wptexturize');
remove_filter('the_content', 'convert_smilies', 20);
remove_filter('the_content', 'wp_filter_content_tags', 12);
add_filter('the_content', 'tg_fix_urls', 99);

/* Vidéo d'accueil : MP4 avant WebM pour tous les appareils (Safari sur Mac et iPhone lit le MP4
   de façon fiable), avec la version verticale nette pour les téléphones et tablettes tenus droits. */
add_filter('the_content', function ($html) {
	return preg_replace_callback('#(<video class="hero__video"[^>]*>)((?:\s*<source [^>]*>)+)#', function ($m) {
		preg_match_all('#<source [^>]*>#', $m[2], $all);
		$src = $all[0];
		if (!preg_grep('#hero-portrait\.mp4#', $src)) {
			array_unshift($src, '<source src="' . esc_url(get_template_directory_uri() . '/assets/video/hero-portrait.mp4') . '" type="video/mp4" media="(max-aspect-ratio: 4/5)">');
		}
		$mp4 = preg_grep('#type="video/mp4"#', $src);
		$rest = array_diff($src, $mp4);
		usort($mp4, function ($x, $y) { return (strpos($y, 'media=') !== false) - (strpos($x, 'media=') !== false); });
		return $m[1] . implode('', $mp4) . implode('', $rest);
	}, $html);
}, 100);

/* WP Rocket : le thème gère déjà le chargement différé des images (loading="lazy") ;
   on désactive le remplacement des images et le « lazy render » qui modifient l'affichage. */
add_filter('do_rocket_lazyload', '__return_false');
add_filter('do_rocket_lazyload_iframes', '__return_false');
add_filter('rocket_lrc_optimization', '__return_false');
add_filter('rocket_above_the_fold_optimization', '__return_false');

/* ------------------------------------------------------------------ création des pages */
function tg_find_page($path) {
	$p = get_page_by_path($path, OBJECT, 'page');
	return $p ? $p : null;
}

function tg_install_pages($force = false, $deadline = 0) {
	if (!$deadline) $deadline = time() + 20;
	if (function_exists('set_time_limit')) @set_time_limit(120);
	$dir = get_template_directory() . '/content/';
	$meta = json_decode(file_get_contents($dir . 'pages.json'), true);
	$ids = array();
	$order = array();
	foreach (array('fr', 'en', 'de') as $lang) {
		$order[] = array($lang, 'index');
		foreach (TG_PAGES as $p) if ($p !== 'index') $order[] = array($lang, $p);
	}
	$menu = 0;
	$home = rtrim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
	foreach ($order as $item) {
		list($lang, $page) = $item;
		$menu++;
		$slug = $page === 'index' ? ($lang === 'fr' ? 'accueil' : $lang) : $page;
		$parent = ($page === 'index' || $lang === 'fr') ? 0 : (isset($ids["$lang/index"]) ? $ids["$lang/index"] : 0);
		if ($page !== 'index' && $lang !== 'fr' && !$parent) return false;
		$content = file_get_contents($dir . "$lang/$page.html");
		$content = str_replace('/wp-content/themes/thinkgo/', wp_make_link_relative(get_template_directory_uri()) . '/', $content);
		if ($home !== '') $content = preg_replace('#\bhref="/(?!/|wp-content/)#', 'href="' . $home . '/', $content);
		// déjà créée ?
		$mine = get_posts(array('post_type' => 'page', 'post_status' => 'any', 'meta_key' => '_tg_page', 'meta_value' => "$lang/$page", 'posts_per_page' => 1));
		if ($mine) {
			$p = $mine[0];
			$ids["$lang/$page"] = $p->ID;
			$upgrade = in_array($page, array('index', 'revue'), true) && strpos($p->post_content, '[tg_revue_') === false;
			if ($force || $upgrade) {
				if (time() > $deadline) return false;
				wp_update_post(wp_slash(array('ID' => $p->ID, 'post_content' => $content)));
			}
			tg_claim_slug($p->ID, $slug, $parent);
			continue;
		}
		if (time() > $deadline) return false;
		$id = wp_insert_post(wp_slash(array(
			'post_type' => 'page',
			'post_status' => 'publish',
			'post_title' => $meta["$lang/$page"]['title'],
			'post_name' => $slug,
			'post_parent' => $parent,
			'post_content' => $content,
			'menu_order' => $menu,
			'comment_status' => 'closed',
			'ping_status' => 'closed',
		)));
		if (is_wp_error($id) || !$id) return false;
		update_post_meta($id, '_tg_page', "$lang/$page");
		// Titre et description pour Yoast SEO / Rank Math (modifiables ensuite dans leur encadré).
		update_post_meta($id, '_yoast_wpseo_title', $meta["$lang/$page"]['seo_title']);
		update_post_meta($id, '_yoast_wpseo_metadesc', $meta["$lang/$page"]['desc']);
		update_post_meta($id, 'rank_math_title', $meta["$lang/$page"]['seo_title']);
		update_post_meta($id, 'rank_math_description', $meta["$lang/$page"]['desc']);
		tg_claim_slug($id, $slug, $parent);
		$ids["$lang/$page"] = $id;
	}
	if (!empty($ids['fr/index'])) {
		update_option('show_on_front', 'page');
		update_option('page_on_front', $ids['fr/index']);
	}
	if (!get_option('permalink_structure')) update_option('permalink_structure', '/%postname%/');
	return true;
}

/* Donne à la page thinkGo son adresse ; une ancienne page qui l'occupait passe en brouillon (« …-ancien »). */
function tg_claim_slug($id, $slug, $parent) {
	$p = get_post($id);
	if ($p->post_name === $slug) return;
	global $wpdb;
	$others = $wpdb->get_col($wpdb->prepare("SELECT ID FROM $wpdb->posts WHERE post_type = 'page' AND post_name = %s AND post_parent = %d AND ID != %d", $slug, $parent, $id));
	foreach ($others as $o) {
		wp_update_post(array('ID' => (int) $o, 'post_name' => wp_unique_post_slug($slug . '-ancien', (int) $o, 'draft', 'page', $parent), 'post_status' => 'draft'));
	}
	wp_update_post(array('ID' => $id, 'post_name' => $slug));
}

/* Installation / mise à jour du contenu, en plusieurs passes si l'hébergement est lent. */
function tg_run_install($force = false) {
	if (!current_user_can('unfiltered_html')) return false;
	$deadline = time() + 20;
	if (!tg_install_pages($force, $deadline)) return false;
	if (!tg_revue_install($deadline)) return false;
	flush_rewrite_rules();
	update_option('tg_installed', TG_VERSION);
	return true;
}

add_action('after_switch_theme', function () { tg_run_install(); });
add_action('admin_init', function () {
	if (wp_doing_ajax() || get_option('tg_installed') === TG_VERSION) return;
	tg_run_install();
});

add_action('admin_notices', function () {
	if (!current_user_can('manage_options')) return;
	if (get_option('tg_installed') === TG_VERSION) return;
	echo '<div class="notice notice-warning"><p><strong>thinkGo :</strong> la mise en place du contenu n’est pas terminée. '
		. '<a class="button button-primary" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=tg_install'), 'tg_install')) . '">Continuer</a></p></div>';
});
add_action('admin_post_tg_install', function () {
	if (!current_user_can('unfiltered_html')) wp_die('Droits administrateur requis.');
	check_admin_referer('tg_install');
	tg_run_install();
	wp_safe_redirect(admin_url('edit.php?post_type=page'));
	exit;
});

/* Les pages créées par le client (hors pages thinkGo) reçoivent une mise en page simple. */
function tg_is_theme_page() {
	return is_singular('page') && get_post_meta(get_queried_object_id(), '_tg_page', true);
}
