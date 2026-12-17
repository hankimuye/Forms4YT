"""Verify Dutch compiled catalog, POT completeness, placeholders and JS lookup coverage."""
import gettext,json,pathlib,re
root=pathlib.Path('yt-forms')
lang=root/'languages'
def parse(path):
    return {json.loads(m[0]):json.loads(m[1]) for m in re.findall(r'^msgid (".*")\nmsgstr (".*")$',path.read_text(),re.M)}
po=parse(lang/'yt-forms-nl_NL.po');pot=parse(lang/'yt-forms.pot')
with (lang/'yt-forms-nl_NL.mo').open('rb') as f: mo=gettext.GNUTranslations(f)
keys=set(po)-{''}
assert keys==set(pot)-{''}
for key in keys:
    assert po[key] and mo.gettext(key)==po[key]
    assert sorted(re.findall(r'%d|\{[ab]\}',key))==sorted(re.findall(r'%d|\{[ab]\}',po[key]))
for key in re.findall(r"translate\(form,'([^']+)'\)",(root/'assets/contact.js').read_text()):
    assert key in keys,key
assert mo.gettext('Sending…')=='Verzenden…'
assert mo.gettext('Original submission')=='Oorspronkelijke inzending'
print(f'PASS {len(keys)} compiled Dutch translations; catalog parity and placeholders')
