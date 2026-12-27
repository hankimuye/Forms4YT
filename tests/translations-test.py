"""Verify bundled translations, placeholders, WordPress metadata and client lookups."""
import gettext
import json
from pathlib import Path
import re

root = Path('yt-forms')
lang = root / 'languages'
locales = {'nl_NL', 'de_DE', 'es_ES', 'fr_FR', 'pt_PT', 'pt_BR'}
plugin = (root / 'yt-forms.php').read_text()
version = re.search(r"const VERSION = '([^']+)'", plugin).group(1)
assert f' * Version: {version}' in plugin.splitlines()
readme = (root / 'readme.txt').read_text().splitlines()
assert f'Version: {version}' in readme and f'Stable tag: {version}' in readme


def parse(path):
    text = path.read_text(encoding='utf-8')
    entries = re.findall(r'^msgid (".*")\nmsgstr (".*")$', text, re.M)
    data = {json.loads(k): json.loads(v) for k, v in entries}
    assert len(data) == len(entries) == text.count('msgid '), path
    assert 'Project-Id-Version: YT Forms ' + version + '\n' in data.pop(''), path
    return data


def tokens(value):
    return sorted(re.findall(
        r'%(?:[1-9]\d*\$)?[sdf]|\{[ab]\}|\{\{all_fields\}\}|Yes\s*/\s*No|'
        r'YT News|YT Forms|YOOtheme|Cloudflare Turnstile|WordPress|OpenSSL|AES-256-GCM|Turnstile|'
        r'\b(?:SMTP|AJAX|Fileinfo|CSS|CSV|PDF|UTC|JPEG|PNG|JavaScript)\b',
        value.replace(' / ', '/')
    ))


keys = set(parse(lang / 'yt-forms.pot'))
assert {'New field', 'Option 1', 'Option 2', 'Subscribe', 'Sending…'} <= keys
for path in root.rglob('*.php'):
    for key in re.findall(r"visitor_text\(\s*'((?:[^'\\]|\\.)*)'", path.read_text()):
        assert key.replace("\\'", "'") in keys, (path, key)
for filename, pattern in [('contact', r"translate\(form,\s*'([^']+)'"),
                          ('editor', r"\b(?:tr|notify)\(\s*'([^']+)'")]:
    for key in re.findall(pattern, (root / 'assets' / (filename + '.js')).read_text()):
        assert key in keys, (filename, key)

for locale in sorted(locales):
    path = lang / ('yt-forms-' + locale + '.po')
    po = parse(path)
    assert set(po) == keys, (locale, keys.symmetric_difference(po))
    with path.with_suffix('.mo').open('rb') as stream:
        mo = gettext.GNUTranslations(stream)
    assert mo.info()['language'] == locale and mo.charset().lower() == 'utf-8'
    assert mo.plural(0) == (0 if locale in ('fr_FR', 'pt_BR') else 1)
    assert mo.plural(1) == 0 and mo.plural(2) == 1
    for key, text in po.items():
        assert text.strip() and mo.gettext(key) == text, (locale, key)
        assert tokens(key) == tokens(text), (locale, key, text)
        assert key.endswith(' ') == text.endswith(' '), (locale, key)
        assert key.count('{{') == text.count('{{') and key.count('}}') == text.count('}}'), (locale, key)
    if locale == 'nl_NL':
        assert mo.gettext('Sending…') == 'Verzenden…'
        assert mo.gettext('Original submission') == 'Oorspronkelijke inzending'
    print(f'PASS {len(keys)} compiled {locale} translations, metadata, placeholders and lookup coverage')
