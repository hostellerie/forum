"""Check Forum's shared CSS with real browser layout, without Geeklog DB."""
import os
import shutil
import subprocess
import tempfile
from pathlib import Path

root = Path(__file__).resolve().parents[1]
chrome = os.environ.get('CHROME_BIN') or next(
    (path for name in ('google-chrome', 'chromium', 'chromium-browser')
     if (path := shutil.which(name))), None)
if not chrome:
    raise SystemExit('Chromium/Chrome required for responsive layout regression')
css = (root / 'public_html/forum-layout.css').read_text()
legacy = (root / 'public_html/css/denim/forum.css').read_text()
layout = '''
<div class="forum-layout">
  <div class="forum-toolbar">
    <div class="forum-toolbar-search"><form class="forum-compact-search"><input type="text" placeholder="Rechercher dans tous les forums"><button class="forum-search-button">⌕</button></form></div>
    <div class="forum-toolbar-jump"><select><option>Choisir un forum</option></select></div>
  </div>
  <section class="forum-listing">
    <div class="forum-section-heading"><h2>Category 1</h2><div class="forum-section-actions"><button>⚙</button></div></div>
    <div class="forum-like-sort-mobile">Total Likes: ↑ ↓</div><table class="forum-responsive-table"><thead><tr><th>Forum</th><th class="forum-stat">Sujets</th><th class="forum-stat">Messages</th><th class="forum-stat">Total des J’aime</th><th class="forum-lastpost">Dernier message</th></tr></thead>
      <tbody><tr><td><div class="glforum-record"><span class="glforum-folderimg">■</span><div class="glforum-category-name">Forum avec un titre raisonnablement long<div class="forum-inline-stats">Sujets : 1 · Messages : 1 · Total des J’aime : 10</div></div></div></td><td class="forum-stat">1</td><td class="forum-stat">1</td><td class="forum-stat">10</td><td class="forum-lastpost">Un très long titre de message sans espace : aaaaaaaaaaaaaaaaaaaaaaaaaa</td></tr></tbody>
    </table>
  </section>
  <article>
    <div class="forum-post-header"><div class="forum-post-meta"><span>09/09/26 13:04</span><details class="forum-post-moderation"><summary>⚙</summary><form><select><option>Éditer le message</option></select><button>OK</button></form></details></div></div>
    <div class="forum-post-grid"><aside class="forum-post-sidebar"><div class="forum-post-author"><div class="forum-post-avatar"><img class="userphoto" width="480" height="480" alt="Avatar" src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='480' height='480'%3E%3C/svg%3E"></div><div class="forum-post-author-copy"><h4>Admin</h4><div class="forum-post-author-meta">Site Admin · En ligne</div></div></div></aside><div class="forum-post-content">
    <div class="forum-post-body"><p>Encore un test</p><img width="900" height="400" alt="Large image" src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='900' height='400'%3E%3C/svg%3E"><pre>aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa</pre></div>
    <div class="forum-post-actions"><button>Modifier</button><button>Citer</button></div>
    </div></div>
  </article>
</div>'''
script = '''
const errors = [];
for (const box of document.querySelectorAll('.test-column')) {
 const width = box.clientWidth, post = box.querySelector('.forum-post-avatar'), image = post.querySelector('img');
 const stat = box.querySelector('.forum-stat'), inline = box.querySelector('.forum-inline-stats');
 const section = box.querySelector('.forum-section-heading');
 const title = section.querySelector('h2').getBoundingClientRect(), actions = section.querySelector('.forum-section-actions').getBoundingClientRect();
 function check(condition, message) { if (!condition) errors.push(width + ': ' + message); }
 const author = box.querySelector('.forum-post-sidebar').getBoundingClientRect(), meta = box.querySelector('.forum-post-meta').getBoundingClientRect(), body = box.querySelector('.forum-post-content').getBoundingClientRect();
 check(meta.bottom <= author.top + 1, 'metadata above post');
 if (width > 480) check(Math.abs(author.top - body.top) < 2 && author.right <= body.left + 1 && body.width > author.width * 2, 'profile left of message');
 else check(author.bottom <= body.top + 1, 'profile above message on narrow column');
 check(post.getBoundingClientRect().width === 48 && image.getBoundingClientRect().width <= 48, 'avatar size');
 check(box.scrollWidth <= box.clientWidth + 1, 'horizontal overflow');
 check(box.querySelector('.forum-post-body img').getBoundingClientRect().width <= body.width, 'media overflow');
 check((getComputedStyle(stat).display === 'none') === (width <= 480), 'stats adapt to container');
 check((getComputedStyle(inline).display !== 'none') === (width <= 480), 'inline stats adapt to container');
 check((getComputedStyle(box.querySelector('.forum-like-sort-mobile')).display !== 'none') === (width <= 480), 'mobile likes sorting remains accessible');
 check(Math.abs(title.top - actions.top) < 25, 'title and options stay together');
}
document.body.dataset.result = errors.length ? errors.join('; ') : 'PASS';
'''
document = '<!doctype html><meta charset="utf-8"><style>' + legacy + css + '''
*{box-sizing:border-box} body{font:16px sans-serif} .test-column{margin:8px;border:1px solid #ccc}
img.userphoto{width:480px!important;height:480px!important}
</style>''' + ''.join('<div class="test-column" style="width:%dpx">%s</div>' % (width, layout) for width in (1000, 620, 340)) + '<script>' + script + '</script>'
with tempfile.TemporaryDirectory() as directory:
    fixture = Path(directory) / 'layout.html'
    fixture.write_text(document, encoding='utf-8')
    output = subprocess.run([chrome, '--headless', '--no-sandbox', '--disable-dev-shm-usage',
                             '--window-size=1500,1000', '--dump-dom', fixture.as_uri()],
                            capture_output=True, text=True, timeout=40, check=True)
    if 'data-result="PASS"' not in output.stdout:
        import re
        result = re.search(r'data-result="([^"]*)"', output.stdout)
        raise SystemExit('Responsive regression failed: ' + (result.group(1) if result else output.stderr[-800:]))
print('PASS: 1000px, 620px and 340px columns at the same 1500px viewport')
