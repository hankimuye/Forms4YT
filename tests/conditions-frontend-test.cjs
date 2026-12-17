const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const script=fs.readFileSync('yt-forms/assets/contact.js','utf8');
const handlers={};
const field=(id,type,controls,source,operator,choice)=>({dataset:{ytfField:id,ytfType:type,ytfSource:source,ytfOperator:operator,ytfChoice:choice},
 hidden:false,classList:{toggle(name,state){this[name]=state;}},querySelectorAll(){return controls;}});
const customer={value:''}, company={value:'Secret'}, vat={checked:false,value:'1'}, vatNo={value:'123'}, art={checked:false,value:'Art'}, music={checked:false,value:'Music'};
const fields=[field('f1','select',[customer]),field('f2','text',[company],'f1','matches','Business'),field('f3','checkbox',[vat],'f1','matches','Business'),field('f4','text',[vatNo],'f3','matches','Yes'),field('f5','checkbox_group',[art,music],'f1','matches','Private'),field('s1','heading',[],'f5','not_matches','Art')];
const button={disabled:true}, status={classList:{add(){}},textContent:''};
const group={closest(){return fields[4].hidden?fields[4]:null;},querySelector(q){return q.endsWith(':checked')?(art.checked||music.checked?art:null):null;}};
class Form{
 constructor(){this.dataset={ytfContact:'live',success:'Sent',error:'Failed'};}
 matches(){return true;}
 querySelector(q){return q.startsWith('button')?button:status;}
 querySelectorAll(q){return q==='[data-ytf-field]'?fields:q==='[data-ytf-required-group]'?[group]:[];}
 getAttribute(){return '/wp-admin/admin-ajax.php';}
 reset(){customer.value='';vat.checked=false;art.checked=false;music.checked=false;company.value='';vatNo.value='';}
}
const form=new Form();let payload;
const document={readyState:'complete',querySelectorAll:()=>[form],addEventListener:(event,fn)=>handlers[event]=fn};
const context={document, HTMLFormElement:Form, URLSearchParams, FormData:class{constructor(){
 return fields.flatMap(f=>f.querySelectorAll().filter(c=>!c.disabled && (c.checked===undefined||c.checked)).map(c=>['ytf_fields['+f.dataset.ytfField+']',c.value]));
}},console,fetch:async(url,opts)=>{payload=opts.body;return {ok:true,json:async()=>({success:true,data:{code:'sent'}})};}};
vm.runInNewContext(script,context);
const change=()=>handlers.change({target:{closest:()=>form}});
assert.equal(button.disabled,false);assert.equal(fields[1].hidden,true);assert.equal(company.disabled,true);assert.equal(fields[3].hidden,true);assert.equal(fields[5].hidden,true);
customer.value='Business';change();assert.equal(company.disabled,false);assert.equal(vat.disabled,false);assert.equal(vatNo.disabled,true);
vat.checked=true;change();assert.equal(vatNo.disabled,false);
customer.value='Private';change();assert.equal(company.disabled,true);assert.equal(vatNo.disabled,true);assert.equal(art.disabled,false);assert.equal(fields[5].hidden,true);
music.checked=true;change();assert.equal(fields[5].hidden,false);
art.checked=true;change();assert.equal(fields[5].hidden,true);
customer.value='Business';change();assert.equal(vatNo.disabled,false);assert.equal(art.disabled,true);
(async()=>{await handlers.submit({target:form,preventDefault(){}});assert.equal(payload.get('ytf_fields[f2]'),'Secret');assert.equal(payload.get('ytf_fields[f4]'),'123');assert.equal(payload.has('ytf_fields[f5]'),false);assert.equal(company.disabled,true);assert.equal(vatNo.disabled,true);assert.equal(status.textContent,'Sent');console.log('PASS conditional visibility, chained sources, group negative rule, disabled hidden controls, hidden required group skipped, reset');})().catch(err=>{console.error(err);process.exit(1);});
