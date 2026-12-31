const assert=require("node:assert/strict"),fs=require("node:fs"),path=require("node:path"),vm=require("node:vm"),C=require("../assets/online-tools/phase3-core.js"),B=require("../assets/online-tools/phase3-codecs.js"),jsQR=require("../assets/online-tools/vendor/jsQR.js"),{createCanvas,loadImage}=require("@napi-rs/canvas");
const out=path.join(__dirname,"generated");fs.mkdirSync(out,{recursive:true});
assert.equal(C.wifi("a;b","WPA","x:y\\z",true),"WIFI:T:WPA;S:a\\;b;P:x\\:y\\\\z;H:true;;");
assert.equal(C.wifi("Open","nopass","ignored",false),"WIFI:T:nopass;S:Open;;");
assert.throws(()=>C.wifi("","WPA","secret",false));
assert.throws(()=>C.wifi("a","WPA","",false));
const vc=C.vcard({first:"Alex",last:"Rivera",email:"alex@example.com",org:"Company, Ltd"});
assert(vc.includes("ORG:Company\\, Ltd"));assert(vc.includes("N:Rivera;Alex;;;"));assert.throws(()=>C.vcard({first:"A",url:"javascript:alert(1)"}));
assert.deepEqual(C.bulk("one\n\n two \r\nthree"),["one"," two ","three"]);assert.throws(()=>C.bulk(Array(31).fill("x").join("\n")));
assert.equal(C.itf14("1001234500001"),"10012345000017");assert.throws(()=>C.itf14("10012345000018"));
assert.equal(C.isbn("0-306-40615-2"),"9780306406157");assert.equal(C.isbn("978-0-306-40615-7"),"9780306406157");assert.throws(()=>C.isbn("9780306406158"));
assert.equal(C.palette("#369","triadic")[0],"#336699");for(let scheme of ["analogous","complementary","triadic","tetradic","monochrome"])assert(C.palette("#336699",scheme).every(c=>/^#[0-9A-F]{6}$/.test(c)));
assert.equal(C.pixel(51,102,153,255).hex,"#336699");assert.deepEqual(C.cropGeometry(400,200,100,100,50,50),{sx:100,sy:0,sw:200,sh:200,w:100,h:100});
async function run(){
 const examples=[
 ["qrcode",C.wifi("BuddyTech test","WPA","a:b;c\\d",true),"wifi","M"],
 ["qrcode",C.vcard({first:"Alex",last:"Rivera",email:"alex@example.com"}),"vcard","M"],
 ["qrcode","Hello World","qr","M"],
 ["qrcode","BuddyTech — smiles 世界","unicode","M"],
 ["microqrcode","12345","micro","L"],
 ["itf14",C.itf14("1001234500001"),"itf","M"],
 ["pdf417","BuddyTech PDF417 example","pdf417","M"],
 ["azteccode","BuddyTech Aztec example","aztec","M"],
 ["datamatrix","BuddyTech Data Matrix example","datamatrix","M"],
 ["ean13",C.isbn("0-306-40615-2"),"isbn","M"]
 ];
 const expected={};
 for(let [bcid,text,name,ecc] of examples){let r=B.svg(bcid,text,4,ecc);assert(r.svg.startsWith('<svg width='));let im=await loadImage(Buffer.from(r.svg)),c=createCanvas(r.width,r.height),ctx=c.getContext("2d");ctx.drawImage(im,0,0);fs.writeFileSync(path.join(out,name+".png"),c.toBuffer("image/png"));if(bcid==="qrcode"){const pixels=ctx.getImageData(0,0,c.width,c.height);const decoded=jsQR(pixels.data,c.width,c.height);assert.equal(decoded?.data,text,name)}expected[name]=text;console.log("PASS rendered",bcid,name,r.width,r.height)}
 fs.writeFileSync(path.join(out,"expected.json"),JSON.stringify(expected));
 assert.throws(()=>B.svg("microqrcode","x".repeat(35),4,"Q"));assert.throws(()=>B.svg("qrcode","x".repeat(701),4,"M"));assert.throws(()=>B.svg("not-real","x"));
 // Worker regex route; execute directly in a VM and validate captures and zero-width matching.
 let result;let scope={self:{postMessage:v=>result=v},jsQR,importScripts(){}};
 vm.runInNewContext(fs.readFileSync(require.resolve("../assets/online-tools/phase3-worker.js"),"utf8"),scope);
 scope.self.onmessage({data:{kind:"regex",pattern:"(?<word>ab)",flags:"g",source:"ab ab"}});assert(result.result.includes("2 matches"));assert(result.result.includes('Named word: "ab"'));
 scope.self.onmessage({data:{kind:"regex",pattern:"(?:)",flags:"gu",source:"😀"}});assert(result.result.includes("2 matches"));assert(result.result.includes("index 2"));
 scope.self.onmessage({data:{kind:"regex",pattern:"[",flags:"g",source:"a"}});assert(result.error);
 const bytes=fs.readFileSync(path.join(out,"qr.png"));const im=await loadImage(bytes),c=createCanvas(im.width,im.height),ctx=c.getContext("2d");ctx.drawImage(im,0,0);
 scope.self.onmessage({data:{kind:"qr",data:ctx.getImageData(0,0,c.width,c.height).data,width:c.width,height:c.height}});assert.equal(result.result,"Hello World");
 // Real raster logic using a Node canvas adapter (rather than a browser).
 const root={BTPhase3:C,BTImages:{open:async()=>{const im=await loadImage(bytes);im.close=()=>{};return im},blob:async c=>new Blob([c.toBuffer("image/png")],{type:"image/png"})}};
 vm.runInNewContext(fs.readFileSync(require.resolve("../assets/online-tools/phase3-images.js"),"utf8"),{window:root,document:{createElement:()=>createCanvas(1,1)}});
 let crop=await root.BTPhase3Images.crop({},"circle",100,75,50,50,20);assert.equal(crop.c.width,100);assert.equal(crop.c.height,100);assert.equal(crop.c.getContext("2d").getImageData(0,0,1,1).data[3],0);
 let sample=root.BTPhase3Images.sample(im,0,0);assert.equal(sample.hex,"#FFFFFF");
 // Run the actual SVG → PNG → ZIP routines with a local browser-shaped raster adapter.
 class LocalImage{set src(url){fetch(url).then(r=>r.arrayBuffer()).then(b=>loadImage(Buffer.from(b))).then(im=>{this.inner=im;this.onload()}).catch(()=>this.onerror())}}
 globalThis.Image=LocalImage;
 globalThis.document={createElement(){let c=createCanvas(1,1),get=c.getContext.bind(c);c.getContext=(...args)=>{let ctx=get(...args),draw=ctx.drawImage.bind(ctx);ctx.drawImage=(im,...a)=>draw(im.inner??im,...a);return ctx};c.toBlob=(callback,type)=>callback(new Blob([c.toBuffer("image/png")],{type}));return c}};
 globalThis.BTIcons=require("../assets/online-tools/phase1-icons.js");
 let single=await B.single("qrcode","Download test",4,"M","svg","test");assert.equal(single.b.type,"image/svg+xml;charset=utf-8");
 let zipped=await B.bulk(["BuddyTech","https://buddytechapps.com/","Smile!"],4,"M");let zip=Buffer.from(await zipped.b.arrayBuffer()),offset=0,i=0;
 for(const text of ["BuddyTech","https://buddytechapps.com/","Smile!"]){assert.equal(zip.readUInt32LE(offset),0x04034b50);let size=zip.readUInt32LE(offset+18),nameLen=zip.readUInt16LE(offset+26),extra=zip.readUInt16LE(offset+28),start=offset+30+nameLen+extra;assert.equal(zip.slice(offset+30,offset+30+nameLen).toString(),"qr-"+String(++i).padStart(2,"0")+".png");let img=await loadImage(zip.slice(start,start+size)),c=createCanvas(img.width,img.height),ctx=c.getContext("2d");ctx.drawImage(img,0,0);assert.equal(jsQR(ctx.getImageData(0,0,c.width,c.height).data,c.width,c.height)?.data,text);offset=start+size}
 fs.writeFileSync(path.join(out,"bulk.zip"),zip);
  console.log("PASS core, actual barcode rendering, QR decoding, regex worker logic and crop/pixel raster test.");
}
run().catch(e=>{console.error(e);process.exit(1)});
