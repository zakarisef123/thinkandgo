<?php
/**
 * Revue M&A : chaque numéro est un article WordPress (Articles → Ajouter),
 * rangé dans la catégorie de sa langue. La page « Revue M&A » et les cartes
 * de l'accueil les affichent automatiquement, du plus récent au plus ancien.
 */
if (!defined('ABSPATH')) exit;

define('TG_REVUE_CATS', array(
	'fr' => array('slug' => 'revue-ma', 'name' => 'Revue M&A (FR)'),
	'en' => array('slug' => 'revue-ma-en', 'name' => 'Revue M&A (EN)'),
	'de' => array('slug' => 'revue-ma-de', 'name' => 'Revue M&A (DE)'),
));
define('TG_REVUE_IMGS', array('revue-hors-marche', 'revue-cession', 'revue-cross-border', 'revue-valorisation', 'revue-confidentialite'));

function tg_revue_lang_of_post($post) {
	foreach (TG_REVUE_CATS as $lang => $c) {
		if (has_category($c['slug'], $post)) return $lang;
	}
	return null;
}

function tg_page_url($lang, $page, $frag = '') {
	$path = ($lang === 'fr' ? '' : "$lang/") . ($page === 'index' ? '' : "$page/");
	return home_url('/' . $path) . $frag;
}

function tg_revue_num($post) {
	$n = (int) get_post_meta($post->ID, '_tg_num', true);
	if ($n) return $n;
	if (preg_match('/N(?:°|o\.?|r\.?)\s*(\d+)/iu', $post->post_title, $m)) return (int) $m[1];
	return (int) $post->ID;
}

function tg_revue_read($post) {
	$r = (int) get_post_meta($post->ID, '_tg_read', true);
	if ($r) return $r;
	$words = count(preg_split('/\s+/u', trim(wp_strip_all_tags($post->post_content)), -1, PREG_SPLIT_NO_EMPTY));
	return max(2, (int) round($words / 200));
}

function tg_revue_date($post, $lang) {
	$ts = get_post_timestamp($post);
	$d = (int) wp_date('j', $ts);
	$m = (int) wp_date('n', $ts);
	$y = wp_date('Y', $ts);
	$months = array(
		'fr' => array('janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'),
		'en' => array('January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'),
		'de' => array('Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'),
	);
	$name = $months[$lang][$m - 1];
	$text = $lang === 'de' ? "$d. $name $y" : "$d $name $y";
	return array(wp_date('Y-m-d', $ts), $text);
}

function tg_revue_labels($lang, $n, $r) {
	switch ($lang) {
		case 'en': return array("No. $n", "$r min read", 'Talk to us about it');
		case 'de': return array("Nr. $n", "$r Min. Lesezeit", 'Sprechen Sie mit uns darüber');
		default: return array("N°$n", "Lecture $r min", 'En parler avec nous');
	}
}

/* Image : image mise en avant de l'article, sinon une des images de la revue. */
function tg_revue_image($post, $sizes) {
	$thumb = get_post_thumbnail_id($post);
	if ($thumb) {
		return wp_get_attachment_image($thumb, 'large', false, array('sizes' => $sizes, 'loading' => 'lazy', 'alt' => '', 'decoding' => 'async'));
	}
	$img = get_post_meta($post->ID, '_tg_img', true);
	if (!$img || !in_array($img, TG_REVUE_IMGS, true)) $img = TG_REVUE_IMGS[(max(1, tg_revue_num($post)) - 1) % count(TG_REVUE_IMGS)];
	$u = get_template_directory_uri() . '/assets/img/' . $img;
	return '<picture><source type="image/webp" srcset="' . esc_attr("$u-600.webp 600w, $u-1200.webp 1200w") . '" sizes="' . esc_attr($sizes) . '">'
		. '<img src="' . esc_url("$u-600.jpg") . '" srcset="' . esc_attr("$u-600.jpg 600w, $u-1200.jpg 1200w") . '" sizes="' . esc_attr($sizes) . '" alt="" loading="lazy" width="1200" height="672"></picture>';
}

function tg_revue_posts($lang, $limit = -1) {
	return get_posts(array(
		'post_type' => 'post',
		'post_status' => 'publish',
		'category_name' => TG_REVUE_CATS[$lang]['slug'],
		'posts_per_page' => $limit,
		'orderby' => 'date',
		'order' => 'DESC',
		'suppress_filters' => false,
	));
}

function tg_revue_excerpt($post) {
	if (has_excerpt($post)) return $post->post_excerpt;
	return wp_trim_words(wp_strip_all_tags($post->post_content), 30);
}

function tg_revue_body($post) {
	$html = do_blocks($post->post_content);
	return tg_fix_urls($html);
}

