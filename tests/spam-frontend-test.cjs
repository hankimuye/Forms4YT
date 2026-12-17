const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const script=fs.readFileSync('yt-forms/assets/contact.js','utf8');
const handlers={}, calls=[];
let serial=0, rejectAnswer=false;
class Form {
 constructor(mode,multipart=false){
  this.dataset={ytfContact:'live',ytfSpam:mode,success:'Sent',error:'Failed'};
  if(multipart)this.dataset.ytfUploads='1';
  this.button={disabled:true};this.status={textContent:'',classList:{add(){}}};
  this.label=mode==='question'?{textContent:''}:null;this.answer=mode==='question'?{value:'',focus(){}}:null;
 }
 matches(){return true;}
 querySelector(q){
  if(q.startsWith('button'))return this.button;
  if(q==='.ytf-status')return this.status;
  if(q==='[data-ytf-question]')return this.label;
  if(q==='input[name="ytf_answer"]')return this.answer;
  if(q==='input[name="token"]')return {value:'signed-form-token'};
 }
 querySelectorAll(){return [];}
 getAttribute(){return '/wp-admin/admin-ajax.php';}
 reset(){if(this.answer)this.answer.value='';}
}
const invisible=new Form('enhanced',true), question=new Form('question');
class FormData extends URLSearchParams{constructor(f){super({action:'ytf_form',token:'signed-form-token',private:'original message'});if(f.answer)this.set('ytf_answer',f.answer.value);}}
const document={readyState:'complete',querySelectorAll:()=>[invisible,question],addEventListener:(event,fn)=>handlers[event]=fn};
const response=(data,success=true)=>({ok:success,status:success?200:400,json:async()=>({success,data})});
vm.runInNewContext(script,{document,HTMLFormElement:Form,FormData,URLSearchParams,console:{warn(){}},setTimeout,fetch:async(url,opts)=>{
 const body=opts.body; calls.push({url,body,action:body.get('action')});
 if(body.get('action')==='ytf_challenge'){
   const ticket=String(++serial).padStart(48,'a');
   return response({ticket,expires_in:1200,wait_ms:0,question:'What is 2 + 3?'});
 }
 if(rejectAnswer){rejectAnswer=false;return response({code:'spam_answer'},false);}
 return response({code:'sent'});
}});
const submit=f=>handlers.submit({target:f,preventDefault(){}});
const focus=f=>handlers.focusin({target:{closest:()=>f}});
(async()=>{
 await submit(invisible);
 assert.equal(calls.length,2);
 assert.equal(calls[0].action,'ytf_challenge');
 assert.equal(calls[0].body.has('private'),false);
 assert.equal(calls[1].body instanceof FormData,true);
 assert.match(calls[1].body.get('ytf_challenge'),/^[a-f0-9]{48}$/);
 assert.equal(invisible.status.textContent,'Sent');
 const first=calls[1].body.get('ytf_challenge');
 await submit(invisible);assert.notEqual(calls[3].body.get('ytf_challenge'),first);
 await submit(question);
 assert.equal(calls.length,5);assert.match(question.label.textContent,/2 \+ 3/);assert.match(question.status.textContent,/answer the new/);
 question.answer.value='4';rejectAnswer=true;
 await submit(question);
 await new Promise(resolve=>setTimeout(resolve,0));
 assert.equal(calls[5].body.get('ytf_answer'),'4');assert.match(question.status.textContent,/Incorrect/);
 assert.equal(calls[6].action,'ytf_challenge');assert.equal(question.answer.value,'');
 question.answer.value='5';await submit(question);assert.equal(calls[7].body.get('ytf_answer'),'5');assert.equal(question.status.textContent,'Sent');
 focus(question);await new Promise(resolve=>setTimeout(resolve,0));
 assert.equal(calls[8].action,'ytf_challenge');assert.equal(question.label.textContent,'What is 2 + 3?');
 console.log('PASS invisible verification, no form data in challenge request, multipart ticket, fresh token, math workflow and wrong-answer refresh');
})().catch(err=>{console.error(err);process.exit(1);});
