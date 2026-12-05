"""Build the thinkGo WordPress theme + page contents (Gutenberg blocks) from the static site.

usage: build_wp.py <site_dir> <out_dir>
out_dir/thinkgo/            theme (partials per language/page, assets)
out_dir/pages/<lang>/<slug>.html   block content for each page
out_dir/pages.json          page list (lang, slug, title)
"""
import re, os, sys, json, shutil, html as H

SITE, OUT = sys.argv[1], sys.argv[2]
THEME = 'thinkgo'
TURL = f'/wp-content/themes/{THEME}/'
PAGES = ['index', 'acquisition', 'cession', 'revue', 'a-propos', 'contact', 'confidentialite']
LANGS = ['fr', 'en', 'de']
VOID = {'img', 'source', 'br', 'hr', 'input', 'meta', 'link', 'wbr', 'col', 'area', 'base', 'embed', 'track', 'param'}
GROUP_TAGS = {'div', 'section', 'article', 'header', 'aside', 'footer'}
INLINE_OK = {'strong', 'em', 'b', 'i', 'br', 'a', 'small', 'span'}


# ---------------------------------------------------------------- tree
class Node:
    def __init__(self, tag, attrs, start):
        self.tag, self.attrs, self.start, self.end = tag, attrs, start, None
        self.open_end = None
        self.children = []  # Node or (start, end) text spans


def parse_attrs(s):
    return {m.group(1).lower(): (m.group(3) if m.group(3) is not None else (m.group(4) or ''))
            for m in re.finditer(r'([^\s=/>]+)(\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+)))?', s)} if s else {}


def build_tree(doc):
    root = Node('#root', {}, 0)
    stack = [root]
    for m in re.finditer(r'<!--.*?-->|<[^>]+>|[^<]+', doc, re.S):
        t = m.group(0)
        if t.startswith('<!--'):
            continue
        if t.startswith('</'):
            name = t[2:-1].strip().lower()
            while len(stack) > 1:
                n = stack.pop()
                n.end = m.end()
                if n.tag == name:
                    break
            continue
        if t.startswith('<'):
            mm = re.match(r'<([a-zA-Z0-9-]+)(.*?)(/?)>$', t, re.S)
            name = mm.group(1).lower()
            n = Node(name, parse_attrs(mm.group(2)), m.start())
            n.open_end = m.end()
            stack[-1].children.append(n)
            if name in VOID or mm.group(3) == '/':
                n.end = m.end()
            else:
                stack.append(n)
            continue
        stack[-1].children.append((m.start(), m.end()))
    root.end = len(doc)
    return root


def inner(doc, n):
    if not n.children:
        return ''
    return doc[n.open_end:n.end - len(f'</{n.tag}>')]


def inline_only(doc, n):
    for c in n.children:
        if isinstance(c, tuple):
            continue
        if c.tag not in INLINE_OK:
            return False
        if c.tag == 'span' and set(c.attrs) - {'class'}:
            return False
        if c.tag == 'a' and set(c.attrs) - {'href', 'target', 'rel', 'class'}:
            return False
        if not inline_only(doc, c):
            return False
    return True


def ws(doc, span):
    return not doc[span[0]:span[1]].strip()


# ---------------------------------------------------------------- blocks
def jattrs(d):
    if not d:
        return ''
    s = json.dumps(d, ensure_ascii=False, separators=(',', ':'))
    s = s.replace('--', '\\u002d\\u002d').replace('<', '\\u003c').replace('>', '\\u003e').replace('&', '\\u0026')
    return ' ' + s


def cls_of(n, extra=()):
    c = n.attrs.get('class', '').split()
    d = n.attrs.get('data-delay')
    if d:
        c.append(f'tg-d{d}')
    return ' '.join(list(extra) + c)


def attrs_ok(n, allowed):
    return not (set(n.attrs) - allowed)


