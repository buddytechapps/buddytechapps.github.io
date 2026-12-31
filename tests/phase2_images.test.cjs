/* Node canvas adapter for the same image algorithms; not a browser test. */
const assert=require("node:assert/strict"),fs=require("node:fs"),vm=require("node:vm"),{createCanvas,loadImage}=require("@napi-rs/canvas");
const root={BTPhase2:require("../assets/online-tools/phase2-core.js"),BTIcons:require("../assets/online-tools/phase1-icons.js")};
const doc={createElement(tag){assert.equal(tag,"canvas");const c=createCanvas(1,1);c.toBlob=(cb,type,quality)=>{c.encode(type==="image/jpeg"?"jpeg":type==="image/webp"?"webp":"png",quality).then(b=>cb(new Blob([b],{type}))).catch(()=>cb(null))};return c}};
class Reader{readAsDataURL(f){f.arrayBuffer().then(b=>{this.result="data:"+f.type+";base64,"+Buffer.from(b).toString("base64");this.onload()}).catch(()=>this.onerror())}}
vm.runInNewContext(fs.readFileSync(require.resolve("../assets/online-tools/phase2-images.js"),"utf8"),{window:root,document:doc,createImageBitmap:async f=>{let im=await loadImage(Buffer.from(await f.arrayBuffer()));im.close=()=>{};return im},Blob,File,FileReader:Reader,Uint8Array,atob});
const image=root.BTImages,fixture=createCanvas(120,80),fc=fixture.getContext("2d");fc.fillStyle="#224488";fc.fillRect(0,0,120,80);for(let x=40;x<80;x++)for(let y=20;y<60;y++){fc.fillStyle=(x+y)%2?"#f03c28":"#ffdc14";fc.fillRect(x,y,1,1)}const bytes=fixture.toBuffer("image/png"),file=new File([bytes],"example.png",{type:"image/png"});
(async()=>{
let r=await image.clean(file,"image/png");assert.equal(r.c.width,120);assert.equal(r.c.height,80);assert.equal(r.b.type,"image/png");
r=await image.pixelate(file,40,20,40,40,10);assert.equal(r.c.width,120);assert.deepEqual(Array.from(r.c.getContext("2d").getImageData(0,0,1,1).data),[34,68,136,255]);assert.notDeepEqual(Array.from(r.c.getContext("2d").getImageData(45,25,1,1).data),[255,220,20,255]);
r=await image.resize([file],800,600,"fit","image/png");assert.equal(r.c.width,800);assert.equal(r.c.height,533);fs.writeFileSync(__dirname+"/test-bulk.zip",Buffer.from(await r.b.arrayBuffer()));
r=await image.resize([file],112,112,"contain","image/png",true);fs.writeFileSync(__dirname+"/test-emotes.zip",Buffer.from(await r.b.arrayBuffer()));
let encoded=await image.encode(file);r=await image.decode(encoded,"image/png");assert.deepEqual(Buffer.from(await r.b.arrayBuffer()),bytes);
await assert.rejects(()=>image.decode("data:image/svg+xml;base64,PHN2Zz4=","image/png"));await assert.rejects(()=>image.pixelate(file,119,0,20,20,10));
console.log("Five image processing routes, round trip and rejection tests passed in Node canvas adapter.");
})().catch(e=>{console.error(e);process.exit(1)});
