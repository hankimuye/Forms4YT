"""Real Chromium DOM, keyboard focus, translated live status, busy guard, and required group."""
import json, os, pathlib, shutil, subprocess, tempfile
chromium=os.environ.get('CHROMIUM_PATH') or shutil.which('chromium')
if not chromium:
    raise SystemExit('Install Chromium or set CHROMIUM_PATH')
js=pathlib.Path('yt-forms/assets/contact.js').read_text()
messages=json.dumps({'Sending…':'Verzenden…','Select at least one option: ':'Selecteer: '},ensure_ascii=False)
html="""<!doctype html><meta charset="utf-8"><html lang="nl"><body>
<form data-ytf-contact="live" data-ytf-spam="standard" data-success="Verzonden" data-error="Mislukt" action="/ajax">
  <fieldset data-ytf-required-group="1" aria-describedby="hint"><legend>Keuze</legend>
  <div id="hint">Selecteer één optie.</div><label><input type="checkbox" name="choice" value="A">A</label></fieldset>
  <input type="hidden" name="token" value="form"><button type="submit" disabled>Verzenden</button>
  <div class="ytf-status" role="status" aria-live="polite"></div>
</form><pre id="result">PENDING</pre>
<script>
const form=document.querySelector('form'),button=form.querySelector('button'),group=form.querySelector('fieldset'),choice=form.querySelector('input[type=checkbox]'),status=form.querySelector('.ytf-status');
form.dataset.ytfMessages=JSON.stringify(TRANSLATIONS);
let requests=0, finish;
window.fetch=()=>{requests++;return new Promise(resolve=>{finish=()=>resolve({ok:true,status:200,json:async()=>({success:true,data:{code:'sent'}})});});};
</script><script>PLUGIN_JS</script><script>
document.addEventListener('DOMContentLoaded',async()=>{
 const assert=(v,m)=>{if(!v)throw new Error(m);};
 try{
  button.focus();button.click();
  assert(document.activeElement===choice,'invalid group receives focus');
  assert(group.getAttribute('aria-invalid')==='true','invalid group marked');
  assert(status.textContent==='Selecteer: Keuze','translated required message');
  assert(requests===0,'no invalid request');
  choice.click();assert(!group.hasAttribute('aria-invalid'),'group error cleared');
  button.focus();button.click();
  assert(requests===1,'one submission');
  assert(status.textContent==='Verzenden…','translated busy message');
  assert(button.getAttribute('aria-disabled')==='true' && document.activeElement===button,'keyboard focus retained');
  button.click();assert(requests===1,'duplicate submission blocked');
  finish();await new Promise(r=>setTimeout(r,25));
  assert(status.textContent==='Verzonden','success live region');
  assert(!button.hasAttribute('aria-disabled')&&!button.disabled,'button restored');
  document.querySelector('#result').textContent='PASS';
 }catch(e){document.querySelector('#result').textContent='FAIL '+e.message;}
});
</script></body></html>""".replace('TRANSLATIONS',messages).replace('PLUGIN_JS',js)
with tempfile.TemporaryDirectory() as d:
    p=pathlib.Path(d)/'fixture.html';p.write_text(html)
    result=subprocess.run([chromium,'--headless','--no-sandbox','--disable-gpu','--disable-background-networking','--no-first-run','--virtual-time-budget=5000','--dump-dom',p.as_uri()],capture_output=True,text=True,timeout=30)
    assert result.returncode==0 and '<pre id="result">PASS</pre>' in result.stdout, result.stdout[-3000:]+result.stderr[-1000:]
print('PASS Chromium: focus, translated live region, invalid group, busy guard and restored button')