def convert(doc, n, out):
    """Append blocks for node n to out (list of (kind, text)). kind 'html' blocks are merged later."""
    t = n.tag
    if t == 'tg-sc':
        out.append(('h', '[' + n.attrs['data-sc'] + ']'))
        return
    base_ok = {'class', 'id', 'data-delay'}
    if t in ('p',) and attrs_ok(n, base_ok) and inline_only(doc, n):
        c = cls_of(n)
        a = {'className': c} if c else {}
        idp = f' id="{n.attrs["id"]}"' if 'id' in n.attrs else ''
        cp = f' class="{c}"' if c else ''
        out.append(('b', f'<!-- wp:paragraph{jattrs(a)} -->\n<p{cp}{idp}>{inner(doc, n)}</p>\n<!-- /wp:paragraph -->'))
        return
    if re.fullmatch(r'h[1-6]', t) and attrs_ok(n, base_ok) and inline_only(doc, n):
        lvl = int(t[1])
        c = cls_of(n)
        a = {}
        if lvl != 2:
            a['level'] = lvl
        if c:
            a['className'] = c
        idp = f' id="{n.attrs["id"]}"' if 'id' in n.attrs else ''
        out.append(('b', f'<!-- wp:heading{jattrs(a)} -->\n<{t} class="wp-block-heading{(" " + c) if c else ""}"{idp}>{inner(doc, n)}</{t}>\n<!-- /wp:heading -->'))
        return
    if t in ('ul', 'ol') and attrs_ok(n, base_ok) and all(
            isinstance(c, tuple) and ws(doc, c) or (not isinstance(c, tuple) and c.tag == 'li' and attrs_ok(c, {'class'}) and inline_only(doc, c))
            for c in n.children):
        c = cls_of(n)
        a = {}
        if t == 'ol':
            a['ordered'] = True
        if c:
            a['className'] = c
        idp = f' id="{n.attrs["id"]}"' if 'id' in n.attrs else ''
        items = []
        for li in n.children:
            if isinstance(li, tuple):
                continue
            lc = li.attrs.get('class', '')
            la = {'className': lc} if lc else {}
            items.append(f'<!-- wp:list-item{jattrs(la)} -->\n<li{(" class=" + chr(34) + lc + chr(34)) if lc else ""}>{inner(doc, li)}</li>\n<!-- /wp:list-item -->')
        out.append(('b', f'<!-- wp:list{jattrs(a)} -->\n<{t} class="wp-block-list{(" " + c) if c else ""}"{idp}>' + '\n'.join(items) + f'</{t}>\n<!-- /wp:list -->'))
        return
    if t in GROUP_TAGS and attrs_ok(n, base_ok) and all(isinstance(c, Node) or ws(doc, c) for c in n.children) and n.children:
        kids = []
        for c in n.children:
            if isinstance(c, Node):
                convert(doc, c, kids)
        # only worth a group if at least one child became an editable block
        if any(k == 'b' for k, _ in kids):
            c = cls_of(n)
            a = {}
            if t != 'div':
                a['tagName'] = t
            if c:
                a['className'] = c
            a['layout'] = {'type': 'default'}
            idp = f' id="{n.attrs["id"]}"' if 'id' in n.attrs else ''
            body = '\n'.join(merge(kids))
            out.append(('b', f'<!-- wp:group{jattrs(a)} -->\n<{t} class="wp-block-group{(" " + c) if c else ""}"{idp}>{body}</{t}>\n<!-- /wp:group -->'))
            return
    out.append(('h', doc[n.start:n.end]))


def merge(blocks):
    res, buf = [], []
    for k, s in blocks:
        if k == 'h':
            buf.append(s)
            continue
        if buf:
            res.append('<!-- wp:html -->\n' + '\n'.join(buf) + '\n<!-- /wp:html -->')
            buf = []
        res.append(s)
    if buf:
        res.append('<!-- wp:html -->\n' + '\n'.join(buf) + '\n<!-- /wp:html -->')
    return res


