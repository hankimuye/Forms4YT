const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const script=fs.readFileSync('yt-forms/assets/contact.js','utf8');
const handlers={}, calls=[];
let checked=false,focused=false,finish,reset=0;
const attrs=()=>({attributes:{},setAttribute(k,v){this.attributes[k]=v;},removeAttribute(k){delete this.attributes[k];}});
const button={disabled:true,...attrs()};
const status={textContent:'',classList:{add(){}}};
const input={focus(){focused=true;},closest(){return group;}};
const group={...attrs(),closest(){return null;},querySelector(q){return q.endsWith(':checked')?(checked?input:null):q==='legend'?{textContent:'Keuze *'}:input;}};
class Form {
 constructor(){this.dataset={ytfContact:'live',ytfSpam:'standard',success:'Verzonden',error:'Mislukt',ytfMessages:JSON.stringify({'Sending…':'Verzenden…','Select at least one option: ':'Selecteer: '})};}
 matches(){return true;}
 querySelector(q){if(q.startsWith('button'))return button;if(q==='.ytf-status')return status;}
 querySelectorAll(q){return q==='[data-ytf-required-group]'?[group]:[];}
 getAttribute(){return '/ajax';}
 reset(){reset++;}
}
const form=new Form();class FormData extends URLSearchParams{constructor(){super({action:'ytf_form'});}}
const document={readyState:'complete',querySelectorAll:()=>[form],addEventListener:(event,fn)=>handlers[event]=fn};
vm.runInNewContext(script,{document,HTMLFormElement:Form,FormData,URLSearchParams,console:{warn(){}},fetch:async(url,opts)=>{calls.push(opts.body);return new Promise(resolve=>{finish=()=>resolve({ok:true,status:200,json:async()=>({success:true,data:{code:'sent'}})});});}});
const submit=()=>handlers.submit({target:form,preventDefault(){}});
(async()=>{
 await submit();assert.equal(focused,true);assert.equal(group.attributes['aria-invalid'],'true');assert.equal(status.textContent,'Selecteer: Keuze *');assert.equal(calls.length,0);
 checked=true;handlers.change({target:{closest:q=>q==='[data-ytf-required-group]'?group:form}});assert.equal(group.attributes['aria-invalid'],undefined);
 const pending=submit();assert.equal(button.disabled,false);assert.equal(button.attributes['aria-disabled'],'true');assert.equal(form.dataset.busy,'1');assert.equal(status.textContent,'Verzenden…');
 await submit();assert.equal(calls.length,1);finish();await pending;assert.equal(reset,1);assert.equal(button.attributes['aria-disabled'],undefined);assert.equal(status.textContent,'Verzonden');
 console.log('PASS translated validation and busy status, focus request, group validity, duplicate guard and button restoration');
})().catch(err=>{console.error(err);process.exit(1);});
