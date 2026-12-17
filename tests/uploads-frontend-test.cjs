const fs=require('node:fs'),vm=require('node:vm'),assert=require('node:assert/strict');
const script=fs.readFileSync('yt-forms/assets/contact.js','utf8');
let submit,body,called=0;
const button={disabled:true}, status={textContent:'',classList:{add(){}}};
const input={dataset:{ytfMaxBytes:'1048576'},files:[{size:1024}],focus(){}};
class Form {
 constructor(){this.dataset={ytfContact:'live',ytfUploads:'1',success:'Sent',error:'Failed'};}
 querySelector(q){return q.startsWith('button')?button:status;}
 querySelectorAll(q){return q.startsWith('input[type="file"]')?[input]:[];}
 matches(){return true;}
 getAttribute(){return '/wp-admin/admin-ajax.php';}
 reset(){input.files=[];}
}
const form=new Form();
class FormData{constructor(f){this.form=f;}}
const document={readyState:'complete',querySelectorAll:()=>[form],addEventListener:(event,fn)=>{if(event==='submit')submit=fn;}};
vm.runInNewContext(script,{document,HTMLFormElement:Form,FormData,URLSearchParams,console,fetch:async(url,opts)=>{body=opts.body;called++;return {ok:true,json:async()=>({success:true,data:{code:'sent'}})};}});
(async()=>{
 input.files=[{size:1048577}];await submit({target:form,preventDefault(){}});assert.equal(called,0);assert.match(status.textContent,/too large/);
 input.files=[{size:1024}];await submit({target:form,preventDefault(){}});assert.equal(called,1);assert.ok(body instanceof FormData);assert.equal(status.textContent,'Sent');
 console.log('PASS client upload size validation and multipart FormData transport');
})().catch(err=>{console.error(err);process.exit(1);});