# ---------------------------------------------------------------- links
def url_for(lang, page, frag=''):
    pre = '' if lang == 'fr' else f'{lang}/'
    path = '/' + pre + ('' if page == 'index' else page + '/')
    return path + frag


def rewrite_links(s, lang):
    def fix(m):
        attr, v = m.group(1), m.group(2)
        if re.match(r'(https?:|mailto:|tel:|#|data:|//)', v):
            return m.group(0)
        if lang != 'fr':
            v2 = v[3:] if v.startswith('../') else v
            if v2.startswith('assets/'):
                return f'{attr}="{TURL}{v2}"'
            mm = re.match(r'(?:(en|de)/)?([\w-]+)\.html(#.*)?$', v2)
            if mm:
                tl = mm.group(1) or ('fr' if v.startswith('../') else lang)
                return f'{attr}="{url_for(tl, mm.group(2), mm.group(3) or "")}"'
            return m.group(0)
        if v.startswith('assets/'):
            return f'{attr}="{TURL}{v}"'
        mm = re.match(r'(?:(en|de)/)?([\w-]+)\.html(#.*)?$', v)
        if mm:
            return f'{attr}="{url_for(mm.group(1) or "fr", mm.group(2), mm.group(3) or "")}"'
        return m.group(0)
    s = re.sub(r'\b(href|src|poster)="([^"]*)"', fix, s)
    # srcset lists
    s = re.sub(r'\b(srcset|imagesrcset)="([^"]*)"', lambda m: f'{m.group(1)}="' + re.sub(r'(^|,\s*)(?:\.\./)?assets/', lambda k: k.group(1) + TURL + 'assets/', m.group(2)) + '"', s)
    s = re.sub(r'url\((["\']?)(?:\.\./)?assets/', lambda m: f'url({m.group(1)}{TURL}assets/', s)
    return s


def extract_articles(content):
    arts = []
    for m in re.finditer(r'<article class="article" id="revue-(\d+)">(.*?)</article>', content, re.S):
        num, a = int(m.group(1)), m.group(2)
        read = int(re.search(r'<p class="label">[^<]*?(\d+)\s*Min', a, re.I).group(1))
        iso = re.search(r'<time datetime="([^"]+)"', a).group(1)
        title = re.search(r'<h2 class="h2">(.*?)</h2>', a, re.S).group(1)
        aside = re.search(r'<div class="article__aside reveal">(.*?)</div>\s*<div class="prose', a, re.S).group(1)
        teaser = re.findall(r'<p>(.*?)</p>', aside, re.S)[-1]
        img = re.search(r'assets/img/([\w-]+?)-600\.jpg', a).group(1)
        prose = re.search(r'<div class="prose reveal" data-delay="1">(.*?)<p class="back">', a, re.S).group(1)
        tree = build_tree(prose)
        blocks = []
        for c in tree.children:
            if isinstance(c, Node):
                convert(prose, c, blocks)
        arts.append({'num': num, 'read': read, 'iso': iso, 'title': H.unescape(title), 'teaser': teaser.strip(),
                     'img': img, 'content': '\n\n'.join(merge(blocks))})
    return arts


