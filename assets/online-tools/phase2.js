"use strict";
document.addEventListener("DOMContentLoaded",()=>{
const form=document.querySelector("#phase2-form");if(!form)return;const core=window.BTPhase2,tool=form.dataset.tool,$=id=>document.getElementById(id),v=id=>$(id)?.value??"",ck=id=>Boolean($(id)?.checked),out=$("output"),status=$("result"),copy=$("copy"),download=$("download"),run=$("run"),preview=$("image-preview");let revision=0,resultBlob=null,filename="",selectionImage=null,selectionRevision=0,drag=null;
function message(s,error=false){status.textContent=s;status.classList.toggle("error",error)}
function resetOutput(){revision++;resultBlob=null;filename="";out.value="";copy.disabled=true;download.disabled=true;run.disabled=false;if(preview){preview.hidden=true;preview.width=1;preview.height=1}if($("colour-preview")){$("colour-preview").hidden=true}message("")}
function showPreview(c){if(!preview||!c)return;let scale=Math.min(1,1000/Math.max(c.width,c.height));preview.width=Math.max(1,Math.round(c.width*scale));preview.height=Math.max(1,Math.round(c.height*scale));preview.getContext("2d").drawImage(c,0,0,preview.width,preview.height);preview.hidden=false}
function showText(s,file="buddytech-result.txt",type="text/plain;charset=utf-8"){out.value=s;resultBlob=new Blob([s],{type});filename=file;download.disabled=false;copy.disabled=false;message("Done. Review the result before using it.")}
function showFile(r){resultBlob=r.b;filename=r.name;out.value=(r.details?r.details+"\n\n":"")+r.name+"\n"+Math.round(r.b.size/1024)+" KiB — ready to download";download.disabled=false;copy.disabled=true;showPreview(r.c);message("Your file is ready. Download it to keep the result.")}
form.addEventListener("submit",async e=>{e.preventDefault();resetOutput();const gen=revision;run.disabled=true;try{let s="",file="buddytech-result.txt",type="text/plain;charset=utf-8",r=null;switch(tool){
case "xml-formatter":s=BTXML.format(v("source"),v("indent"),v("mode"));file="formatted.xml";type="application/xml";break;
case "xml-to-json-converter":if(v("mode")==="json-xml"){s=BTXML.toXml(v("source"));file="converted.xml";type="application/xml"}else{s=BTXML.toJson(v("source"));file="converted.json";type="application/json"}break;
case "aspect-ratio-calculator":s=core.aspect(v("width"),v("height"),v("target"),v("mode"));break;
case "image-metadata-remover":r=await BTImages.clean($("image-file").files[0],v("format"));break;
case "image-pixelator":r=await BTImages.pixelate($("image-file").files[0],v("x"),v("y"),v("width"),v("height"),v("block"));break;
case "bulk-image-resizer":r=await BTImages.resize($("image-file").files,v("width"),v("height"),v("mode"),v("format"));break;
case "hex-to-rgb":{let c=core.colour(v("source"));s=c.value;$("colour-preview").style.backgroundColor=c.hex;$("colour-preview").textContent=c.hex;$("colour-preview").hidden=false;break}
case "uuid-generator":s=core.uuid(v("count"));file="uuids.txt";break;
case "json-to-typescript":s=core.typeScript(v("source"),v("name"));file="types.ts";break;
case "file-size-converter":s=core.size(v("value"),v("from"),v("to"));break;
case "image-to-base64":if(v("mode")==="decode")r=await BTImages.decode(v("source"),v("format"));else{s=await BTImages.encode($("image-file").files[0]);file="image-base64.txt"}break;
case "keyword-counter":s=core.countKeywords(v("source"),v("keyword"));break;
case "paragraph-counter":s=core.paragraph(v("source"));break;
case "character-frequency-counter":s=core.frequency(v("source"),ck("ignore-case"),ck("ignore-space"));break;
case "japanese-character-counter":s=core.japanese(v("source"));break;
case "text-similarity-checker":s=core.similarity(v("source"),v("second"));break;
case "shuffle-letters-generator":s=core.shuffle(v("source"),v("mode"),v("count"));break;
case "fake-words-generator":s=core.fakeWords(v("count"),v("syllables"));break;
case "win-loss-tie-percentage-calculator":s=core.win(v("wins"),v("losses"),v("ties"));break;
case "twitch-emote-resizer":r=await BTImages.resize($("image-file").files,112,112,"contain","image/png",true);break;
default:throw Error("Unknown tool.");
}if(gen!==revision)return;if(r)showFile(r);else showText(s,file,type);
}catch(err){if(gen===revision)message(err.message||"Unable to process input.",true)}finally{if(gen===revision)run.disabled=false}});
copy.addEventListener("click",async()=>{try{await navigator.clipboard.writeText(out.value);message("Copied.")}catch{out.focus();out.select();message("Clipboard unavailable. Select and copy the result manually.",true)}});
download.addEventListener("click",()=>{if(!resultBlob)return;let url=URL.createObjectURL(resultBlob),a=document.createElement("a");a.href=url;a.download=filename;document.body.append(a);a.click();a.remove();setTimeout(()=>URL.revokeObjectURL(url),5000)});
form.addEventListener("input",()=>{if(resultBlob||run.disabled)resetOutput();if(tool==="image-pixelator")renderSelection()});
form.addEventListener("reset",()=>{resetOutput();selectionRevision++;if(selectionImage){selectionImage.close();selectionImage=null}if($("selection-canvas")){$("selection-canvas").hidden=true}setTimeout(updateMode,0)});
function updateMode(){if(tool==="image-to-base64"){let decode=v("mode")==="decode";$("encode-fields").hidden=decode;$("decode-fields").hidden=!decode;$("image-file").disabled=decode;$("source").disabled=!decode;$("format").disabled=!decode}if(tool==="xml-to-json-converter"){const examples={"xml-json":"<book id=\"1\"><title>Example</title></book>","json-xml":'{"document":[{"name":"book","attributes":[{"name":"id","value":"1"}],"children":[{"name":"title","attributes":[],"children":[{"text":"Example"}]}]}]}'};if(Object.values(examples).includes(v("source")))$("source").value=examples[v("mode")]}}
if($("mode"))$("mode").addEventListener("change",updateMode);updateMode();
const selection=$("selection-canvas");
function renderSelection(){if(!selectionImage||!selection)return;let im=selectionImage,scale=selection.width/im.width,c=selection.getContext("2d");c.clearRect(0,0,selection.width,selection.height);c.drawImage(im,0,0,selection.width,selection.height);let x=Number(v("x")),y=Number(v("y")),w=Number(v("width")),h=Number(v("height"));if([x,y,w,h].every(Number.isFinite)&&w>0&&h>0){c.lineWidth=2;c.strokeStyle="#ffcc00";c.strokeRect(x*scale,y*scale,w*scale,h*scale);c.fillStyle="rgba(255,204,0,.16)";c.fillRect(x*scale,y*scale,w*scale,h*scale)}}
if(selection){$("image-file").addEventListener("change",async()=>{let token=++selectionRevision;if(selectionImage){selectionImage.close();selectionImage=null}selection.hidden=true;if(!$("image-file").files[0])return;try{let im=await BTImages.open($("image-file").files[0]);if(token!==selectionRevision){im.close();return}selectionImage=im;let scale=Math.min(1,900/Math.max(im.width,im.height));selection.width=Math.max(1,Math.round(im.width*scale));selection.height=Math.max(1,Math.round(im.height*scale));$("x").value=0;$("y").value=0;$("width").value=im.width;$("height").value=im.height;selection.hidden=false;renderSelection();message("Drag on the preview to select a region, or set the pixel coordinates.")}catch(err){if(token===selectionRevision)message(err.message,true)}});
function point(e){let b=selection.getBoundingClientRect(),im=selectionImage;return [Math.max(0,Math.min(im.width,Math.round((e.clientX-b.left)*im.width/b.width))),Math.max(0,Math.min(im.height,Math.round((e.clientY-b.top)*im.height/b.height)))]}
function region(e){if(!drag||!selectionImage)return;let [x,y]=point(e),[a,b]=drag;$("x").value=Math.min(a,x,selectionImage.width-1);$("y").value=Math.min(b,y,selectionImage.height-1);$("width").value=Math.max(1,Math.abs(x-a));$("height").value=Math.max(1,Math.abs(y-b));if(resultBlob)resetOutput();renderSelection()}
selection.addEventListener("pointerdown",e=>{if(!selectionImage)return;selection.setPointerCapture(e.pointerId);drag=point(e);region(e)});selection.addEventListener("pointermove",region);selection.addEventListener("pointerup",e=>{region(e);drag=null});selection.addEventListener("pointercancel",()=>{drag=null})}
});
