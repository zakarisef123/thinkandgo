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

define('TG_VERSION', '1.0.0');
define('TG_LANGS', array('fr' => 'fr-CH', 'en' => 'en', 'de' => 'de-CH'));
define('TG_PAGES', array('index', 'acquisition', 'cession', 'revue', 'a-propos', 'contact', 'confidentialite'));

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

/* ------------------------------------------------------------------ création des pages */
function tg_find_page($path) {
	$p = get_page_by_path($path, OBJECT, 'page');
	return $p ? $p : null;
}

function tg_install_pages($force = false) {
	$dir = get_template_directory() . '/content/';
	$meta = json_decode(file_get_contents($dir . 'pages.json'), true);
	$ids = array();
	// 1) pages racines des langues (accueil FR = « accueil », EN = « en », DE = « de »)
	$order = array();
	foreach (array('fr', 'en', 'de') as $lang) {
		$order[] = array($lang, 'index');
		foreach (TG_PAGES as $p) if ($p !== 'index') $order[] = array($lang, $p);
	}
	$menu = 0;
	foreach ($order as $item) {
		list($lang, $page) = $item;
		$slug = $page === 'index' ? ($lang === 'fr' ? 'accueil' : $lang) : $page;
		$parent = ($page === 'index' || $lang === 'fr') ? 0 : $ids["$lang/index"];
		$path = $parent ? get_page_uri($parent) . '/' . $slug : $slug;
		$content = file_get_contents($dir . "$lang/$page.html");
		$home = rtrim((string) wp_parse_url(home_url('/'), PHP_URL_PATH), '/');
		$content = str_replace('/wp-content/themes/thinkgo/', wp_make_link_relative(get_template_directory_uri()) . '/', $content);
		if ($home !== '') $content = preg_replace('#\bhref="/(?!/|wp-content/)#', 'href="' . $home . '/', $content);
		$existing = tg_find_page($path);
		if ($existing && get_post_meta($existing->ID, '_tg_page', true)) {
			$ids["$lang/$page"] = $existing->ID;
			if (!$force) continue;
			wp_update_post(wp_slash(array('ID' => $existing->ID, 'post_content' => $content)));
			continue;
		}
		if ($existing) {
			// Une ancienne page occupe déjà cette adresse : on la garde en brouillon, renommée.
			wp_update_post(array('ID' => $existing->ID, 'post_name' => $existing->post_name . '-ancien', 'post_status' => 'draft'));
		}
		$id = wp_insert_post(wp_slash(array(
			'post_type' => 'page',
			'post_status' => 'publish',
			'post_title' => $meta["$lang/$page"]['title'],
			'post_name' => $slug,
			'post_parent' => $parent,
			'post_content' => $content,
			'menu_order' => $menu++,
			'comment_status' => 'closed',
			'ping_status' => 'closed',
		)));
		if (!is_wp_error($id)) {
			update_post_meta($id, '_tg_page', "$lang/$page");
			// Titre et description pour Yoast SEO / Rank Math (modifiables ensuite dans leur encadré).
			update_post_meta($id, '_yoast_wpseo_title', $meta["$lang/$page"]['seo_title']);
			update_post_meta($id, '_yoast_wpseo_metadesc', $meta["$lang/$page"]['desc']);
			update_post_meta($id, 'rank_math_title', $meta["$lang/$page"]['seo_title']);
			update_post_meta($id, 'rank_math_description', $meta["$lang/$page"]['desc']);
			$ids["$lang/$page"] = $id;
		}
	}
	if (!empty($ids['fr/index'])) {
		update_option('show_on_front', 'page');
		update_option('page_on_front', $ids['fr/index']);
	}
	if (!get_option('permalink_structure')) update_option('permalink_structure', '/%postname%/');
	flush_rewrite_rules();
	update_option('tg_installed', TG_VERSION);
}

add_action('after_switch_theme', function () {
	if (current_user_can('unfiltered_html')) tg_install_pages();
});

add_action('admin_notices', function () {
	if (!current_user_can('manage_options')) return;
	if (get_option('tg_installed')) return;
	echo '<div class="notice notice-warning"><p><strong>thinkGo :</strong> les pages du site n’ont pas encore été créées. '
		. '<a class="button button-primary" href="' . esc_url(wp_nonce_url(admin_url('admin-post.php?action=tg_install'), 'tg_install')) . '">Créer les pages</a></p></div>';
});
add_action('admin_post_tg_install', function () {
	if (!current_user_can('unfiltered_html')) wp_die('Droits administrateur requis.');
	check_admin_referer('tg_install');
	tg_install_pages();
	wp_safe_redirect(admin_url('edit.php?post_type=page'));
	exit;
});

/* Les pages créées par le client (hors pages thinkGo) reçoivent une mise en page simple. */
function tg_is_theme_page() {
	return is_singular('page') && get_post_meta(get_queried_object_id(), '_tg_page', true);
}
