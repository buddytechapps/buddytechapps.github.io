"use strict";
document.addEventListener("DOMContentLoaded",()=>{
const form=document.querySelector("#phase1-form");if(!form)return;const core=window.BTPhase1,tool=form.dataset.tool,$=id=>document.getElementById(id),v=id=>$(id)?.value??"",ck=id=>Boolean($(id)?.checked),out=$("output"),status=$("result"),copy=$("copy"),download=$("download"),submit=$("run");let blob=null,filename="buddytech-result.txt",worker=null,revision=0;
const delimiter=()=>v("delimiter")==="tab"?"\t":v("delimiter")||",";
function resetOutput(){revision++;if(worker){worker.terminate();worker=null}blob=null;out.value="";copy.disabled=true;download.disabled=true;status.textContent="";status.classList.remove("error");if($("swatches"))$("swatches").replaceChildren();if($("preview-text")){$("preview-text").textContent="Gradient text";$("preview-text").style.cssText=""}if($("icon-preview"))$("icon-preview").hidden=true;submit.disabled=false}
function show(result,message,file="buddytech-result.txt",type="text/plain;charset=utf-8"){out.value=result;filename=file;blob=new Blob([result],{type});copy.disabled=false;download.disabled=false;status.textContent=message||"Done. Review the result before using it.";status.classList.remove("error")}
function regexJob(){return new Promise((resolve,reject)=>{const w=new Worker("../assets/online-tools/phase1-regex-worker.js");worker=w;let timer=setTimeout(()=>{w.terminate();if(worker===w)worker=null;reject(new Error("Pattern timed out. Try a simpler expression."))},900);w.onmessage=e=>{clearTimeout(timer);w.terminate();if(worker===w)worker=null;e.data.error?reject(new Error(e.data.error)):resolve(e.data)};w.onerror=()=>{clearTimeout(timer);w.terminate();if(worker===w)worker=null;reject(new Error("Regular expression worker unavailable."))};w.postMessage({source:v("source"),pattern:v("find"),replacement:v("replacement"),ignoreCase:ck("ignore-case")})})}
form.addEventListener("submit",async e=>{e.preventDefault();resetOutput();const generation=revision;submit.disabled=true;try{
let result="",message="",file="buddytech-result.txt",type="text/plain;charset=utf-8";
switch(tool){
case "text-reverser":result=core.reverse(v("source"),v("mode"));break;
case "case-converter":result=core.changeCase(v("source"),v("mode"));break;
case "remove-duplicate-lines":result=core.dedup(v("source"),{trim:ck("trim"),ignoreCase:ck("ignore-case"),removeBlank:ck("remove-blank")});break;
case "remove-line-breaks":result=core.removeBreaks(v("source"),v("mode"),ck("trim"));break;
case "alphabetical-order-sorter":result=core.sortLines(v("source"),{descending:v("mode")==="desc",numeric:ck("numeric"),ignoreCase:ck("ignore-case"),removeBlank:ck("remove-blank")});break;
case "find-and-replace-text":{let r=ck("regex")?await regexJob():core.literalReplace(v("source"),v("find"),v("replacement"),ck("ignore-case"));result=r.value;message=r.count+" match"+(r.count===1?"":"es")+" replaced.";break;}
case "px-to-rem-converter":result=core.unit(v("value"),v("root"),v("mode"));break;
case "random-pin-generator":result=core.pins(v("length"),v("count"));message="Generated locally using cryptographically secure randomness. Do not reuse sensitive PINs.";break;
case "csv-to-qif-converter":result=core.csvToQif(v("source"),{delimiter:delimiter(),dateFormat:v("date-format"),dateField:v("date-field"),amountField:v("amount-field"),payeeField:v("payee-field"),memoField:v("memo-field"),categoryField:v("category-field"),account:v("account")});file="transactions.qif";message="Review dates, amounts and sign convention before importing into your finance software.";break;
case "vcf-to-csv-converter":if(v("mode")==="csv-vcf"){result=core.csvToVcf(v("source"),delimiter());file="contacts.vcf";type="text/vcard;charset=utf-8"}else{result=core.vcfToCsv(v("source"),delimiter(),ck("safe"));file="contacts.csv";type="text/csv;charset=utf-8"}break;
case "base32-encoder":result=v("mode")==="decode"?core.base32Decode(v("source")):core.base32Encode(v("source"));break;
case "mime-encoder":result=v("mode")==="decode"?core.mimeDecode(v("source")):core.mimeEncode(v("source"),v("mode")==="q"?"Q":"B");break;
case "ascii-encoder":result=core.ascii(v("source"),v("mode"),v("radix"));break;
case "colour-shade-generator":{let colours=core.shades(v("colour")),p=$("swatches");colours.forEach(c=>{let button=document.createElement("button");button.type="button";button.className="p1-swatch";button.setAttribute("aria-label","Copy "+c);button.style.backgroundColor=c;let label=document.createElement("span");label.textContent=c;button.append(label);button.addEventListener("click",()=>copyText(c));p.append(button)});result=colours.join("\n");break}
case "css-text-gradient-generator":{let r=core.gradient(v("color1"),v("color2"),v("angle"),v("mode"));result=r.value;let p=$("preview-text");p.textContent=v("preview")||"Gradient text";p.style.backgroundImage=r.gradient;p.style.backgroundClip="text";p.style.webkitBackgroundClip="text";p.style.color="transparent";break}
case "text-difference-checker":{let r=core.diff(v("source"),v("second"));result=r.value;message=r.added+" added / "+r.removed+" removed lines.";break}
case "android-app-icon-generator":{let canvas=$("icon-preview"),b=await window.BTIcons.iconPack($("image-file").files[0],core.hex(v("background")),canvas);if(generation!==revision)return;blob=b;filename="android-icon-pack.zip";out.value="Android resource ZIP is ready. It includes legacy launchers, adaptive foreground and background resources, adaptive icon XML, a 512 × 512 Play listing image, and a README.";canvas.hidden=false;download.disabled=false;status.textContent="Icon pack ready. Download ZIP and review the assets in Android Studio.";return}
case "cron-expression-generator":{let r=core.cronNext(v("source"),v("mode"),v("start"),5,v("zone").trim()||"UTC");result=r.value;message=r.count===5?"Five upcoming runs (schedule evaluated in UTC).":"Found "+r.count+" upcoming runs within the four-year preview window.";break}
case "diceware-passphrase-generator":{let r=core.passphrase(v("count"),v("separator"));result=r.value;message="Estimated "+r.entropy+" bits of selection entropy using "+v("count")+" independently random pairs. Keep it private; do not reuse it.";break}
case "csv-to-json":if(v("mode")==="json-csv"){result=core.jsonToCsv(v("source"),delimiter(),ck("safe"));file="data.csv";type="text/csv;charset=utf-8"}else{result=core.csvToJson(v("source"),delimiter(),ck("typed"));file="data.json";type="application/json;charset=utf-8"}break;
default:throw new Error("Unknown tool.");
}if(generation!==revision)return;show(result,message,file,type);
}catch(err){if(generation!==revision)return;status.textContent=err.message||"Unable to process input.";status.classList.add("error")}finally{if(generation===revision)submit.disabled=false}});
async function copyText(s){try{if(!navigator.clipboard||!navigator.clipboard.writeText)throw Error("Clipboard unavailable");await navigator.clipboard.writeText(s);status.textContent="Copied to clipboard.";status.classList.remove("error")}catch{if(s===out.value){out.focus();out.select()}status.textContent="Clipboard unavailable. Select the text and copy it manually.";status.classList.add("error")}}
copy.addEventListener("click",()=>copyText(out.value));
download.addEventListener("click",()=>{if(!blob)return;const url=URL.createObjectURL(blob),a=document.createElement("a");a.href=url;a.download=filename;document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),3000)});
form.addEventListener("reset",resetOutput);
form.addEventListener("input",()=>{if(blob||submit.disabled)resetOutput()});
const fileInput=$("source-file");if(fileInput)fileInput.addEventListener("change",async()=>{let f=fileInput.files[0];if(!f)return;if(f.size>1000000){status.textContent="File must be under 1 MB.";status.classList.add("error");return}try{let text=await f.text();$("source").value=text;resetOutput();status.textContent="File loaded locally."}catch{status.textContent="Could not read file.";status.classList.add("error")}});
const mode=$("mode");const samples={
"vcf-to-csv-converter":{"vcf-csv":"BEGIN:VCARD\nVERSION:3.0\nFN:Alex Rivera\nN:Rivera;Alex;;;\nEMAIL:alex@example.com\nTEL:1234567890\nEND:VCARD","csv-vcf":"Name,First Name,Last Name,Email,Phone,Organization\nAlex Rivera,Alex,Rivera,alex@example.com,1234567890,Example"},
"csv-to-json":{"csv-json":"name,score\nAlex,42","json-csv":'[{"name":"Alex","score":42}]'},
"cron-expression-generator":{"unix":"0 9 * * MON-FRI","quartz":"0 0 9 ? * MON-FRI"}
};if(mode&&samples[tool])mode.addEventListener("change",()=>{if(Object.values(samples[tool]).includes(v("source")))$("source").value=samples[tool][mode.value];resetOutput()});
});
