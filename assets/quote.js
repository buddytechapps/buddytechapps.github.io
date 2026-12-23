(()=>{
"use strict";
const form=document.querySelector("#quote-form");if(!form)return;
const button=document.querySelector("#quote-submit"),status=document.querySelector("#quote-status"),select=form.elements.service;
const preselect=new URLSearchParams(location.search).get("service");
if([...select.options].some(option=>option.value===preselect))select.value=preselect;
let token="",widget=null,sending=false,complete=false;
function message(text,state="neutral"){status.textContent=text;status.dataset.state=state;}
function update(){button.disabled=sending||complete||!token;button.textContent=sending?"Sending…":complete?"Enquiry sent":"Send enquiry";}
function resetWidget(){token="";if(widget!==null&&window.turnstile)window.turnstile.reset(widget);update();}
window.buddytechTurnstileReady=()=>{
  try{
    widget=window.turnstile.render("#quote-security",{
      sitekey:"0x4AAAAAAG-pAnz9bz6nxfdE",action:"quote",theme:"dark",size:"flexible",appearance:"interaction-only",
      callback(value){token=value;if(!sending&&!complete)message("Ready to send.");update();},
      "expired-callback"(){token="";if(!sending&&!complete)message("Refreshing the security check…");update();},
      "error-callback"(){token="";if(!sending&&!complete)message("Security check could not load. Refresh the page or email us directly.","error");update();}
    });
  }catch{message("Security check could not load. Refresh the page or email us directly.","error");}
};
const checkTimer=setTimeout(()=>{if(widget===null&&!complete)message("The security check is taking longer than expected. Refresh the page or email us directly.","error");},12000);
form.addEventListener("submit",async event=>{
  event.preventDefault();if(sending||complete||!form.reportValidity())return;
  if(!token){message("Please complete the security check.","error");return;}
  sending=true;update();message("Sending your enquiry…");
  const data=Object.fromEntries(new FormData(form));delete data["cf-turnstile-response"];data.token=token;
  const controller=new AbortController();const timeout=setTimeout(()=>controller.abort(),20000);
  try{
    const response=await fetch("https://buddytech-enquiries.mlksmn259.workers.dev/quote",{method:"POST",headers:{"Content-Type":"application/json"},body:JSON.stringify(data),signal:controller.signal,credentials:"omit"});
    const result=await response.json();
    if(!response.ok||result.ok!==true){message(typeof result.message==="string"?result.message:"Your enquiry couldn't be sent. Please try again.","error");resetWidget();return;}
    complete=true;token="";form.reset();clearTimeout(checkTimer);message("Thank you! Your enquiry has been sent. We'll get back to you using the email address you provided.","success");
  }catch{message("We couldn't confirm delivery. Your details have been kept here. Please try again or email contact@buddytechapps.com.","error");resetWidget();}
  finally{clearTimeout(timeout);sending=false;update();}
});
})();
