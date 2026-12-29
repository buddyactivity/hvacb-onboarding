(function(){
 'use strict';

 /* One small gap (px) between cart, invitation bar and menu bar. */
 var GAP=6;

 /*
  * iPad landscape must look exactly like desktop (left menu, bar at the
  * bottom, cart above it). The core theme gives every touch device up to
  * 1400px the bottom tab bar instead. From this plugin only, we switch those
  * core media rules off while a touch device is in landscape, so the very
  * same desktop rules apply. Nothing in the core files is edited, and the
  * original conditions are restored on rotation.
  */
  var landMQ=window.matchMedia('(min-width:901px) and (max-width:1400px) and (pointer:coarse) and (orientation:landscape)');
  var rewritten=[];
  var rewriteOn=false;

  function wantDesktopLayout(){
   return window.__hvacbForceTouchLand===true||landMQ.matches;
  }

  function eachMediaRule(fn){
   Array.prototype.forEach.call(document.styleSheets,function(sheet){
    var rules;
    try{rules=sheet.cssRules;}catch(e){return;}
    if(!rules)return;
    Array.prototype.forEach.call(rules,function(rule){
     if(rule.type===4)fn(rule);
    });
   });
  }

  function known(rule){
   for(var i=0;i<rewritten.length;i++){if(rewritten[i].rule===rule)return true;}
   return false;
  }

  function syncDesktopLayout(){
   var want=wantDesktopLayout();
   if(want){
    eachMediaRule(function(rule){
     if(known(rule))return;
     var mt=rule.media.mediaText;
     var next=null;
     if(/min-width:\s*901px[\s\S]*max-width:\s*1400px/.test(mt)){
      next='not all';
     }else if(/pointer:\s*fine/.test(mt)&&rule.cssText.indexOf('hvx-')>-1){
      next=mt.replace(/\(pointer:\s*fine\)/g,'(min-width: 1px)');
     }
     if(next===null||next===mt)return;
     try{
      rule.media.mediaText=next;
      rewritten.push({rule:rule,orig:mt});
     }catch(e){}
    });
    rewriteOn=true;
   }else if(rewriteOn){
    rewritten.forEach(function(item){
     try{item.rule.media.mediaText=item.orig;}catch(e){}
    });
    rewritten=[];
    rewriteOn=false;
   }
  }

  syncDesktopLayout();

  function init(){
  var bar=document.querySelector('.hvacb-claimbar');
  var panel=document.getElementById('hvacb-claimbar-expanded');
  if(!bar)return;
  var toggle=bar.querySelector('.hvacb-claimbar__toggle');
  if(!toggle||!panel)return;

  var body=document.body;
  var original={
   paddingTop:body.style.paddingTop,
   paddingBottom:body.style.paddingBottom
  };
  var shifted=[];
  /* Height of the fixed bottom menu (tab bar) when it is showing, else 0. */
  var tabShift=0;

  function isHeader(){
   return window.matchMedia('(max-width: 767px)').matches
    ? bar.getAttribute('data-mobile-position')==='header'
    : bar.getAttribute('data-desktop-position')==='header';
  }

  function clearShifts(){
   body.style.paddingTop=original.paddingTop;
   body.style.paddingBottom=original.paddingBottom;

   shifted.forEach(function(item){
    if(item.bottom==='')item.el.style.removeProperty('bottom');
    else item.el.style.bottom=item.bottom;

    if(item.zIndex==='')item.el.style.removeProperty('z-index');
    else item.el.style.zIndex=item.zIndex;

    if(item.pointerEvents==='')item.el.style.removeProperty('pointer-events');
    else item.el.style.pointerEvents=item.pointerEvents;

    if(item.transform)item.el.style.removeProperty('transform');
   });

   shifted=[];
  }

  /*
   * Height of the bottom menu bar (.hvx-tabbar) when it is visible and fixed
   * to the bottom of the screen. Phones and iPads in portrait use it.
   */
  function visibleTabBarHeight(){
   var tab=document.querySelector('.hvx-tabbar');
   if(!tab)return 0;
   var cs=getComputedStyle(tab);
   if(cs.display==='none'||cs.visibility==='hidden'||cs.position!=='fixed')return 0;
   var h=Math.ceil(tab.getBoundingClientRect().height);
   return h>0?h:0;
  }

  function shiftBottomElement(el,height){
   if(!el||el===bar||bar.contains(el)||panel.contains(el))return;
   if(el.closest('.fct-cart-drawer,.fct-checkout,[role="dialog"]'))return;
   /*
    * Layer order from the top: cart, invitation bar, menu bar. The menu bar
    * stays at the very bottom, so it is not lifted. The cart is placed
    * separately (placeCartOverBar) when a menu bar is showing.
    */
   if(tabShift>0&&(el.matches('.hvx-tabbar')||el.id==='sc-float'))return;

   var cs=getComputedStyle(el);
   if(cs.position!=='fixed')return;

   var r=el.getBoundingClientRect();
   var isBookingCart=el.id==='sc-float';
   if(r.height<24)return;

   /*
    * HVACB places its cart bar a little above the screen edge (24px on
    * desktop, 84px on mobile), so it is never flush with the bottom. Lift
    * it anyway, otherwise it stays under the claim bar and the chat widget
    * and its "View cart" button cannot be clicked.
    */
   if(!isBookingCart&&r.bottom<window.innerHeight-4)return;
   if(!isBookingCart&&r.width<window.innerWidth*.45)return;

   var current=parseFloat(cs.bottom);
   if(!isFinite(current))current=0;

   var bottom=el.style.bottom;
   var zIndex=el.style.zIndex;
   var pointerEvents=el.style.pointerEvents;
   var next='calc('+current+'px + '+height+'px)';

   el.style.setProperty('bottom',next,'important');

   if(isBookingCart){
    /*
     * The onboarding claim bar is a separate fixed layer (z-index 99990).
     * The HVACB booking cart must sit above it so the entire single cart
     * button, including .sc-float-arrow, remains hit-testable, but below
     * the HVACB booking sheet (.hb-sheet, z-index 100000) it opens.
     */
    el.style.setProperty('z-index','99995','important');
    el.style.setProperty('pointer-events','auto','important');
   }

   shifted.push({
    el:el,
    bottom:bottom,
    zIndex:zIndex,
    pointerEvents:pointerEvents
   });
  }

  /*
   * With a menu bar at the bottom: cart on top, invitation bar in the middle,
   * menu bar underneath, with exactly GAP pixels between each of them. The
   * cart is placed from the real height of the invitation bar, and the
   * theme's own cart offset/transform is cancelled.
   */
  function placeCartOverBar(cartBottom){
   var cart=document.getElementById('sc-float');
   if(!cart)return;
   if(cart.closest('.fct-cart-drawer,.fct-checkout,[role="dialog"]'))return;
   if(getComputedStyle(cart).position!=='fixed')return;
   if(cart.getBoundingClientRect().height<24)return;
   shifted.push({
    el:cart,
    bottom:cart.style.bottom,
    zIndex:cart.style.zIndex,
    pointerEvents:cart.style.pointerEvents,
    transform:true
   });
   cart.style.setProperty('bottom',cartBottom+'px','important');
   cart.style.setProperty('transform','none','important');
   cart.style.setProperty('z-index','99995','important');
   cart.style.setProperty('pointer-events','auto','important');
  }

  function reserveSpace(){
   applyReserveSpace();
   /*
    * Drop the style changes made just above, so the cart observer does not
    * call reserveSpace again on every frame.
    */
   if(cartObserver)cartObserver.takeRecords();
  }

  function applyReserveSpace(){
   syncDesktopLayout();
   clearShifts();
   tabShift=0;
   if(!panel.hidden)return;

   var rect=bar.getBoundingClientRect();
   var height=Math.ceil(rect.height);
   if(height<1)return;

   if(isHeader()){
    var base=parseFloat(getComputedStyle(body).paddingTop)||0;
    body.style.paddingTop=(base+height)+'px';
    return;
   }

   var baseBottom=parseFloat(getComputedStyle(body).paddingBottom)||0;
   body.style.paddingBottom=(baseBottom+height)+'px';

   tabShift=visibleTabBarHeight();
   if(tabShift>0){
    var barBottom=tabShift+GAP;
    bar.style.setProperty('bottom',barBottom+'px','important');
    shifted.push({el:bar,bottom:'',zIndex:'',pointerEvents:''});
    var barH=bar.getBoundingClientRect().height;
    placeCartOverBar(barBottom+barH+GAP);
   }

   Array.prototype.forEach.call(
    document.querySelectorAll('#sc-float, body nav, body [role="navigation"], body [data-bottom-nav], body .bottom-nav, body .mobile-bottom-nav'),
    function(el){shiftBottomElement(el,height);}
   );
  }

  /*
   * HVACB may create #sc-float after this plugin has initialized, because
   * the booking UI is rendered independently. Watch the body as well as
   * the cart itself so the reservation is applied when the cart appears.
   */
  var cartObserver=null;
  function observeCart(){
   var bookingCart=document.getElementById('sc-float');
   if(!bookingCart||cartObserver)return;

   if(window.MutationObserver){
    cartObserver=new MutationObserver(function(){
     window.requestAnimationFrame(reserveSpace);
    });
    cartObserver.observe(bookingCart,{
     attributes:true,
     attributeFilter:['hidden','class','style']
    });
   }

   if(window.ResizeObserver){
    new ResizeObserver(function(){
     window.requestAnimationFrame(reserveSpace);
    }).observe(bookingCart);
   }

   window.requestAnimationFrame(reserveSpace);
  }

  if(window.MutationObserver){
   new MutationObserver(function(){
    observeCart();
    window.requestAnimationFrame(reserveSpace);
   }).observe(body,{childList:true,subtree:true});
  }

  observeCart();

  function setExpanded(open){
   toggle.setAttribute('aria-expanded',open?'true':'false');
   panel.hidden=!open;
   bar.style.visibility=open?'hidden':'';
   body.classList.toggle('hvx-lock',open);

   if(open){
    clearShifts();
    panel.scrollTop=0;
    var x=panel.querySelector('[data-hvx-close]');
    if(x)setTimeout(function(){
     try{x.focus({preventScroll:true});}catch(e){}
    },50);
   }else{
    requestAnimationFrame(reserveSpace);
   }
  }

  toggle.addEventListener('click',function(){
   setExpanded(panel.hidden);
  });

  panel.addEventListener('click',function(e){
   if(e.target.closest('[data-hvx-close]')){
    setExpanded(false);
    toggle.focus();
   }
  });

  document.addEventListener('keydown',function(e){
   if(e.key==='Escape'&&!panel.hidden&&!panel.querySelector('.hvx-modal:not([hidden]),.hvx-sheet:not([hidden])')){
    setExpanded(false);
    toggle.focus();
   }
  });

  window.addEventListener('resize',function(){
   observeCart();
   reserveSpace();
  });
  window.addEventListener('orientationchange',function(){
   window.setTimeout(reserveSpace,120);
  });

  if(window.ResizeObserver){
   new ResizeObserver(reserveSpace).observe(bar);
  }

  function updateClaimCountdown(){
   var nodes=document.querySelectorAll('[data-claim-expiry]');
   nodes.forEach(function(node){
    var expiry=parseInt(node.getAttribute('data-claim-expiry')||'0',10)*1000;
    var sec=expiry>0?Math.max(0,Math.floor((expiry-Date.now())/1000)):0;
    var vals={
     d:Math.floor(sec/86400),
     h:Math.floor(sec%86400/3600),
     m:Math.floor(sec%3600/60),
     s:sec%60
    };

    Object.keys(vals).forEach(function(unit){
     var el=node.querySelector('[data-claim-unit="'+unit+'"]');
     if(el)el.textContent=String(vals[unit]).padStart(2,'0');
    });
   });
  }

  updateClaimCountdown();
  if(document.querySelector('[data-claim-expiry]')){
   window.setInterval(updateClaimCountdown,1000);
  }

  setExpanded(false);
 }

 if(document.readyState==='loading'){
  document.addEventListener('DOMContentLoaded',function(){syncDesktopLayout();init();});
 }else{
  init();
 }
 window.addEventListener('load',syncDesktopLayout);
 if(landMQ.addEventListener)landMQ.addEventListener('change',syncDesktopLayout);
})();
