(function(){'use strict';
var body=document.body;
if(!body||body.dataset.sidebarReady==='true')return;
body.dataset.sidebarReady='true';
body.classList.add('sp-layout','menu-body-expanded');
var root=new URL('../../../',document.currentScript.src);
function page(label,path,key,children){return {label:label,path:path||'',key:key||'',children:children||[]};}
var nav=[
 page('صفحه اصلی','index.html','home'),
 page('طرح جامع بورسی','', '',[
  page('طرح جامع بورسی؛ سند مادر','01-planning/01-reference-plans/comprehensive-stock-market-plan.html','master-plan')
 ]),
 page('محصول محوری؛ بورس‌یار','', '',[
  page('طرح محصول بورس‌یار','01-planning/01-reference-plans/boursyar-tarh.html','stock-market-yar'),
  page('معماری سکوی بورس‌یار','01-planning/01-reference-plans/boursyar-platform-blueprint.html','platform-blueprint'),
  page('دستیار هوشمند بورسی','01-planning/01-reference-plans/boursyar-ai-assistant.html','ai-assistant')
 ]),
 page('حکمرانی و راهبری','', '',[
  page('نظام راهبری و دسترسی','01-planning/01-reference-plans/governance-access.html','governance-access'),
  page('ماتریس یکپارچگی','01-planning/01-reference-plans/integration-matrix.html','integration-matrix')
 ]),
 page('اسناد و مطالعات مرجع','', '',[
  page('طرح مرجع پیشین بازار سرمایه','01-planning/01-reference-plans/stock-market-tarh.html','stock-market-plan')
 ])
];
var current=body.getAttribute('data-sidebar-page')||'home';
function active(x){return !!x.key&&x.key===current;}
function branchActive(x){return active(x)||(x.children||[]).some(branchActive);}
function render(items,depth){return items.map(function(x){
 var children=x.children&&x.children.length,selected=active(x),branch=branchActive(x);
 if(children)return '<div class="sp-group'+(branch?' is-current':'')+'"><div class="sp-item-wrap"><button class="'+(depth?'sp-subitem':'sp-item')+'" type="button" data-branch-toggle aria-expanded="'+(branch?'true':'false')+'"><span class="sp-label">'+x.label+'</span></button></div><div class="sp-sub'+(branch?' is-open':'')+'">'+render(x.children,depth+1)+'</div></div>';
 return '<div class="sp-group"><div class="sp-item-wrap"><a class="'+(depth?'sp-subitem':'sp-item')+(selected?' active':'')+'" href="'+new URL(x.path,root).href+'"'+(selected?' aria-current="page"':'')+'><span class="sp-label">'+x.label+'</span></a></div></div>';
 }).join('');}
var aside=document.createElement('aside');
aside.className='sp-sidebar';
aside.setAttribute('aria-label','منوی صفحات بورس‌یار');
aside.innerHTML='<div class="sp-brand"><span class="sp-mark">ب</span><div class="sp-brand-text"><strong>بورس‌یار</strong><small>طرح جامع و محصولات بازار سرمایه</small></div></div><nav class="sp-nav" aria-label="صفحات اصلی و اسناد">'+render(nav,0)+'</nav>';
body.prepend(aside);
aside.querySelectorAll('[data-branch-toggle]').forEach(function(btn){btn.addEventListener('click',function(){var sub=btn.closest('.sp-group').querySelector(':scope > .sp-sub');var open=sub.classList.toggle('is-open');btn.setAttribute('aria-expanded',String(open));});});
var back=document.createElement('button');back.type='button';back.className='sp-back-top';back.setAttribute('aria-label','بازگشت به بالای صفحه');back.textContent='↑';body.appendChild(back);
function updateBack(){back.classList.toggle('is-visible',window.scrollY>240);}
back.addEventListener('click',function(){window.scrollTo({top:0,behavior:'smooth'});});
window.addEventListener('scroll',updateBack,{passive:true});updateBack();
if(window.innerWidth<=850){
 aside.classList.add('menu-collapsed');body.classList.add('menu-body-collapsed');
 var mobile=document.createElement('button');mobile.type='button';mobile.className='sp-mobile-btn';mobile.textContent='فهرست';mobile.setAttribute('aria-label','باز کردن منوی صفحات');mobile.setAttribute('aria-expanded','false');body.appendChild(mobile);
 var overlay=document.createElement('button');overlay.type='button';overlay.className='sp-overlay';overlay.setAttribute('aria-label','بستن منوی کناری');body.appendChild(overlay);
 function close(){aside.classList.remove('is-open');overlay.classList.remove('is-visible');mobile.setAttribute('aria-expanded','false');}
 mobile.addEventListener('click',function(){var open=!aside.classList.contains('is-open');aside.classList.toggle('is-open',open);overlay.classList.toggle('is-visible',open);mobile.setAttribute('aria-expanded',String(open));});
 overlay.addEventListener('click',close);
 aside.querySelectorAll('a').forEach(function(a){a.addEventListener('click',close);});
}
})();