/* [tg_revue_articles] : tous les numéros, sur la page Revue M&A. */
add_shortcode('tg_revue_articles', function () {
	$lang = tg_ctx()['lang'];
	$out = '';
	foreach (tg_revue_posts($lang) as $p) {
		$n = tg_revue_num($p);
		list($iso, $date) = tg_revue_date($p, $lang);
		list($num, $read, $back) = tg_revue_labels($lang, $n, tg_revue_read($p));
		$out .= '<article class="article" id="revue-' . $n . '">
          <div class="article__aside reveal">
            <span class="article__img">' . tg_revue_image($p, '(min-width: 1000px) 33vw, 100vw') . '</span>
            <p class="label">' . esc_html($num) . ' · ' . esc_html($read) . '</p>
            <p class="article__date"><time datetime="' . esc_attr($iso) . '">' . esc_html($date) . '</time></p>
            <h2 class="h2">' . esc_html($p->post_title) . '</h2>
            <p>' . wp_kses_post(tg_revue_excerpt($p)) . '</p>
          </div>
          <div class="prose reveal" data-delay="1">
            ' . tg_revue_body($p) . '
            <p class="back"><a class="arrow-link" href="' . esc_url(tg_page_url($lang, 'contact')) . '">' . esc_html($back) . ' <svg aria-hidden="true"><use href="#i-arrow"/></svg></a></p>
          </div>
        </article>
        ';
	}
	return $out;
});

/* [tg_revue_cards] : les 3 derniers numéros, sur l'accueil. */
add_shortcode('tg_revue_cards', function () {
	$lang = tg_ctx()['lang'];
	$out = '';
	foreach (tg_revue_posts($lang, 3) as $p) {
		$n = tg_revue_num($p);
		list($iso, $date) = tg_revue_date($p, $lang);
		list($num, $read) = tg_revue_labels($lang, $n, tg_revue_read($p));
		$out .= '<li class="pub">
            <a class="pub__link" href="' . esc_url(tg_page_url($lang, 'revue', '#revue-' . $n)) . '">
              <span class="pub__img">' . tg_revue_image($p, '(min-width: 900px) 470px, 80vw') . '</span>
              <span class="pub__body">
                <span class="pub__meta"><time class="pub__num" datetime="' . esc_attr($iso) . '">' . esc_html($date) . '</time><b>' . esc_html($num) . '</b><span>' . esc_html($read) . '</span></span>
                <span class="pub__title">' . esc_html($p->post_title) . '</span>
                <span class="pub__excerpt">' . wp_kses_post(tg_revue_excerpt($p)) . '</span>
              </span>
            </a>
          </li>
          ';
	}
	return $out;
});

/* Un numéro ouvert seul (ou la catégorie) renvoie vers sa place dans la page Revue M&A. */
add_action('template_redirect', function () {
	if (is_singular('post')) {
		$p = get_queried_object();
		$lang = tg_revue_lang_of_post($p);
		if ($lang) {
			wp_safe_redirect(tg_page_url($lang, 'revue', '#revue-' . tg_revue_num($p)), 301);
			exit;
		}
	}
	if (is_category()) {
		foreach (TG_REVUE_CATS as $lang => $c) {
			if (is_category($c['slug'])) {
				wp_safe_redirect(tg_page_url($lang, 'revue'), 301);
				exit;
			}
		}
	}
});

/* ------------------------------------------------------------------ import des numéros existants */
function tg_revue_install($deadline) {
	$data = json_decode(file_get_contents(get_template_directory() . '/content/revue.json'), true);
	$cats = array();
	foreach (TG_REVUE_CATS as $lang => $c) {
		$t = get_term_by('slug', $c['slug'], 'category');
		if (!$t) {
			$r = wp_insert_term($c['name'], 'category', array('slug' => $c['slug']));
			if (is_wp_error($r)) return false;
			$cats[$lang] = (int) $r['term_id'];
		} else {
			$cats[$lang] = (int) $t->term_id;
		}
	}
	foreach ($data as $lang => $issues) {
		foreach ($issues as $a) {
			if (time() > $deadline) return false;
			$key = $lang . '/' . $a['num'];
			$found = get_posts(array('post_type' => 'post', 'post_status' => 'any', 'meta_key' => '_tg_revue', 'meta_value' => $key, 'fields' => 'ids', 'posts_per_page' => 1));
			if ($found) continue;
			$content = str_replace('/wp-content/themes/thinkgo/', wp_make_link_relative(get_template_directory_uri()) . '/', $a['content']);
			$id = wp_insert_post(wp_slash(array(
				'post_type' => 'post',
				'post_status' => 'publish',
				'post_title' => $a['title'],
				'post_name' => sanitize_title(($lang === 'fr' ? 'revue-ma-thinkgo-n' : "revue-ma-thinkgo-$lang-n") . $a['num']),
				'post_excerpt' => html_entity_decode($a['teaser'], ENT_QUOTES, 'UTF-8'),
				'post_content' => $content,
				'post_date' => $a['iso'] . ' 08:00:00',
				'post_category' => array($cats[$lang]),
				'comment_status' => 'closed',
				'ping_status' => 'closed',
			)));
			if (is_wp_error($id) || !$id) return false;
			update_post_meta($id, '_tg_revue', $key);
			update_post_meta($id, '_tg_num', $a['num']);
			update_post_meta($id, '_tg_read', $a['read']);
			update_post_meta($id, '_tg_img', $a['img']);
		}
	}
	return true;
}
