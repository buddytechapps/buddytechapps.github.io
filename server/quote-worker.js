const PRODUCTION=["https://buddytechapps.com","https://www.buddytechapps.com"];
const SERVICES={"website-development":"Website development","android-development":"Android app development","maintenance":"Website & app maintenance","custom-software":"Custom software & automation","other":"Something else"};
const KINDS={quote:"Project quote",business:"Business enquiry",support:"App support",privacy:"Privacy request",deletion:"Deletion request"};
const APPS={"":"Not applicable","pdf-master":"PDF Master","cv-maker":"CV Maker","touchx":"TouchX","unravel":"Unravel","doodlejoy":"DoodleJoy","fruit-fusion":"Fruit Fusion","brick-rush":"Brick Rush","driveready-uk":"DriveReady UK","website":"Website"};
const BUDGETS=new Set(["Not sure yet","Under £250","£250–£500","£500–£1,000","£1,000–£2,500","£2,500+"]);
const s=(v,max)=>typeof v==="string"&&[...v.trim()].length<=max?v.trim():null;
function response(origin,allowed,status,body){
 const headers={"Content-Type":"application/json; charset=utf-8","Cache-Control":"no-store","Vary":"Origin","X-Content-Type-Options":"nosniff"};
 if(allowed){headers["Access-Control-Allow-Origin"]=origin;headers["Access-Control-Allow-Methods"]="POST, OPTIONS";headers["Access-Control-Allow-Headers"]="Content-Type";}
 return new Response(status===204?null:JSON.stringify(body),{status,headers});
}
async function crm(env,payload){
 const raw=JSON.stringify(payload),timestamp=String(Math.floor(Date.now()/1000)),enc=new TextEncoder();
 const key=await crypto.subtle.importKey("raw",enc.encode(env.CRM_SECRET),{name:"HMAC",hash:"SHA-256"},false,["sign"]);
 const signed=await crypto.subtle.sign("HMAC",key,enc.encode(timestamp+"."+raw));
 const sig=Array.from(new Uint8Array(signed),b=>b.toString(16).padStart(2,"0")).join("");
 const res=await fetch(env.CRM_URL,{method:"POST",headers:{"Content-Type":"application/json","X-BT-Timestamp":timestamp,"X-BT-Signature":sig},body:raw,redirect:"error",signal:AbortSignal.timeout(8000)});
 const result=await res.json();
 if(!res.ok||result.ok!==true)throw Error("CRM unavailable");
 return result;
}
export default {async fetch(request,env){
 const origin=request.headers.get("Origin")||"";
 // A separate staging Worker may be limited to its explicitly configured origin, with its own secret.
 const origins=env.STAGING_ORIGIN?[env.STAGING_ORIGIN]:PRODUCTION;
 const allowed=origins.includes(origin);
 const reply=(status,body)=>response(origin,allowed,status,body);
 const url=new URL(request.url);
 if(url.pathname!=="/quote"&&url.pathname!=="/request")return reply(404,{ok:false,message:"Not found"});
 if(!allowed)return reply(403,{ok:false,message:"Origin not allowed."});
 if(request.method==="OPTIONS")return reply(204,null);
 if(request.method!=="POST")return reply(405,{ok:false,message:"Method not allowed."});
 if(!request.headers.get("Content-Type")?.startsWith("application/json"))return reply(415,{ok:false,message:"Invalid request type."});
 if(Number(request.headers.get("Content-Length")||0)>16000)return reply(413,{ok:false,message:"Request too large."});
 let d;
 try{const raw=await request.text();if(raw.length>16000)return reply(413,{ok:false,message:"Request too large."});d=JSON.parse(raw);}catch{return reply(400,{ok:false,message:"Invalid form data."});}
 if(!d||typeof d!=="object"||Array.isArray(d))return reply(400,{ok:false,message:"Invalid form data."});
 const kind=url.pathname==="/quote"?"quote":s(d.kind,16),name=s(d.name,100),email=s(d.email,180),app=s(d.app??"",40),business=s(d.business??"",120),service=s(d.service??"",40),budget=s(d.budget??"",40),timeline=s(d.timeline??"",120),details=s(d.details,1500),token=s(d.token,2048),requestId=s(d.request_id??(kind==="quote"?crypto.randomUUID().replace(/-/g,""):""),32);
 if(!kind||!Object.hasOwn(KINDS,kind)||(url.pathname==="/request"&&kind==="quote")||!name||!email||!/^[-.!#$%&'*+/=?^_\x60{|}~0-9A-Z]+@[A-Z0-9.-]+\.[A-Z]{2,}$/i.test(email)||/[\r\n]/.test(email)||!details||!token||!requestId||!/^[a-f0-9]{32}$/.test(requestId)||d.website||app===null||business===null||service===null||budget===null||timeline===null||(!Object.hasOwn(APPS,app))||(kind==="quote"&&(!Object.hasOwn(SERVICES,service)||!BUDGETS.has(budget))))return reply(400,{ok:false,message:"Check the required fields and complete the security check."});
 if(!env.TURNSTILE_SECRET||!env.QUOTE_TO||!env.EMAIL||!env.CRM_URL||!env.CRM_SECRET||env.CRM_SECRET.length<48||!env.CRM_URL.startsWith("https://"))return reply(503,{ok:false,message:"Enquiry service temporarily unavailable. Please use the published email address."});
 try{
  const verify=await fetch("https://challenges.cloudflare.com/turnstile/v0/siteverify",{method:"POST",headers:{"Content-Type":"application/x-www-form-urlencoded"},body:new URLSearchParams({secret:env.TURNSTILE_SECRET,response:token}),signal:AbortSignal.timeout(8000)});
  const proof=await verify.json();
  if(!verify.ok||!proof.success||proof.hostname!==new URL(origin).hostname||proof.action!==(kind==="quote"?"quote":"support"))return reply(400,{ok:false,message:"Security check expired or failed. Please try again."});
 }catch{return reply(503,{ok:false,message:"Security check unavailable. Please try again."});}
 const data={action:"store",request_id:requestId,kind,name,email,app,business,service,budget,timeline,details};
 let stored;
 try{stored=await crm(env,data);}catch{return reply(503,{ok:false,message:"We couldn't save your enquiry. Please try again."});}
 if(!stored.created)return reply(200,{ok:true}); // Idempotent retry: don't send a second notification.
 const body=[KINDS[kind],"","Name: "+name,"Email: "+email, ...(kind==="quote"?["Business: "+(business||"Not provided"),"Service: "+SERVICES[service],"Budget: "+budget,"Timeline: "+(timeline||"Not specified")]:["App: "+APPS[app]]),"","Message:",details].join("\n");
 let delivery="failed";
 try{await env.EMAIL.send({from:"contact@buddytechapps.com",to:env.QUOTE_TO,replyTo:email,subject:"BuddyTech: "+KINDS[kind],text:body}); delivery="sent";}
 catch{console.error("BuddyTech enquiry email notification failed");}
 try{await crm(env,{action:"delivery",request_id:requestId,delivery});}catch{console.error("BuddyTech enquiry notification state unavailable");}
 return reply(200,{ok:true}); // CRM is durable even if email delivery fails.
}};
