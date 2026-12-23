const ORIGINS=new Set(["https://buddytechapps.com","https://www.buddytechapps.com"]);
const SERVICES={"website-development":"Website development","android-development":"Android app development","maintenance":"Website & app maintenance","custom-software":"Custom software & automation","other":"Something else"};
const BUDGETS=new Set(["Not sure yet","Under £250","£250–£500","£500–£1,000","£1,000–£2,500","£2,500+"]);
const s=(v,max)=>typeof v==="string"&&v.trim().length<=max?v.trim():null;
function response(origin,status,body){
  const headers={"Content-Type":"application/json; charset=utf-8","Cache-Control":"no-store","Vary":"Origin","X-Content-Type-Options":"nosniff"};
  if(ORIGINS.has(origin)){headers["Access-Control-Allow-Origin"]=origin;headers["Access-Control-Allow-Methods"]="POST, OPTIONS";headers["Access-Control-Allow-Headers"]="Content-Type";}
  return new Response(status===204?null:JSON.stringify(body),{status,headers});
}
export default {async fetch(request,env){
  const origin=request.headers.get("Origin")||"";
  const url=new URL(request.url);
  if(url.pathname!=="/quote")return response(origin,404,{ok:false,message:"Not found"});
  if(!ORIGINS.has(origin))return response(origin,403,{ok:false,message:"Origin not allowed."});
  if(request.method==="OPTIONS")return response(origin,204,null);
  if(request.method!=="POST")return response(origin,405,{ok:false,message:"Method not allowed."});
  if(!request.headers.get("Content-Type")?.startsWith("application/json"))return response(origin,415,{ok:false,message:"Invalid request type."});
  if(Number(request.headers.get("Content-Length")||0)>16000)return response(origin,413,{ok:false,message:"Request too large."});
  let d;
  try{const raw=await request.text();if(raw.length>16000)return response(origin,413,{ok:false,message:"Request too large."});d=JSON.parse(raw);}catch{return response(origin,400,{ok:false,message:"Invalid form data."});}
  if(!d||typeof d!=="object"||Array.isArray(d))return response(origin,400,{ok:false,message:"Invalid form data."});
  const name=s(d.name,100),email=s(d.email,180),business=s(d.business||"",120),service=s(d.service,40),budget=s(d.budget||"Not sure yet",40),timeline=s(d.timeline||"",120),details=s(d.details,1500),token=s(d.token,2048);
  if(!name||!email||!/^[-.!#$%&'*+/=?^_`{|}~0-9A-Z]+@[A-Z0-9.-]+\.[A-Z]{2,}$/i.test(email)||/[\r\n]/.test(email)||business===null||!service||!Object.hasOwn(SERVICES,service)||!BUDGETS.has(budget)||timeline===null||!details||!token||d.website)return response(origin,400,{ok:false,message:"Check the required fields and complete the security check."});
  if(!env.TURNSTILE_SECRET||!env.QUOTE_TO||!env.EMAIL)return response(origin,503,{ok:false,message:"Enquiry service temporarily unavailable."});
  try{
    const verify=await fetch("https://challenges.cloudflare.com/turnstile/v0/siteverify",{method:"POST",headers:{"Content-Type":"application/x-www-form-urlencoded"},body:new URLSearchParams({secret:env.TURNSTILE_SECRET,response:token})});
    const proof=await verify.json();
    if(!verify.ok||!proof.success||!["buddytechapps.com","www.buddytechapps.com"].includes(proof.hostname)||proof.action!=="quote")return response(origin,400,{ok:false,message:"Security check expired or failed. Please try again."});
  }catch{return response(origin,503,{ok:false,message:"Security check unavailable. Please try again."});}
  const body=["New BuddyTech website enquiry","","Name: "+name,"Email: "+email,"Business: "+(business||"Not provided"),"Service: "+SERVICES[service],"Budget: "+budget,"Timeline: "+(timeline||"Not specified"),"","Project details:",details].join("\n");
  try{
    await env.EMAIL.send({from:"contact@buddytechapps.com",to:env.QUOTE_TO,replyTo:email,subject:"BuddyTech website enquiry: "+SERVICES[service],text:body});
    return response(origin,200,{ok:true});
  }catch(error){console.error("Quote email delivery failed",error?.code||"SEND_FAILED");return response(origin,502,{ok:false,message:"We couldn't send your enquiry. Please try again or email contact@buddytechapps.com."});}
}};
