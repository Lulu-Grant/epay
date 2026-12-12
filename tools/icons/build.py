#!/usr/bin/env python3
"""生成管理后台 / 商户中心用的 Font Awesome 4.7 子集。

只保留代码里实际用到的图标，输出：
  assets/fonts/lp-icons.woff2   字体子集
  assets/css/lp-icons.css       图标样式（字体名仍为 FontAwesome，console.css 里的 content 码点照常可用）
并把引用这两个文件的页面里的 ?v= 版本号更新为新的内容哈希。

新增图标后重新运行：
  pip install fonttools brotli
  python3 tools/icons/build.py
CI 里的 scripts/check-icon-subset.php 会检查是否有图标没进子集。
"""
import hashlib
import io
import os
import re
import sys

from fontTools import subset
from fontTools.ttLib import TTFont

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..'))
FA_DIR = os.path.join(ROOT, 'assets', 'cdn', 'font-awesome', '4.7.0')
OUT_FONT = os.path.join(ROOT, 'assets', 'fonts', 'lp-icons.woff2')
OUT_CSS = os.path.join(ROOT, 'assets', 'css', 'lp-icons.css')
SCAN_DIRS = ['admin', 'user', 'assets/js', 'includes', 'plugins']
SKIP_DIRS = {'vendor', 'cdn', 'kindeditor'}
CONSOLE_CSS = os.path.join(ROOT, 'assets', 'css', 'console.css')
# 引用子集的页面（版本号随内容哈希更新）
PAGES = ['admin/head.php', 'user/head.php', 'user/connect.php', 'user/findpwd.php', 'user/login.php',
         'user/oauth.php', 'user/reg.php', 'user/test.php', 'user/wxlogin.php']
MODIFIERS = {'fw', 'lg', '2x', '3x', '4x', '5x', 'spin', 'pulse', 'stack', 'stack-1x', 'stack-2x', 'li', 'ul',
             'border', 'pull-left', 'pull-right', 'rotate-90', 'rotate-180', 'rotate-270', 'flip-horizontal',
             'flip-vertical', 'inverse'}


def used_names():
    names = set()
    for d in SCAN_DIRS:
        for base, dirs, files in os.walk(os.path.join(ROOT, d)):
            dirs[:] = [x for x in dirs if x not in SKIP_DIRS]
            for f in files:
                if f.endswith(('.php', '.js', '.html')):
                    with open(os.path.join(base, f), encoding='utf-8', errors='ignore') as fh:
                        names.update(re.findall(r'\bfa-([a-z0-9-]+)', fh.read()))
    return names - MODIFIERS


def main():
    css = open(os.path.join(FA_DIR, 'css', 'font-awesome.min.css'), encoding='utf-8').read()
    start = css.index('.fa{')
    icons_at = css.index('.fa-glass:before')
    tail_at = css.index('.sr-only{')
    base = css[start:icons_at] + css[tail_at:]
    # 每个图标占固定宽度：字体到达前后宽度一致，不推动旁边的文字
    base = base.replace('-moz-osx-font-smoothing:grayscale}', '-moz-osx-font-smoothing:grayscale;width:1.28571429em;text-align:center}', 1)

    name_cp = {}
    for selectors, cp in re.findall(r'([^{}]+)\{content:"\\(f[0-9a-f]+)"\}', css[icons_at:tail_at]):
        for sel in selectors.split(','):
            m = re.fullmatch(r'\.fa-([a-z0-9-]+):before', sel.strip())
            if m:
                name_cp[m.group(1)] = cp

    names = used_names()
    unknown = sorted(n for n in names if n not in name_cp)
    names = sorted(n for n in names if n in name_cp)
    css_cps = set(re.findall(r'content:\s*"\\(f[0-9a-f]{3})"', open(CONSOLE_CSS, encoding='utf-8').read()))
    cps = sorted({name_cp[n] for n in names} | css_cps)

    font = TTFont(os.path.join(FA_DIR, 'fonts', 'fontawesome-webfont.ttf'), recalcTimestamp=False)
    opts = subset.Options()
    opts.flavor = 'woff2'
    opts.layout_features = []
    opts.name_IDs = []
    opts.notdef_outline = True
    opts.drop_tables += ['FFTM']
    sub = subset.Subsetter(opts)
    sub.populate(unicodes=[int(c, 16) for c in cps])
    sub.subset(font)
    buf = io.BytesIO()
    font.flavor = 'woff2'
    font.save(buf)
    data = buf.getvalue()

    by_cp = {}
    for n in names:
        by_cp.setdefault(name_cp[n], []).append(n)
    icon_rules = ''.join(
        ','.join('.fa-%s:before' % n for n in by_cp[cp]) + '{content:"\\%s"}' % cp for cp in sorted(by_cp))

    body = base + icon_rules
    ver = hashlib.sha1(data + body.encode()).hexdigest()[:8]
    face = ("@font-face{font-family:'FontAwesome';src:url('/assets/fonts/lp-icons.woff2?v=%s') format('woff2');"
            "font-weight:normal;font-style:normal;font-display:block}" % ver)
    header = ('/* Font Awesome 4.7.0 子集（字体 SIL OFL 1.1，样式 MIT）。由 tools/icons/build.py 生成，'
              '请勿手改。\n * glyphs: %s */\n' % ' '.join(cps))

    os.makedirs(os.path.dirname(OUT_FONT), exist_ok=True)
    with open(OUT_FONT, 'wb') as fh:
        fh.write(data)
    with open(OUT_CSS, 'w', encoding='utf-8', newline='\n') as fh:
        fh.write(header + face + body + '\n')

    for rel in PAGES:
        path = os.path.join(ROOT, rel)
        text = open(path, encoding='utf-8', newline='').read()
        new = re.sub(r'(lp-icons\.(?:css|woff2)\?v=)[0-9a-f]+', r'\g<1>' + ver, text)
        if new != text:
            with open(path, 'w', encoding='utf-8', newline='') as fh:
                fh.write(new)

    print('icons: %d names, %d glyphs, font %d bytes, css %d bytes, v=%s' % (
        len(names), len(cps), len(data), len(header + face + body), ver))
    if unknown:
        print('未在 Font Awesome 4.7 中找到（忽略）：' + ', '.join(unknown))


if __name__ == '__main__':
    sys.exit(main())
