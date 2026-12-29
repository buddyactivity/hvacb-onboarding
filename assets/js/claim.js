(function(){'use strict';function init(){var c=window.HVACBSalonClaim||{},root=document.querySelector('.hvacb-claim-page');if(!root)return;var expiry=parseInt(c.expiry||0,10)*1000;function pad(n){return String(Math.max(0,n)).padStart(2,'0')}
function updateTime(){var sec=Math.max(0,Math.floor((expiry-Date.now())/1000)),d=Math.floor(sec/86400),h=Math.floor(sec%86400/3600),m=Math.floor(sec%3600/60),s=sec%60;
root.querySelectorAll('[data-unit="days"]').forEach(function(e){e.textContent=pad(d)});root.querySelectorAll('[data-unit="hours"]').forEach(function(e){e.textContent=pad(h)});root.querySelectorAll('[data-unit="minutes"]').forEach(function(e){e.textContent=pad(m)});root.querySelectorAll('[data-unit="seconds"]').forEach(function(e){e.textContent=pad(s)});
document.querySelectorAll('[data-unit="sticky-d"]').forEach(function(e){e.textContent=pad(d)});document.querySelectorAll('[data-unit="sticky-h"]').forEach(function(e){e.textContent=pad(h)});document.querySelectorAll('[data-unit="sticky-m"]').forEach(function(e){e.textContent=pad(m)});document.querySelectorAll('[data-unit="sticky-s"]').forEach(function(e){e.textContent=pad(s)});
}
if(expiry){updateTime();setInterval(updateTime,1000)}
var businessName=c.businessName||'Your business',businessAddress=c.businessAddress||'',industry=(c.industry||'').trim(),businessType=industry||'business';
root.querySelectorAll('[data-business-name]').forEach(function(e){e.textContent=businessName});root.querySelectorAll('[data-business-address]').forEach(function(e){e.textContent=businessAddress||'Business address unavailable'});root.querySelectorAll('[data-business-industry]').forEach(function(e){e.textContent=industry});root.querySelectorAll('[data-business-type]').forEach(function(e){e.textContent=businessType});root.querySelectorAll('[data-google-business-profile-url]').forEach(function(e){if(c.googleBusinessProfileUrl){e.href=c.googleBusinessProfileUrl;e.hidden=false}else{e.hidden=true}});
/* Replace copy in existing elements only; no markup, classes, layout, or styling changes. */
var accent=root.querySelector('.hvacb-hero h1 .accent');if(accent)accent.textContent='Your '+businessType+' Is Ready';
var heroClaim=root.querySelector('.hvacb-hero .hvacb-open-claim');if(heroClaim)heroClaim.textContent='Claim My '+businessType+' — Free';
var verifyHeading=root.querySelector('#claim-form-section .hvacb-section-title');if(verifyHeading)verifyHeading.textContent='Is This Your '+businessType+'? Claim It — Free';
var confirmLabel=root.querySelector('#hvacb-claim-form .hvacb-check span');if(confirmLabel)confirmLabel.textContent='Yes, this is my '+businessType+' and I want to claim it.';
var urgency=root.querySelector('.hvacb-urgency');if(urgency&&industry)urgency.textContent='Reserved, not guaranteed. If this isn’t claimed before the countdown ends, we’ll offer this same advantage to another '+businessType+' nearby.';
var dynamicCopy={business_name:businessName,business_address:businessAddress,industry:industry};root.querySelectorAll('[data-hvacb-dynamic]').forEach(function(e){var template=e.getAttribute('data-hvacb-dynamic')||e.textContent;e.textContent=template.replace(/{{\s*business_name\s*}}/gi,businessName).replace(/{{\s*business_address\s*}}/gi,businessAddress).replace(/{{\s*industry\s*}}/gi,industry)});
root.querySelectorAll('[data-video-call]').forEach(function(e){if(c.videoUrl)e.href=c.videoUrl;else e.style.display='none'});root.querySelectorAll('[data-home-url]').forEach(function(e){e.href=c.homeUrl||'/'});
(function(){var list=Array.isArray(c.proofLogos)?c.proofLogos.filter(function(p){return p&&p.name}):[];var mount=root.querySelector('[data-proof-list]');if(!mount||!list.length)return;var target=Math.max(3,Math.min(list.length,4)),items=[];for(var i=0;i<target;i++)items.push(list[i%list.length]);mount.innerHTML=items.map(function(p){var initials=p.name.split(/\s+/).map(function(w){return w[0]||''}).slice(0,2).join('').toUpperCase();var logo=p.logo?'<img src="'+p.logo.replace(/"/g,'&quot;')+'" alt="">':initials;return '<div class="hvacb-proof-item"><span class="hvacb-proof-logo">'+logo+'</span><div><strong>'+p.name+'</strong><span>Now live on HVACB</span></div></div>'}).join('')})();
var reveal=root.querySelectorAll('.hvacb-reveal');if('IntersectionObserver' in window){var io=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('is-visible');io.unobserve(e.target)}})},{threshold:.1});reveal.forEach(function(e){io.observe(e)})}else reveal.forEach(function(e){e.classList.add('is-visible')});
var form=root.querySelector('#hvacb-claim-form');
var stage=c.stage||{},stageKey=stage.key||'open';
if(stageKey!=='open'){
var stageBox=document.createElement('div');stageBox.className='hvacb-claim-stage-notice';stageBox.setAttribute('role','status');
var stageTitle=document.createElement('strong');stageTitle.textContent=stage.public||'Claim Status';stageBox.appendChild(stageTitle);
var stageMessage=document.createElement('p');stageMessage.textContent=stage.message||'You can submit a claim for ownership verification.';stageBox.appendChild(stageMessage);
var stageMount=root.querySelector('#claim-form-section')||root;
stageMount.insertBefore(stageBox,stageMount.firstChild);
}
if(stageKey==='verified'){
if(form)form.hidden=true;
root.querySelectorAll('.hvacb-open-claim').forEach(function(b){b.hidden=true;});
var sticky=document.querySelector('.hvacb-sticky-claim');if(sticky)sticky.hidden=true;
}else if(stage.button){
root.querySelectorAll('.hvacb-open-claim').forEach(function(b){b.textContent=stage.button;});
}
function error(field,msg){var e=root.querySelector('[data-error="'+field+'"]');if(e)e.textContent=msg;var i=form&&form.querySelector('[name="'+field+'"]');if(i){i.classList.add('has-error');i.setAttribute('aria-invalid','true')}}function clearErrors(){if(!form)return;form.querySelectorAll('.has-error').forEach(function(i){i.classList.remove('has-error');i.removeAttribute('aria-invalid')});form.querySelectorAll('.hvacb-field-error').forEach(function(e){e.textContent=''})}
function submitClaim(e){e.preventDefault();clearErrors();var status=form.querySelector('.hvacb-form-status'),btn=form.querySelector('[type="submit"]'),original=btn.textContent;status.textContent='';
var ownerInput=form.querySelector('[name="owner_name"]'),roleInput=form.querySelector('[name="designation"]'),confirmInput=form.querySelector('[name="confirm_business"]');
var owner=(ownerInput&&ownerInput.value||'').trim(),role=(roleInput&&roleInput.value||'').trim(),confirmed=!!(confirmInput&&confirmInput.checked),valid=true;
if(!owner){error('owner_name','Please add your name.');valid=false}if(!role){error('designation','Please choose your role.');valid=false}if(!confirmed){status.textContent='Please confirm this is your business before continuing.';valid=false}if(!valid)return;
var target=(c.hvacbPhone||'').replace(/[^0-9+]/g,'');if(!target){status.textContent='WhatsApp verification isn’t set up yet. Please call us instead.';return}
var details=[];if(industry)details.push('Industry: '+industry);if(businessAddress)details.push('Business address: '+businessAddress);
var message='Hi HVACB, I want to claim '+businessName+' on HVACB. My name is '+owner+' ('+role+').'+(details.length?'\n'+details.join('\n'):'')+'\nPlease verify me against my business’s Google Business Profile number.';
window.open('https://wa.me/'+target+'?text='+encodeURIComponent(message),'_blank','noopener');
btn.disabled=true;btn.textContent='OPENED IN WHATSAPP';status.textContent='WhatsApp opened in a new tab — send the message to complete your claim.';
setTimeout(function(){btn.disabled=false;btn.textContent=original},4000);
}
if(form)form.addEventListener('submit',submitClaim);
root.querySelectorAll('[data-faq]').forEach(function(item){var q=item.querySelector('[data-faq-question]');if(q)q.addEventListener('click',function(){var open=item.classList.toggle('is-open');q.setAttribute('aria-expanded',open?'true':'false')})});root.querySelectorAll('.hvacb-open-claim').forEach(function(b){b.addEventListener('click',function(e){var target=root.querySelector('#claim-form-section');if(target){e.preventDefault();target.scrollIntoView({behavior:'smooth',block:'start'});setTimeout(function(){var first=target.querySelector('input');if(first)first.focus()},450)}})});
}document.addEventListener('DOMContentLoaded',init);})();