# ---------------------------------------------------------------- main
def main():
    tdir = os.path.join(OUT, THEME)
    if os.path.exists(OUT):
        shutil.rmtree(OUT)
    os.makedirs(os.path.join(tdir, 'partials'))
    shutil.copytree(os.path.join(SITE, 'assets'), os.path.join(tdir, 'assets'))
    shutil.copytree(os.path.join(os.path.dirname(os.path.abspath(__file__)), 'theme_src'), tdir, dirs_exist_ok=True)
    css = os.path.join(tdir, 'assets', 'css', 'style.css')
    c = open(css, encoding='utf-8').read()
    c = re.sub(r'\.js \.reveal\[data-delay="(\d)"\]', lambda m: f'.js .reveal[data-delay="{m.group(1)}"], .js .reveal.tg-d{m.group(1)}', c)
    open(css, 'w', encoding='utf-8').write(c)
    pages = []
    revue = {}
    stats = {'b': 0, 'h': 0}
    for lang in LANGS:
        for page in PAGES:
            f = os.path.join(SITE, page + '.html') if lang == 'fr' else os.path.join(SITE, lang, page + '.html')
            doc = open(f, encoding='utf-8').read()
            head = doc[doc.index('<head>') + 6:doc.index('</head>')]
            head = re.sub(r'\s*<link rel="stylesheet"[^>]*>', '', head)  # enqueued by the theme instead
            head = re.sub(r'\s*<link rel="preload"[^>]*>', '', head)
            body_tag = re.search(r'<body[^>]*>', doc).group(0)
            pre = doc[doc.index(body_tag) + len(body_tag):doc.index('<main id="main">')]
            post = doc[doc.index('</main>') + 7:doc.index('<script src=')]
            main_inner = doc[doc.index('<main id="main">') + 16:doc.index('</main>')]
            title = re.search(r'<title>(.*?)</title>', doc).group(1)
            pdir = os.path.join(tdir, 'partials', lang)
            os.makedirs(pdir, exist_ok=True)
            head = re.sub(r'(https://thinkgo\.ch/(?:(?:en|de)/)?)([\w-]+)\.html', r'\1\2/', head)
            open(os.path.join(pdir, f'{page}-head.html'), 'w').write(rewrite_links(head, lang).strip() + '\n')
            open(os.path.join(pdir, f'{page}-header.html'), 'w').write(rewrite_links(pre, lang).strip() + '\n')
            open(os.path.join(pdir, f'{page}-footer.html'), 'w').write(rewrite_links(post, lang).strip() + '\n')
            content = rewrite_links(main_inner, lang)
            if page == 'revue':
                revue[lang] = extract_articles(content)
                a, b = content.index('<article class="article"'), content.rindex('</article>') + len('</article>')
                content = content[:a] + '<tg-sc data-sc="tg_revue_articles"></tg-sc>' + content[b:]
            if page == 'index':
                a = content.index('<ul class="pubs__track">') + len('<ul class="pubs__track">')
                b = content.index('</ul>', a)
                content = content[:a] + '\n          [tg_revue_cards]\n        ' + content[b:]
            tree = build_tree(content)
            blocks = []
            for c in tree.children:
                if isinstance(c, Node):
                    convert(content, c, blocks)
                elif content[c[0]:c[1]].strip():
                    raise SystemExit(f'stray text in {f}')
            res = '\n\n'.join(merge(blocks))
            stats['b'] += res.count('<!-- wp:') - res.count('<!-- wp:html')
            stats['h'] += res.count('<!-- wp:html')
            od = os.path.join(tdir, 'content', lang)
            os.makedirs(od, exist_ok=True)
            open(os.path.join(od, page + '.html'), 'w').write(res + '\n')
            if page == 'index':
                short = {'fr': 'Accueil', 'en': 'English', 'de': 'Deutsch'}[lang]
            elif page == 'confidentialite':
                short = H.unescape(re.search(r'href="[^"]*confidentialite\.html">([^<]+)</a>', doc).group(1))
            else:
                short = H.unescape(re.search(r'class="nav__link[^"]*" href="[^"]*' + page + r'\.html"[^>]*>([^<]+)</a>', doc).group(1))
            desc = re.search(r'<meta name="description" content="([^"]*)"', doc)
            pages.append({'lang': lang, 'page': page, 'title': short, 'body': body_tag,
                          'seo_title': H.unescape(title), 'desc': H.unescape(desc.group(1)) if desc else ''})
    json.dump(revue, open(os.path.join(tdir, 'content', 'revue.json'), 'w'), ensure_ascii=False, indent=1)
    json.dump({f"{p['lang']}/{p['page']}": {'title': p['title'], 'seo_title': p['seo_title'], 'desc': p['desc']} for p in pages}, open(os.path.join(tdir, 'content', 'pages.json'), 'w'), ensure_ascii=False, indent=1)
    print('blocks', stats)


main()
