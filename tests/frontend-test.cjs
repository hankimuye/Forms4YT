const fs=require('node:fs');const vm=require('node:vm');const assert=require('node:assert/strict');
const script=fs.readFileSync('yt-forms/assets/contact.js','utf8');
let submit;let response;let calls=0;let options;let url;let reset=0;let groups=[];let focused=false;let formEntries=[['action','ytf_form']];
const button={disabled:true};
const status={textContent:'',className:'',classList:{add(){}}};
class Form{
 constructor(){this.dataset={ytfContact:'live',success:'Sent',error:'Failed'};this.action={toString:()=> '[object HTMLInputElement]'}}
 getAttribute(name){return name==='action'?'/wp-admin/admin-ajax.php':null;}
 matches(){return true;}
 querySelector(q){return q.startsWith('button')?button:status}
 querySelectorAll(q){return q==='[data-ytf-required-group]'?groups:[];}
 reset(){reset++}
}
const form=new Form();
const document={readyState:'complete',querySelectorAll:()=>[form],addEventListener:(event,fn)=>{if(event==='submit')submit=fn;}};
let navigated=[];
const window={location:{href:"https://example.com/form",origin:"https://example.com",assign:url=>navigated.push(url)}};
const context={window,URL,document,HTMLFormElement:Form,FormData:class{constructor(){return formEntries}},URLSearchParams,console:{warn(){}},fetch:async(endpoint,opts)=>{calls++;url=endpoint;options=opts;if(response instanceof Error)throw response;return response;}};
vm.runInNewContext(script,context);
(async()=>{
 assert.equal(button.disabled,false);
 async function send(r){response=r;await submit({target:form,preventDefault(){}});assert.equal(button.disabled,false);assert.equal(form.dataset.busy,undefined)}
 await send({ok:true,status:200,json:async()=>({success:true})});assert.equal(status.textContent,'Sent');assert.equal(reset,1);assert.equal(options.body.toString(),'action=ytf_form');assert.equal(url,'/wp-admin/admin-ajax.php');
 await send({ok:false,status:500,json:async()=>({success:false,data:{code:'delivery'}})});assert.match(status.textContent,/delivery/);assert.equal(reset,1);
 await send({ok:false,status:403,json:async()=>{throw Error('HTML')}});assert.match(status.textContent,/http_403/);
 await send(new Error('network'));assert.match(status.textContent,/network/);
 await send({ok:false,status:400,json:async()=>({success:false,data:{code:'invalid'}})});assert.match(status.textContent,/check the required fields/);
 groups=[{closest(){return null;},querySelector(q){return q.endsWith(':checked')?null:q==='legend'?{textContent:'Interests *'}:{focus(){focused=true;}}}}];
 await send({});assert.equal(calls,5);assert.equal(focused,true);assert.match(status.textContent,/Select at least one option: Interests/);
 groups=[{closest(){return null;},querySelector(){return {checked:true}}}];
 formEntries=[['action','ytf_form'],['ytf_fields[f2][]','Music'],['ytf_fields[f2][]','Art']];
 await send({ok:true,status:200,json:async()=>({success:true})});assert.equal(calls,6);assert.deepEqual(options.body.getAll('ytf_fields[f2][]'),['Music','Art']);
 await send({ok:true,status:200,json:async()=>({success:true,data:{code:'sent',redirect:'/thanks/'}})});assert.deepEqual(navigated,['https://example.com/thanks/']);
 await send({ok:true,status:200,json:async()=>({success:true,data:{code:'partial',redirect:'/ignored/'}})});assert.match(status.textContent,/received/);assert.equal(navigated.length,1);
 await send({ok:true,status:200,json:async()=>({success:true,data:{code:'sent',redirect:'https://evil.example/'}})});assert.equal(navigated.length,1);
 await send({ok:false,status:500,json:async()=>({success:false,data:{code:'storage'}})});assert.match(status.textContent,/storage/);
 form.dataset.ytfContact='disabled';await send({});assert.equal(calls,10);
 form.dataset.ytfContact='live';
 form.dataset.ytfSubscription='mixed';
 formEntries=[['action','ytf_subscription'],['ytf_fields[f2]','synthetic@example.org'],['ytf_fields[f4]','1']];
 const signup=async (subscription,contact)=>send({ok:true,status:200,json:async()=>({success:true,data:{code:'newsletter',subscription,contact,redirect:'/ignored/'}})});
 await signup('received','sent');
 assert.match(status.textContent,/contact message was sent/);assert.match(status.textContent,/confirm it by email/);
 await signup('received','failed');
 assert.match(status.textContent,/could not be sent/);assert.match(status.textContent,/confirm it by email/);
 await signup('unavailable','partial');
 assert.match(status.textContent,/do not resend/);assert.match(status.textContent,/signup is unavailable/);
 await signup('uncertain','sent');assert.match(status.textContent,/could not verify/);
 form.dataset.ytfSubscription='subscribe';
 await signup('received','none');assert.doesNotMatch(status.textContent,/contact message/);assert.equal(navigated.length,1);
 await send({ok:false,status:403,json:async()=>({success:false,data:{code:'token'}})});assert.match(status.textContent,/reload the page/);
 await send(new Error('network'));assert.match(status.textContent,/could not verify the submission/);
 assert.equal(calls,17);assert.equal(navigated.length,1);
 console.log('PASS newsletter and mixed outcomes stay independent, stale form warning, no retry or redirect');
 console.log('PASS clobbered form.action, frontend success, delivery failure, blocked endpoint, network failure, validation, required checkbox groups, disabled preview');
})().catch(err=>{console.error(err);process.exit(1)});
