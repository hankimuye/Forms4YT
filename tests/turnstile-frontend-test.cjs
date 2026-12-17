const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const script=fs.readFileSync('yt-forms/assets/contact.js','utf8');
const handlers={}, calls=[], widgets=[], resets=[];
class Form {
 constructor(mode,multipart=false){
  this.dataset={ytfContact:'live',ytfSpam:mode,success:'Sent',error:'Failed'};
  if(multipart)this.dataset.ytfUploads='1';
  this.button={disabled:true};this.status={textContent:'',classList:{add(){}}};
  this.box={dataset:{ytfTurnstile:'site_key',ytfCdata:'form_digest'}};
  this.tsStatus={textContent:''};
 }
 matches(){return true;}
 querySelector(q){if(q.startsWith('button'))return this.button;if(q==='.ytf-status')return this.status;
  if(q==='[data-ytf-turnstile]')return this.box;if(q==='[data-ytf-turnstile-status]')return this.tsStatus;}
 querySelectorAll(){return [];}
 getAttribute(){return '/wp-admin/admin-ajax.php';}
 reset(){}
}
const a=new Form('turnstile',true),b=new Form('turnstile'),standard=new Form('standard');
class FormData extends URLSearchParams{constructor(){super({action:'ytf_form',token:'signed-token',private:'original message'});}}
let scripts=0, fail=false;
const window={};
const api={ready(cb){cb();},render(box,options){const id=widgets.length;widgets.push({box,options});return id;},reset(id){resets.push(id);},remove(){}};
const document={readyState:'complete',querySelectorAll:()=>[a,b,standard],addEventListener:(event,fn)=>handlers[event]=fn,
 createElement(){return {remove(){}};},head:{appendChild(s){scripts++;assert.match(s.src,/^https:\/\/challenges\.cloudflare\.com\/turnstile\/v0\/api\.js\?render=explicit$/);window.turnstile=api;s.onload();}}};
vm.runInNewContext(script,{window,document,HTMLFormElement:Form,FormData,URLSearchParams,console:{warn(){}},setTimeout,clearTimeout,fetch:async(url,opts)=>{
 calls.push(opts.body);if(fail){fail=false;return {ok:false,status:400,json:async()=>({success:false,data:{code:'turnstile_invalid'}})};}
 return {ok:true,status:200,json:async()=>({success:true,data:{code:'sent'}})};
}});
const submit=f=>handlers.submit({target:f,preventDefault(){}});
(async()=>{
 await new Promise(resolve=>setTimeout(resolve,0));
 assert.equal(scripts,1);assert.equal(widgets.length,2);
 assert.equal(widgets[0].options.cData,'form_digest');assert.equal(widgets[0].options.action,'ytf_submit');assert.equal(widgets[0].options['response-field'],false);
 await submit(a);assert.equal(calls.length,0);assert.match(a.status.textContent,/complete/);
 widgets[0].options.callback('verified-a');await submit(a);
 assert.equal(calls[0] instanceof FormData,true);assert.equal(calls[0].get('ytf_turnstile'),'verified-a');assert.deepEqual(resets,[0]);
 await submit(b);assert.equal(calls.length,1);
 widgets[1].options.callback('verified-b');fail=true;await submit(b);
 assert.equal(calls[1].get('ytf_turnstile'),'verified-b');assert.match(b.status.textContent,/failed or expired/);assert.deepEqual(resets,[0,1]);
 widgets[0].options.callback('expired');widgets[0].options['expired-callback']();await submit(a);assert.equal(calls.length,2);
 widgets[0].options['error-callback']();await submit(a);assert.deepEqual(resets,[0,1,0]);
 await submit(standard);assert.equal(calls[2].has('ytf_turnstile'),false);assert.equal(standard.status.textContent,'Sent');
 console.log('PASS one script for multiple forms, isolated verification, no verification no POST, multipart, refresh on expiry/failure, unrelated mode unchanged');
})().catch(err=>{console.error(err);process.exit(1);});
