import assert from "node:assert/strict";
import fs from "node:fs";
import {webcrypto} from "node:crypto";
if(!globalThis.crypto)globalThis.crypto=webcrypto;
const worker=(await import("data:text/javascript;base64,"+Buffer.from(fs.readFileSync(new URL("./quote-worker.js",import.meta.url),"utf8")).toString("base64"))).default;
const env={TURNSTILE_SECRET:"test",QUOTE_TO:"test@example.com",CRM_URL:"https://crm.example.com/receive",CRM_SECRET:"a".repeat(64),EMAIL:{send:async()=>{calls.push("email");}}};
let calls=[];let duplicate=false,spam=false;
globalThis.fetch=async (url,opts)=>{
 if(url.includes("siteverify")){calls.push("verify");return Response.json({success:!spam,hostname:"buddytechapps.com",action:"support"});}
 const d=JSON.parse(opts.body);
 assert.match(opts.headers["X-BT-Signature"],/^[a-f0-9]{64}$/);
 calls.push(d.action);return Response.json({ok:true,created:!duplicate});
};
const payload={kind:"support",name:"Test",email:"test@example.com",app:"pdf-master",details:"Synthetic request",token:"test-token",request_id:"a".repeat(32)};
const post=(origin="https://buddytechapps.com",body=payload)=>worker.fetch(new Request("https://worker.example.com/request",{method:"POST",headers:{"Origin":origin,"Content-Type":"application/json"},body:JSON.stringify(body)}),env);
assert.equal((await post()).status,200);assert.deepEqual(calls,["verify","store","email","delivery"]);
calls=[];duplicate=true;assert.equal((await post()).status,200);assert.deepEqual(calls,["verify","store"]);
calls=[];spam=true;assert.equal((await post()).status,400);assert.deepEqual(calls,["verify"]);
calls=[];assert.equal((await post("https://example.com")).status,403);assert.deepEqual(calls,[]);
assert.equal((await post("https://buddytechapps.com",{...payload,email:"bad"})).status,400);
console.log("PASS: request validation, spam proof, CRM first, email deduplication and origin restrictions");
