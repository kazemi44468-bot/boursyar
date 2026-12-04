(function(){'use strict';
var body=document.body;if(!body)return;
var base='../../../';
var master='comprehensive-stock-market-plan.html';
var access='governance-access.html';
var matrix='integration-matrix.html';
var nav=[
 {n:'طرح مادر',h:master+'#vision',c:[['نمای کلی و چشم‌انداز',master+'#vision'],['دامنه اکوسیستم',master+'#scope'],['نقشه معماری',master+'#architecture'],['نقشه راه',master+'#roadmap']]},
 {n:'۱۲ حوزه تخصصی',h:master+'#domains',c:[
 ['۰۱ آموزش و توانمندسازی',master+'#domain-01'],['۰۲ دانش و پژوهش',master+'#domain-02'],['۰۳ اطلاعات و داده',master+'#domain-03'],['۰۴ تحلیل و تصمیم‌سازی',master+'#domain-04'],['۰۵ ابزارها و فناوری',master+'#domain-05'],['۰۶ هوش مصنوعی و دستیارها',master+'#domain-06'],['۰۷ سرمایه‌گذاری و دارایی',master+'#domain-07'],['۰۸ معاملات و شبیه‌سازی',master+'#domain-08'],['۰۹ خدمات و پشتیبانی',master+'#domain-09'],['۱۰ رسانه و ارتباطات',master+'#domain-10'],['۱۱ کسب‌وکار و تجاری‌سازی',master+'#domain-11'],['۱۲ حکمرانی و راهبری',master+'#domain-12']]},
 {n:'قابلیت‌های مشترک',h:master+'#horizontal',c:[['قابلیت‌های افقی',master+'#horizontal'],['ماتریس ارتباط و مالکیت',matrix],['مالکیت و مرزبندی',master+'#ownership']] },
 {n:'محصولات و سامانه‌ها',h:master+'#products',c:[['فهرست محصولات',master+'#products'],['طرح محصول بورس‌یار','boursyar-tarh.html'],['معماری بورس‌یار و شبیه‌ساز','boursyar-platform-blueprint.html'],['دستیار هوشمند','boursyar-ai-assistant.html']]},
 {n:'معماری و داده',h:master+'#architecture',c:[['معماری کلان',master+'#architecture'],['نظام داده',master+'#data'],['مدل کسب‌وکار',master+'#business']]},
 {n:'راهبری و دسترسی',h:access,c:[['نقشه منوی یکپارچه',access+'#menu'],['ماتریس حوزه و محصول',matrix],['مالکیت حوزه‌ها',access+'#ownership'],['نقش‌های پایه',access+'#roles'],['ماتریس دسترسی',access+'#permissions'],['قواعد امنیتی',access+'#rules'],['گردش‌کار تصویب',access+'#workflow']]},
 {n:'اسناد مرجع',h:'stock-market-tarh.html',c:[['مطالعه مرجع پیشین','stock-market-tarh.html'],['فهرست همه اسناد',base+'index.html']]}
];
var aside=document.createElement('aside');aside.className='sp-sidebar menu-expanded';aside.setAttribute('aria-label','منوی یکپارچه طرح جامع بورسی');
var brand='<div class="sp-brand"><span class="sp-mark">ب</span><div class="sp-brand-text"><strong>طرح جامع بورسی</strong><small>ناوبری یکپارچه اکوسیستم</small></div></div>';
var groups=nav.map(function(g,i){var children=g.c.map(function(x){return '<a class="sp-subitem" href="'+x[1]+'"><span class="sp-label">'+x[0]+'</span></a>'}).join('');return '<div class="sp-group"><div class="sp-item-wrap"><a class="sp-item" href="'+g.h+'"><span class="sp-icon">'+String(i+1).padStart(2,'0')+'</span><span class="sp-label">'+g.n+'</span></a><button class="sp-expand" type="button" aria-label="باز کردن زیرمنو" aria-expanded="false">⌄</button></div><div class="sp-sub">'+children+'</div></div>'}).join('');
aside.innerHTML='<button class="sp-toggle" type="button" aria-label="جمع و باز کردن منو" aria-expanded="true"><span></span><span></span><span></span></button>'+brand+'<nav class="sp-nav" aria-label="ناوبری اکوسیستم">'+groups+'</nav>';
body.prepend(aside);
aside.querySelectorAll('.sp-group').forEach(function(group){var btn=group.querySelector('.sp-expand'),sub=group.querySelector('.sp-sub');btn.addEventListener('click',function(){var open=sub.classList.toggle('is-open');btn.setAttribute('aria-expanded',String(open));});});
var toggle=aside.querySelector('.sp-toggle');toggle.addEventListener('click',function(){var open=aside.classList.toggle('menu-expanded');aside.classList.toggle('menu-collapsed',!open);toggle.setAttribute('aria-expanded',String(open));body.classList.toggle('menu-body-expanded',open);});
var path=location.pathname.split('/').pop()||'index.html';var hash=location.hash;
aside.querySelectorAll('a').forEach(function(a){var u=new URL(a.href,location.href);if(u.pathname.endsWith(path)&&(!u.hash||u.hash===hash)){a.classList.add('active');var g=a.closest('.sp-group');if(g){g.classList.add('has-active');g.querySelector('.sp-sub').classList.add('is-open');}}});
var overlay=document.createElement('button');overlay.type='button';overlay.className='sp-overlay';overlay.setAttribute('aria-label','بستن منو');overlay.addEventListener('click',closeMobile);body.appendChild(overlay);
var mobileBtn=document.createElement('button');mobileBtn.type='button';mobileBtn.className='sp-mobile-btn';mobileBtn.textContent='فهرست';mobileBtn.setAttribute('aria-expanded','false');mobileBtn.addEventListener('click',function(){var open=aside.classList.toggle('is-open');overlay.classList.toggle('is-visible',open);mobileBtn.setAttribute('aria-expanded',String(open));});body.appendChild(mobileBtn);
function closeMobile(){aside.classList.remove('is-open');overlay.classList.remove('is-visible');mobileBtn.setAttribute('aria-expanded','false');}
var back=document.createElement('button');back.type='button';back.className='sp-back-top';back.setAttribute('aria-label','بازگشت به بالای صفحه');back.textContent='↑';body.appendChild(back);function update(){back.classList.toggle('is-visible',window.scrollY>240)}back.addEventListener('click',function(){window.scrollTo({top:0,behavior:'smooth'})});window.addEventListener('scroll',update,{passive:true});update();
if(innerWidth<=850){aside.classList.remove('menu-expanded');aside.classList.add('menu-collapsed');body.classList.remove('menu-body-expanded');}
})();