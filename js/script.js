
/* ===== Shared theme bootstrap ===== */
(function(){
  var t=localStorage.getItem('rdi-theme');
  if(t){document.documentElement.setAttribute('data-theme',t);}
  else if(window.matchMedia&&window.matchMedia('(prefers-color-scheme: light)').matches){document.documentElement.setAttribute('data-theme','light');}
})();

function rdiCanonicalRole(role){var r=String(role||'').trim().toLowerCase().replace(/[\s-]+/g,'_').replace(/_+/g,'_');if(['superadmin','super_admin','super_administrator','superadministrator'].indexOf(r)!==-1)return 'super_admin';if(['administrator','admin'].indexOf(r)!==-1)return 'admin';if(['user','member','researcher'].indexOf(r)!==-1)return 'researcher';return r;}

async function rdiApiJson(response){
  var text=await response.text();
  var data=null;
  try{data=text?JSON.parse(text):{};}catch(e){
    var plain=String(text||'').replace(/<[^>]*>/g,' ').replace(/\s+/g,' ').trim();
    throw new Error(plain ? ('Server returned non-JSON response: '+plain.slice(0,220)) : 'Server returned an empty response.');
  }
  if(data&&data.csrfToken){window.RDI_CSRF_TOKEN=data.csrfToken;}
  if(!response.ok){var err=new Error((data&&data.error)||('Request failed (HTTP '+response.status+')'));err.status=response.status;err.data=data||{};err.code=data&&data.code?data.code:'';throw err;}
  return data||{};
}
function rdiCsrfToken(){return window.RDI_CSRF_TOKEN||'';}
function rdiHeaders(extra){var h=Object.assign({},extra||{});h['X-CSRF-Token']=rdiCsrfToken();return h;}

(function (w) {
  'use strict';

  var KEY = 'rdi-cms-v1';
  var defaults = {
    users: [],
    gallery: [
      {id:'g1', title:'AI Research Workspace', category:'Research', image:'assets/DarkDesk.png', description:'RDI collaborative research and prototyping workspace.', date:'2026-09-20'},
      {id:'g2', title:'RDI Innovation Identity', category:'Update', image:'assets/LightLogo.png', description:'Brand and innovation update from RDI Innovators.', date:'2026-09-18'},
      {id:'g3', title:'Research & Development', category:'Project', image:'assets/DarkLogo.png', description:'From ideas to experiments, prototypes and publications.', date:'2026-09-15'}
    ],
    blogs: [
      {id:'b1', title:'How RDI Turns Research Ideas into Real-World Prototypes', slug:'rdi-research-to-prototype', excerpt:'A practical look at our research-to-prototype workflow and interdisciplinary collaboration.', body:'RDI combines structured research, iterative prototyping, testing and documentation to turn promising ideas into useful outcomes. Teams work across AI, cloud, IoT and engineering disciplines while keeping the research problem and measurable impact at the center.', image:'assets/LightDesk.png', status:'published', publishAt:'2026-09-24T09:00', createdAt:'2026-09-20T12:00'},
      {id:'b2', title:'Building Stronger Research Teams Remotely', slug:'stronger-remote-research-teams', excerpt:'Processes that help distributed research teams stay aligned, accountable and productive.', body:'Clear ownership, visible milestones, concise documentation and regular research reviews make remote collaboration more effective. RDI uses task-based coordination so contributors can see what matters next.', image:'assets/DarkDesk.png', status:'published', publishAt:'2026-09-22T10:00', createdAt:'2026-09-19T10:00'}
    ],
    news: [
      {id:'n1', title:'AI-assisted research workflows continue to expand across engineering teams', source:'RDI Research Monitor', url:'#', summary:'Research teams are increasingly combining domain expertise with AI-assisted literature analysis, coding and experiment planning.', category:'Artificial Intelligence', approved:true, generated:true, publishedAt:'2026-09-26T09:00'},
      {id:'n2', title:'Interdisciplinary prototyping remains central to applied R&D', source:'RDI Research Monitor', url:'#', summary:'Applied research groups are emphasizing rapid prototypes, validation and transparent reporting across engineering domains.', category:'Engineering', approved:true, generated:true, publishedAt:'2026-09-25T12:30'}
    ],
    homeSections: [
      {id:'s1', type:'banner', title:'Research. Build. Publish. Impact.', description:'Collaborate with RDI on ambitious research and engineering projects.', media:'assets/LightDesk.png', buttonText:'Start a Project', buttonLink:'#signup', enabled:true},
      {id:'s2', type:'carousel', title:'Featured RDI Work', description:'Selected projects, updates and research initiatives.', media:'assets/DarkLogo.png,assets/LightLogo.png,assets/DarkDesk.png', buttonText:'Explore Gallery', buttonLink:'#gallery', enabled:true}
    ],
    messages: [],
    applications: [],
    memberInvites: [],
    roles: [],
    permissions: [],
    rolePermissions: {},
    hrRequests: [],
    auditLogs: [],
    projects: [],
    currentUser: null,
    tasks: [
      {id:'t1', title:'Review AI literature shortlist', project:'Research Intelligence', assignee:'RDI Researcher', due:'2026-10-02', priority:'High', completionPercentage:45, status:'In Progress'},
      {id:'t2', title:'Prepare portfolio project update', project:'RDI Website', assignee:'RDI Administrator', due:'2026-09-30', priority:'Medium', completionPercentage:0, status:'Backlog'},
      {id:'t3', title:'Validate prototype test notes', project:'Engineering Prototype', assignee:'RDI Researcher', due:'2026-10-05', priority:'Medium', completionPercentage:80, status:'Review'}
    ],
    settings: {
      contactEmail:'info.rd.innovators@gmail.com',
      contactEndpoint:'',
      researchApiEndpoint:'',
      autoApproveNews:false,
      demoAutomation:false,
      newsAutomationIntervalHours:'6',
      newsMaxItems:'5',
      newsCategories:'cs.AI,cs.LG,cs.CV,cs.CL,cs.RO',
      newsSources:'arxiv,crossref',
      newsTopics:'Artificial Intelligence,Machine Learning,Computer Vision,Natural Language Processing,Robotics,Cybersecurity',
      newsTitleSimilarityThreshold:'88',
      newsMinimumRelevanceScore:'25',
      newsDefaultPublishDelayMinutes:'0',
      lastNewsAutomationAt:'',
      lastNewsAutomationStatus:'never',
      lastNewsAutomationCount:'0',
      lastNewsAutomationMessage:'Not run yet.',
      lastNewsAutomationSource:'arXiv',
      siteName:'RDI Innovators',
      rdiEmailFormat:'username.rdi@gmail.com',
      rdiEmailDomain:'gmail.com',
      passwordResetMinutes:'30'
    }
  };
  function clone(o){ return JSON.parse(JSON.stringify(o)); }
  var state = Object.assign(clone(defaults), w.RDI_INITIAL_STATE || {}, {settings:Object.assign({}, defaults.settings, (w.RDI_INITIAL_STATE||{}).settings||{})});
  function load(){ return state; }
  function save(data){ state=data; fetch('api/state.php',{method:'PUT',headers:rdiHeaders({'Content-Type':'application/json'}),body:JSON.stringify(data),credentials:'same-origin'}).catch(function(e){console.error('Database sync failed',e)}); return data; }
  function get(){ publishScheduled(state); return state; }
  function update(fn){ fn(state); return save(state); }
  async function reload(){ var r=await fetch('api/state.php',{credentials:'same-origin'}); var fresh=await rdiApiJson(r);state=Object.assign(clone(defaults),fresh,{settings:Object.assign({},defaults.settings,fresh.settings||{})}); return state; }
  function id(prefix){ return prefix + Date.now().toString(36) + Math.random().toString(36).slice(2,6); }
  function publishScheduled(data){
    var changed=false, now=Date.now();
    (data.blogs||[]).forEach(function(p){ if(p.status==='scheduled' && p.publishAt && new Date(p.publishAt).getTime()<=now){p.status='published'; changed=true;} });
    if(changed) save(data);
  }
  function session(){
    if(w.RDI_AUTH_BOOTSTRAPPED){
      if(w.RDI_CURRENT_USER && w.RDI_CURRENT_USER.id){
        return {id:w.RDI_CURRENT_USER.id,rdiMemberId:w.RDI_CURRENT_USER.rdi_member_id||w.RDI_CURRENT_USER.rdiMemberId||'',name:w.RDI_CURRENT_USER.name,email:w.RDI_CURRENT_USER.email,role:w.RDI_CURRENT_USER.role,status:w.RDI_CURRENT_USER.status||'Active',department:w.RDI_CURRENT_USER.department||'',team:w.RDI_CURRENT_USER.team||'',profileImage:w.RDI_CURRENT_USER.profile_image||w.RDI_CURRENT_USER.profileImage||'',permissions:w.RDI_CURRENT_USER.permissions||[],loginAt:new Date().toISOString()};
      }
      sessionStorage.removeItem('rdi-session');return null;
    }
    try{return JSON.parse(sessionStorage.getItem('rdi-session')||'null');}catch(e){return null;}
  }
  function setSession(user){
    w.RDI_CURRENT_USER=user;
    sessionStorage.setItem('rdi-session', JSON.stringify({id:user.id,rdiMemberId:user.rdi_member_id||user.rdiMemberId||'',name:user.name,email:user.email,role:user.role,status:user.status||'Active',department:user.department||'',team:user.team||'',profileImage:user.profile_image||user.profileImage||'',permissions:user.permissions||[],loginAt:new Date().toISOString()}));
  }
  function logout(){ sessionStorage.removeItem('rdi-session');w.RDI_CURRENT_USER=null;return fetch('api/auth.php',{method:'DELETE',headers:rdiHeaders(),credentials:'same-origin',cache:'no-store'}).then(function(r){return rdiApiJson(r)}).catch(function(){}); }
  function requireAuth(){ var s=session(); if(!s){ location.hash='login'; return null;} return s; }
  w.RDIStore={get:get,save:save,update:update,reload:reload,id:id,session:session,setSession:setSession,logout:logout,requireAuth:requireAuth,defaults:clone(defaults)};
}(window));


(function(){'use strict';
function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]})}
function fmt(d){try{return new Date(d).toLocaleDateString()}catch(e){return d||''}}
function renderGallery(){var el=document.getElementById('galleryGrid');if(!el)return;var d=RDIStore.get();el.innerHTML=d.gallery.length?d.gallery.map(function(x){return'<article class="public-card"><img src="'+esc(x.image)+'" alt="'+esc(x.title)+'"><div class="public-card__body"><div class="public-card__meta">'+esc(x.category)+' · '+esc(x.date)+'</div><h3>'+esc(x.title)+'</h3><p>'+esc(x.description)+'</p></div></article>'}).join(''):'<div class="empty-state">No gallery items yet.</div>'}
function renderBlogs(){var el=document.getElementById('blogList');if(!el)return;var d=RDIStore.get(),posts=d.blogs.filter(function(x){return x.status==='published'}).sort(function(a,b){return new Date(b.publishAt)-new Date(a.publishAt)});el.innerHTML=posts.length?posts.map(function(x){return'<article class="public-card"><img src="'+esc(x.image)+'" alt="'+esc(x.title)+'"><div class="public-card__body"><div class="public-card__meta">'+fmt(x.publishAt)+'</div><h2>'+esc(x.title)+'</h2><p>'+esc(x.excerpt||x.body.slice(0,180))+'</p><details><summary class="btn btn--outline" style="cursor:pointer">Read article</summary><p>'+esc(x.body)+'</p></details></div></article>'}).join(''):'<div class="empty-state">No published blogs yet.</div>'}
function renderNews(){var el=document.getElementById('newsList');if(!el)return;var d=RDIStore.get(),topic=document.getElementById('publicNewsTopicFilter'),source=document.getElementById('publicNewsSourceFilter'),items=d.news.filter(function(x){return x.approved&&(!x.reviewStatus||x.reviewStatus==='published')});if(topic){var cur=topic.value||'all',topics=[];items.forEach(function(x){if(x.category&&topics.indexOf(x.category)<0)topics.push(x.category)});topic.innerHTML='<option value="all">All topics</option>'+topics.sort().map(function(t){return'<option value="'+esc(t)+'">'+esc(t)+'</option>'}).join('');topic.value=Array.from(topic.options).some(function(o){return o.value===cur})?cur:'all';items=items.filter(function(x){return topic.value==='all'||x.category===topic.value})}if(source)items=items.filter(function(x){return source.value==='all'||String(x.sourceType||'manual').toLowerCase()===source.value});items.sort(function(a,b){return new Date(b.publishedAt)-new Date(a.publishedAt)});el.innerHTML=items.length?items.map(function(x){var link=x.url&&x.url!=='#'?'<a class="btn btn--outline" target="_blank" rel="noopener" href="'+esc(x.url)+'">Source</a>':'';return'<article class="news-item"><div class="news-item__meta-row"><span class="public-card__meta">'+esc(x.category)+' · '+fmt(x.publishedAt)+'</span><span class="badge">'+esc(String(x.sourceType||'RDI').toUpperCase())+'</span></div><h3>'+esc(x.title)+'</h3><p>'+esc(x.summary)+'</p><small>Source: '+esc(x.source)+'</small><br>'+link+'</article>'}).join(''):'<div class="empty-state">No published research news matches these filters.</div>'}
function renderHome(){var mount=document.getElementById('rdiCustomSections');if(!mount)return;var d=RDIStore.get(),secs=d.homeSections.filter(function(x){return x.enabled});mount.innerHTML=secs.map(function(s){var media='';if(s.type==='carousel'){var arr=(s.media||'').split(',').map(function(x){return x.trim()}).filter(Boolean);media='<div class="mini-carousel">'+arr.map(function(src,i){return'<img class="'+(i===0?'active':'')+'" src="'+esc(src)+'" alt="">'}).join('')+'</div>'}else if(s.type==='video'){media='<video controls muted loop playsinline src="'+esc(s.media)+'"></video>'}else if(s.media){media='<img src="'+esc(s.media)+'" alt="'+esc(s.title)+'">'}var btn=s.buttonText?'<a class="btn btn--primary" href="'+esc(s.buttonLink||'#')+'">'+esc(s.buttonText)+'</a>':'';return'<section class="rdi-custom-section"><div class="container"><div class="rdi-custom-card">'+media+'<div class="rdi-custom-copy"><span class="eyebrow">RDI UPDATE</span><h2>'+esc(s.title)+'</h2><p>'+esc(s.description)+'</p>'+btn+'</div></div></div></section>'}).join('');Array.from(mount.querySelectorAll('.mini-carousel')).forEach(function(c){var imgs=Array.from(c.querySelectorAll('img')),i=0;if(imgs.length>1)setInterval(function(){imgs[i].classList.remove('active');i=(i+1)%imgs.length;imgs[i].classList.add('active')},3500)})}
function bindContact(){var f=document.getElementById('rdiContactForm');if(!f)return;f.addEventListener('submit',async function(e){e.preventDefault();var fd=new FormData(f),payload={id:RDIStore.id('m'),name:fd.get('name'),email:fd.get('email'),subject:fd.get('subject'),message:fd.get('message')},msg=document.getElementById('contactFormStatus');try{var r=await fetch('api/contact.php',{method:'POST',headers:rdiHeaders({'Content-Type':'application/json'}),credentials:'same-origin',body:JSON.stringify(payload)});var j=await rdiApiJson(r);msg.textContent='Message submitted successfully.';msg.className='form-status success';f.reset()}catch(err){msg.textContent=err.message;msg.className='form-status error'}})}
window.RDI_RENDER_PUBLIC_NEWS=renderNews;var pnt=document.getElementById('publicNewsTopicFilter'),pns=document.getElementById('publicNewsSourceFilter');if(pnt)pnt.onchange=renderNews;if(pns)pns.onchange=renderNews;renderGallery();renderBlogs();renderNews();renderHome();bindContact();
})();


/* ============================================================
   RDI Innovators — main.js
   Vanilla JS only. No dependencies.
   ============================================================ */

(function () {
  'use strict';

  function $(selector, context) {
    return (context || document).querySelector(selector);
  }
  function $$(selector, context) {
    return Array.from((context || document).querySelectorAll(selector));
  }

  /* ── Theme ────────────────────────────────────────────── */
  var htmlEl = document.documentElement;
  function syncThemeToggles() {
    var current = htmlEl.getAttribute('data-theme') || 'dark';
    $$('[data-theme-toggle]').forEach(function (btn) {
      btn.setAttribute('aria-label', current === 'light' ? 'Switch to dark mode' : 'Switch to light mode');
      btn.setAttribute('title', current === 'light' ? 'Switch to dark mode' : 'Switch to light mode');
      btn.setAttribute('aria-pressed', current === 'light' ? 'true' : 'false');
    });
  }
  $$('[data-theme-toggle]').forEach(function (themeToggle) {
    themeToggle.addEventListener('click', function () {
      var current = htmlEl.getAttribute('data-theme') || 'dark';
      var next = current === 'light' ? 'dark' : 'light';
      htmlEl.setAttribute('data-theme', next);
      htmlEl.style.colorScheme=next;
      localStorage.setItem('rdi-theme', next);
      document.cookie='rdi-theme='+next+'; path=/; max-age=31536000; SameSite=Lax';
      syncThemeToggles();
    });
  });
  syncThemeToggles();

  if (window.matchMedia) {
    window.matchMedia('(prefers-color-scheme: light)').addEventListener('change', function (e) {
      if (!localStorage.getItem('rdi-theme')) {
        var systemTheme=e.matches ? 'light' : 'dark';
        htmlEl.setAttribute('data-theme', systemTheme);
        htmlEl.style.colorScheme=systemTheme;
        document.cookie='rdi-theme='+systemTheme+'; path=/; max-age=31536000; SameSite=Lax';
        syncThemeToggles();
      }
    });
  }

  /* ── Footer year ──────────────────────────────────────── */
  var yearEl = document.getElementById('year');
  if (yearEl) yearEl.textContent = new Date().getFullYear();

  /* ── Mobile nav ───────────────────────────────────────── */
  var navToggle = document.getElementById('navToggle');
  var mainNav   = document.getElementById('mainNav');

  function closeNav() {
    if (!mainNav) return;
    mainNav.classList.remove('is-open');
    if (navToggle) {
      navToggle.classList.remove('is-active');
      navToggle.setAttribute('aria-expanded', 'false');
    }
  }

  if (navToggle && mainNav) {
    navToggle.addEventListener('click', function () {
      var isOpen = mainNav.classList.toggle('is-open');
      navToggle.classList.toggle('is-active', isOpen);
      navToggle.setAttribute('aria-expanded', String(isOpen));
    });
    $$('a', mainNav).forEach(function (link) {
      link.addEventListener('click', closeNav);
    });
  }

  /* Standalone Gallery / Blog / Research News mobile menus */
  $$('.public-static-toggle').forEach(function (toggle) {
    var nav = toggle.parentElement ? toggle.parentElement.querySelector('.public-nav-static') : null;
    if (!nav) return;
    toggle.addEventListener('click', function () {
      var open = nav.classList.toggle('is-open');
      toggle.classList.toggle('is-active', open);
      toggle.setAttribute('aria-expanded', String(open));
    });
    $$('a', nav).forEach(function (link) {
      link.addEventListener('click', function () {
        nav.classList.remove('is-open');
        toggle.classList.remove('is-active');
        toggle.setAttribute('aria-expanded', 'false');
      });
    });
  });

  /* ── Header shadow on scroll ──────────────────────────── */
  var header = document.getElementById('header');
  if (header) {
    window.addEventListener('scroll', function () {
      header.classList.toggle('is-scrolled', window.scrollY > 10);
    }, { passive: true });
  }

  /* ── Active nav link on scroll ────────────────────────── */
  var sections = $$('.app-view[data-view="home"] section[id]');
  var navLinks = $$('.nav__link[href^="#"]');
  var navAlias = { join: 'contact', 'contact-form': 'contact' };

  function updateActiveLink() {
    var homeView = document.querySelector('.app-view[data-view="home"]');
    if (!homeView || homeView.hidden) return;
    var line = window.innerHeight * 0.35;
    var current = 'home';
    sections.forEach(function (s) {
      if (s.getBoundingClientRect().top <= line) current = navAlias[s.id] || s.id;
    });
    navLinks.forEach(function (link) {
      link.classList.toggle('is-active', link.getAttribute('href') === '#' + current);
    });
  }

  if (sections.length && navLinks.length) {
    window.addEventListener('scroll', updateActiveLink, { passive: true });
    window.addEventListener('resize', updateActiveLink);
    updateActiveLink();
  }

  /* ── Scroll-reveal animation ──────────────────────────── */
  var revealTargets = $$(
    '.about__copy, .domain-card, .service-card, .opp-card, ' +
    '.workflow__step, .stat, .experts__copy, .experts__visual, ' +
    '.join-card, .join__copy'
  );
  revealTargets.forEach(function (el) { el.classList.add('reveal'); });

  if ('IntersectionObserver' in window) {
    var revealObserver = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('is-visible');
          revealObserver.unobserve(entry.target);
        }
      });
    }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });
    $$('.reveal').forEach(function (el) { revealObserver.observe(el); });
  } else {
    $$('.reveal').forEach(function (el) { el.classList.add('is-visible'); });
  }

  /* ── Copy email on click ──────────────────────────────── */
  var copyBtn = document.getElementById('copyEmailBtn');
  if (copyBtn) {
    copyBtn.addEventListener('click', function () {
      var email = 'info.rd.innovators@gmail.com';
      var textEl = copyBtn.querySelector('.join__email-text');
      var original = textEl ? textEl.innerHTML : '';

      function flash(msg) {
        if (!textEl) return;
        textEl.textContent = msg;
        setTimeout(function () { textEl.innerHTML = original; }, 1800);
      }

      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(email).then(
          function () { flash('Email copied to clipboard!'); },
          function () { flash(email); }
        );
      } else {
        flash(email);
      }
    });
  }

}());



/* ===== Shared UI helpers: password visibility + portal iconography ===== */
var RDI_UI_ICONS={
  dashboard:'<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>',
  bell:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 8a6 6 0 10-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>',
  folder:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6.5h6l2 2h10v9.5a2 2 0 01-2 2H5a2 2 0 01-2-2z"/><path d="M3 9h18"/></svg>',
  tasks:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6h12M9 12h12M9 18h12"/><path d="M3.5 6l1.2 1.2L7 4.8M3.5 12l1.2 1.2L7 10.8M3.5 18l1.2 1.2L7 16.8"/></svg>',
  user:'<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0116 0"/></svg>',
  heart:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20.8 4.6a5.5 5.5 0 00-7.8 0L12 5.6l-1-1a5.5 5.5 0 00-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 000-7.8z"/></svg>',
  users:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg>',
  id:'<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="8" cy="11" r="2"/><path d="M6 16c.7-1.6 3.3-1.6 4 0M13 10h5M13 14h5"/></svg>',
  shield:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3l8 4v5c0 5-3.4 8-8 9-4.6-1-8-4-8-9V7z"/><path d="M9 12l2 2 4-4"/></svg>',
  history:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 109-9 9.2 9.2 0 00-6.4 2.6L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/></svg>',
  filecheck:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 2h8l4 4v16H6z"/><path d="M14 2v5h5M9 15l2 2 4-4"/></svg>',
  image:'<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9" r="1.5"/><path d="M21 15l-5-5L5 20"/></svg>',
  blog:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 2h8l4 4v16H6z"/><path d="M14 2v5h5M9 11h6M9 15h6M9 19h4"/></svg>',
  news:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h14v15H5a2 2 0 01-2-2V6a1 1 0 011-1z"/><path d="M18 8h3v10a2 2 0 01-2 2h-1M7 9h7M7 13h7M7 17h4"/></svg>',
  layout:'<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 9v12"/></svg>',
  mail:'<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>',
  settings:'<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 00.34 1.88l.06.06-2.83 2.83-.06-.06A1.7 1.7 0 0015 19.4a1.7 1.7 0 00-1 .6 1.7 1.7 0 00-.4 1V21h-4v-.1A1.7 1.7 0 008 19.4a1.7 1.7 0 00-1.88.34l-.06.06-2.83-2.83.06-.06A1.7 1.7 0 003.6 15a1.7 1.7 0 00-.6-1 1.7 1.7 0 00-1-.4H2v-4h.1A1.7 1.7 0 003.6 8a1.7 1.7 0 00-.34-1.88l-.06-.06 2.83-2.83.06.06A1.7 1.7 0 008 3.6a1.7 1.7 0 001-.6 1.7 1.7 0 00.4-1V2h4v.1A1.7 1.7 0 0015 3.6a1.7 1.7 0 001.88-.34l.06-.06 2.83 2.83-.06.06A1.7 1.7 0 0020.4 8c.13.37.34.7.6 1 .3.27.64.4 1 .4h.1v4H22a1.7 1.7 0 00-1.6 1.6z"/></svg>',
  external:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3h7v7M10 14L21 3M21 14v6a1 1 0 01-1 1H4a1 1 0 01-1-1V4a1 1 0 011-1h6"/></svg>',
  logout:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 17l5-5-5-5M15 12H3M15 3h5a1 1 0 011 1v16a1 1 0 01-1 1h-5"/></svg>',
  plus:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>',
  refresh:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6v5h-5M4 18v-5h5"/><path d="M6.1 9A7 7 0 0118.5 6.5L20 11M4 13l1.5 4.5A7 7 0 0018 15"/></svg>',
  check:'<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M8 12l2.5 2.5L16 9"/></svg>',
  edit:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 013 3L8 18l-4 1 1-4z"/></svg>',
  trash:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3M7 7l1 14h8l1-14M10 11v6M14 11v6"/></svg>',
  upload:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 16V4M7 9l5-5 5 5M5 20h14"/></svg>',
  save:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 3h12l2 2v16H5z"/><path d="M8 3v6h8V3M8 21v-7h8v7"/></svg>',
  send:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4z"/></svg>',
  activity:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12h4l2-6 4 12 2-6h6"/></svg>',
  zap:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13 2L3 14h9l-1 8 10-12h-9z"/></svg>',
  key:'<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M16 4l4 4M14 6l4 4"/></svg>',
  eye:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12z"/><circle cx="12" cy="12" r="2.5"/></svg>',
  eyeoff:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 6.1A10.5 10.5 0 0112 6c6.5 0 10 6 10 6a16 16 0 01-3 3.8M6.3 6.3C3.5 8.1 2 12 2 12s3.5 6 10 6c1.2 0 2.3-.2 3.3-.5"/><path d="M9.9 9.9a3 3 0 004.2 4.2"/></svg>',
  search:'<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>',
  lock:'<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 018 0v3"/></svg>'
};
function rdiUiIcon(name){return '<span class="rdi-ui-icon" aria-hidden="true">'+(RDI_UI_ICONS[name]||RDI_UI_ICONS.activity)+'</span>'}
function rdiSetPasswordToggleVisual(btn,show){if(!btn)return;btn.innerHTML=rdiUiIcon(show?'eyeoff':'eye')+'<span>'+(show?'Hide':'Show')+'</span>';btn.setAttribute('aria-pressed',show?'true':'false');btn.setAttribute('aria-label',(show?'Hide':'Show')+' password')}
function rdiInstallPasswordToggles(root){
  (root||document).querySelectorAll('input[type="password"]').forEach(function(input){
    var wrap=input.closest('.password-input-wrap');
    if(!wrap){wrap=document.createElement('div');wrap.className='password-input-wrap';input.parentNode.insertBefore(wrap,input);wrap.appendChild(input)}
    var btn=wrap.querySelector('.password-toggle');
    if(!btn){btn=document.createElement('button');btn.type='button';btn.className='password-toggle';btn.setAttribute('aria-controls',input.id||'');wrap.appendChild(btn)}
    btn.dataset.passwordTarget=input.id||'';rdiSetPasswordToggleVisual(btn,input.type==='text');
  });
}
(function(){
  rdiInstallPasswordToggles(document);
  document.addEventListener('click',function(e){var btn=e.target.closest&&e.target.closest('.password-toggle');if(!btn)return;var id=btn.dataset.passwordTarget||btn.getAttribute('aria-controls')||'',input=id?document.getElementById(id):btn.closest('.password-input-wrap').querySelector('input');if(!input)return;var show=input.type==='password';input.type=show?'text':'password';rdiSetPasswordToggleVisual(btn,show);input.focus();});
})();

function rdiDecoratePortalIcons(root){
  root=root||document;
  root.querySelectorAll('input[type="search"],input[id*="Search"],input[id*="search"],input[placeholder^="Search"],input[placeholder^="search"]').forEach(function(el){el.classList.add('rdi-search-input')});
  root.querySelectorAll('.admin-main .btnx').forEach(function(el){if(/\bsearch\b/i.test((el.textContent||'').trim()))el.classList.add('search-btn')});
  var navIcons={dashboard:'dashboard',notifications:'bell',projects:'folder',tasks:'tasks',profile:'user','hr-help':'heart',users:'users','member-ids':'id',rbac:'shield',audit:'history','hr-admin':'filecheck',gallery:'image',blogs:'blog',news:'news',homepage:'layout',messages:'mail',settings:'settings'};
  root.querySelectorAll('#adminNav [data-tab]').forEach(function(el){if(el.querySelector(':scope > .rdi-ui-icon'))return;var key=navIcons[el.dataset.tab]||'activity';el.insertAdjacentHTML('afterbegin',rdiUiIcon(key));});
  var website=root.querySelector('#adminNav a[href="#home"]');if(website&&!website.querySelector('.rdi-ui-icon'))website.insertAdjacentHTML('afterbegin',rdiUiIcon('external'));
  var staticMap={logoutBtn:'logout',notificationRefreshBtn:'refresh',notificationMarkAllBtn:'check',notificationMarkAllTop:'check',notificationViewAll:'bell',addProjectBtn:'plus',addTaskBtn:'plus',addGalleryBtn:'plus',addBlogBtn:'plus',diagnoseNewsBtn:'activity',generateNewsBtn:'zap',addSectionBtn:'plus',twoFactorStartBtn:'shield',twoFactorConfirmBtn:'check',twoFactorDisableBtn:'shield',globalSearchBtn:'search'};
  Object.keys(staticMap).forEach(function(id){var el=root.getElementById?root.getElementById(id):document.getElementById(id);if(el&&!el.querySelector('.rdi-ui-icon, :scope > svg'))el.insertAdjacentHTML('afterbegin',rdiUiIcon(staticMap[id]));});
  var panelIcons={notifications:'bell',projects:'folder',tasks:'tasks',profile:'user','hr-help':'heart',users:'users','member-ids':'id',rbac:'shield',audit:'history','hr-admin':'filecheck',gallery:'image',blogs:'blog',news:'news',homepage:'layout',messages:'mail',settings:'settings'};
  Object.keys(panelIcons).forEach(function(id){var panel=document.getElementById(id);if(!panel)return;var h=panel.querySelector(':scope > .toolbar h2, :scope > .grid-2 > .cardx:first-child h2, :scope > .cardx > h2');if(h&&!h.querySelector('.rdi-ui-icon'))h.insertAdjacentHTML('afterbegin',rdiUiIcon(panelIcons[id]));});
  root.querySelectorAll('.security-card h2').forEach(function(h){if(!h.querySelector('.rdi-ui-icon'))h.insertAdjacentHTML('afterbegin',rdiUiIcon('shield'));});
  var tabIcons={overview:'layout',tasks:'tasks',files:'folder',papers:'blog',members:'users',discussion:'mail',activity:'history'};
  root.querySelectorAll('[data-project-tab]').forEach(function(el){if(!el.querySelector('.rdi-ui-icon'))el.insertAdjacentHTML('afterbegin',rdiUiIcon(tabIcons[el.dataset.projectTab]||'activity'));});
  root.querySelectorAll('.admin-main .btnx,.notification-dropdown button').forEach(function(el){if(el.querySelector('.rdi-ui-icon, :scope > svg'))return;var t=(el.textContent||'').trim().toLowerCase(),icon='';if(/^\+|\badd\b|\bcreate\b|\bgenerate\b/.test(t))icon='plus';else if(/save/.test(t))icon='save';else if(/upload/.test(t))icon='upload';else if(/refresh/.test(t))icon='refresh';else if(/search/.test(t))icon='search';else if(/mark all/.test(t))icon='check';else if(/diagnostic/.test(t))icon='activity';else if(/automation|run now/.test(t))icon='zap';else if(/edit/.test(t))icon='edit';else if(/delete|remove|revoke/.test(t))icon='trash';else if(/send|post/.test(t))icon='send';else if(/change password/.test(t))icon='key';else if(/logout/.test(t))icon='logout';else if(/open|print|view all/.test(t))icon='eye';if(icon)el.insertAdjacentHTML('afterbegin',rdiUiIcon(icon));});
}
(function(){
  if(!document.querySelector('.admin-shell'))return;rdiDecoratePortalIcons(document);
  var queued=false,obs=new MutationObserver(function(){if(queued)return;queued=true;requestAnimationFrame(function(){queued=false;rdiDecoratePortalIcons(document)});});
  var shell=document.querySelector('.admin-shell');if(shell)obs.observe(shell,{childList:true,subtree:true});
})();

/* ===== Auth helpers / controlled registration ===== */
async function rdiPost(url,payload,retried){
  var r=await fetch(url,{method:'POST',headers:rdiHeaders({'Content-Type':'application/json'}),credentials:'same-origin',cache:'no-store',body:JSON.stringify(payload||{})});
  try{return await rdiApiJson(r);}catch(e){if(!retried&&e.code==='CSRF_FAILED'){var refresh=await fetch('api/v1/security.php',{credentials:'same-origin',cache:'no-store'});await rdiApiJson(refresh);return rdiPost(url,payload,true);}throw e;}
}

async function rdiUpload(file,purpose,relatedType,relatedId){
  if(!file)throw new Error('Please choose a file.');
  var fd=new FormData();fd.append('file',file);fd.append('purpose',purpose);fd.append('relatedType',relatedType);fd.append('relatedId',relatedId);
  var r=await fetch('api/v1/uploads.php',{method:'POST',headers:rdiHeaders(),body:fd,credentials:'same-origin',cache:'no-store'});
  var j=await rdiApiJson(r);if(!j.file||!j.file.id)throw new Error('Upload completed without a file id.');return j.file;
}

(function(){
  var f=document.getElementById('signupForm');if(!f)return;
  f.addEventListener('submit',async function(e){e.preventDefault();var fd=new FormData(f),status=document.getElementById('signupStatus'),p=String(fd.get('password')||''),c=String(fd.get('confirmPassword')||'');
    if(p!==c){status.textContent='Passwords do not match.';return;}
    try{var j=await rdiPost('api/register.php',{memberId:String(fd.get('memberId')||'').trim(),email:String(fd.get('email')||'').trim().toLowerCase(),name:String(fd.get('name')||'').trim(),password:p});status.className='full form-status success';status.textContent=j.message||'Account created.';if(j.devVerifyUrl){var a=document.createElement('a');a.href=j.devVerifyUrl;a.textContent=' Open local verification link';a.style.display='block';status.appendChild(a);}f.reset();}catch(ex){status.textContent=ex.message;status.className='full form-status error';}
  });
})();

(function(){
  var f=document.getElementById('forgotForm');if(!f)return;
  f.addEventListener('submit',async function(e){e.preventDefault();var st=document.getElementById('forgotStatus');try{var j=await rdiPost('api/forgot-password.php',{email:document.getElementById('forgotEmail').value.trim().toLowerCase()});st.className='form-status success';st.textContent=j.message||'Reset request created.';if(j.devResetUrl){var a=document.createElement('a');a.href=j.devResetUrl;a.textContent=' Open local reset link';a.style.display='block';st.appendChild(a);}}catch(ex){st.className='form-status error';st.textContent=ex.message;}});
})();

(function(){
  var f=document.getElementById('resetForm');if(!f)return;
  f.addEventListener('submit',async function(e){e.preventDefault();var st=document.getElementById('resetStatus'),p=document.getElementById('resetPassword').value,c=document.getElementById('resetConfirm').value,token=new URLSearchParams(location.search).get('reset_token')||'';if(p!==c){st.textContent='Passwords do not match.';return;}try{await rdiPost('api/reset-password.php',{token:token,password:p});st.className='form-status success';st.textContent='Password reset successfully. You can now log in.';history.replaceState({},'',location.pathname+'#login');setTimeout(function(){location.hash='login';location.reload()},900);}catch(ex){st.className='form-status error';st.textContent=ex.message;}});
})();

/* ===== Login page ===== */
(function(){
  var f=document.getElementById('loginForm');if(!f)return;var twoFactorStage=false;
  var emailEl=document.getElementById('email'),passEl=document.getElementById('password'),codeEl=document.getElementById('login2faCode'),field=document.getElementById('login2faField'),btn=document.getElementById('loginSubmitBtn'),err=document.getElementById('loginError'),resend=document.getElementById('resendVerificationBtn'),attempts=document.getElementById('loginAttempts'),toggle=document.getElementById('loginPasswordToggle');
  if(toggle&&passEl){toggle.dataset.passwordTarget=passEl.id;rdiSetPasswordToggleVisual(toggle,passEl.type==='text');}
  if(resend)resend.onclick=async function(){try{await rdiPost('api/v1/security.php',{action:'resend_verification',email:emailEl.value.trim().toLowerCase()});err.textContent='If verification is required, a new email has been queued.';}catch(ex){err.textContent=ex.message;}};
  f.addEventListener('submit',async function(e){
    e.preventDefault();var email=emailEl.value.trim().toLowerCase(),pass=passEl.value;
    try{sessionStorage.removeItem('rdi-session');err.textContent='';if(attempts)attempts.classList.remove('danger','warn');
      if(twoFactorStage){var done=await rdiPost('api/v1/security.php',{action:'login_2fa',code:codeEl.value.trim()});if(!done.user)throw new Error('2FA completed without a user session.');RDIStore.setSession(done.user);location.hash='admin?tab=dashboard';location.reload();return;}
      var j=await rdiPost('api/auth.php',{email:email,password:pass});
      if(j.requires2fa){twoFactorStage=true;field.hidden=false;emailEl.disabled=true;passEl.disabled=true;codeEl.required=true;codeEl.focus();btn.textContent='Verify & Log In';err.textContent=j.message||'Enter your authenticator code.';return;}
      if(!j.user||!j.user.id)throw new Error('Login succeeded but no account session was returned.');
      var check=await fetch('api/auth.php',{credentials:'same-origin',cache:'no-store'}),verified=await rdiApiJson(check);if(!verified.user||verified.user.id!==j.user.id)throw new Error('Login session could not be saved. Check PHP session/cookie settings.');RDIStore.setSession(verified.user);location.hash='admin?tab=dashboard';location.reload();
    }catch(ex){err.textContent=ex.message;var d=ex.data||{};if(attempts&&typeof d.attemptsLeft==='number'){var left=Math.max(0,Number(d.attemptsLeft)||0);attempts.hidden=false;attempts.textContent=left===0?'No login attempts left. This account is temporarily locked.':left+' login attempt'+(left===1?'':'s')+' remaining before temporary lockout.';attempts.classList.toggle('danger',left===0);attempts.classList.toggle('warn',left>0&&left<=2);}if(ex.code==='EMAIL_VERIFICATION_REQUIRED'&&resend)resend.hidden=false;}
  });
})();

/* ===== Email verification ===== */
(function(){var box=document.getElementById('verifyStatus');if(!box)return;var token=new URLSearchParams(location.search).get('verify_token')||'';if(!token){box.textContent='Verification token is missing.';box.className='form-status error';return;}rdiPost('api/v1/security.php',{action:'verify_email',token:token}).then(function(j){box.textContent=j.message||'Email verified. You can now log in.';box.className='form-status success';history.replaceState({},'',location.pathname+'#login');setTimeout(function(){location.hash='login';},1000);}).catch(function(e){box.textContent=e.message;box.className='form-status error';});})();

/* ===== Research News transport with Apache fallback ===== */
async function rdiResearchRequest(kind){
  var suffix=kind==='diagnostics'?'?diagnostics=1':kind==='auto'?'?auto=1':'';
  var fallbackSuffix='?rdi_api=research-news'+(kind==='diagnostics'?'&diagnostics=1':kind==='auto'?'&auto=1':'');
  var urls=['api/research.php'+suffix,'index.php'+fallbackSuffix];
  var init=kind==='run'?{method:'POST',headers:rdiHeaders({'Content-Type':'application/json'}),credentials:'same-origin',cache:'no-store',body:'{}'}:{credentials:'same-origin',cache:'no-store'};
  var errors=[];
  for(var i=0;i<urls.length;i++){
    try{var r=await fetch(urls[i],init),ct=(r.headers.get('content-type')||'').toLowerCase();if(ct.indexOf('application/json')===-1&&(r.status===403||r.status===404||r.status===405||r.status>=500)){var html=(await r.text()).replace(/<[^>]*>/g,' ').replace(/\s+/g,' ').trim().slice(0,180);errors.push(urls[i]+' → HTTP '+r.status+(html?' ('+html+')':''));continue;}return await rdiApiJson(r);}catch(e){errors.push(urls[i]+' → '+e.message);}
  }
  throw new Error('Research API could not be reached. '+errors.join(' | '));
}

/* ===== Member/Admin portal ===== */
(function(){'use strict';
  if((location.hash||'').split('?')[0]!=='#admin'||!document.querySelector('.admin-shell'))return;
  var s=RDIStore.requireAuth();if(!s)return;
  function q(x){return document.querySelector(x)} function qa(x){return Array.from(document.querySelectorAll(x))}
  function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]})}
  function clip(v,n){v=String(v==null?'':v);return v.length>n?v.slice(0,Math.max(1,n-1)).replace(/\s+$/,'')+'…':v}
  function fmt(d){if(!d)return'—';try{return new Date(d).toLocaleString()}catch(e){return d}}
  function toast(t){var el=q('#toast');if(!el)return;el.textContent=t;el.classList.add('show');setTimeout(function(){el.classList.remove('show')},2200)}
  function can(p){return rdiCanonicalRole(s.role)==='super_admin'||(s.permissions||[]).indexOf(p)!==-1}
  function api(url,payload){return rdiPost(url,payload)}
  function reload(){return RDIStore.reload().then(function(){dashboardCache=null;dashboardFetchedAt=0;renderAll();if(window.RDI_REFRESH_NOTIFICATIONS)window.RDI_REFRESH_NOTIFICATIONS();return RDIStore.get()})}

  q('#userName').textContent=s.name;q('#userRole').textContent=String(s.role||'member').replace('_',' ').toUpperCase();
  qa('[class*="perm-"]').forEach(function(el){var need=null;el.className.split(/\s+/).forEach(function(c){if(c.indexOf('perm-')===0)need=c.slice(5).replace(/-/g,'_')});if(need&&!can(need))el.style.display='none'});
  q('#logoutBtn').onclick=async function(){await RDIStore.logout();location.hash='login';location.reload()};
  var portalSubtitles={dashboard:'Overview of your RDI workspace.',notifications:'Activity alerts, mentions and deadline updates.',projects:'Projects, members, files and research activity.',tasks:'Plan, assign and track work across the RDI Kanban.',profile:'Account, security and researcher identity.','hr-help':'Employment, attendance, leave and HR services.',users:'Accounts, roles, permissions and project access.','member-ids':'Controlled invitations and member onboarding.',rbac:'Role permissions and access-control policy.',audit:'Platform activity and audit history.','hr-admin':'Employee records, leave, salary and HR documents.',gallery:'Public project visuals and update highlights.',blogs:'Draft, schedule and publish RDI articles.',news:'Research monitoring, approval and publishing workflow.',homepage:'Homepage sections, media and public content.',messages:'Messages submitted through the public contact form.',settings:'System configuration and automation settings.'};
  function portalNavLabel(b){var c=b.cloneNode(true);c.querySelectorAll('.nav-count,.rdi-ui-icon,svg').forEach(function(x){x.remove()});return(c.textContent||'').replace(/\s+/g,' ').trim()}
  function syncPortalHash(tab){
    if(!tab)return;
    var params=new URLSearchParams();
    try{params=new URLSearchParams((location.hash.split('?')[1]||''))}catch(e){}
    params.set('tab',tab);
    if(tab!=='projects')params.delete('project');
    if(tab!=='tasks')params.delete('task');
    var next='#admin?'+params.toString();
    if(location.hash!==next)history.replaceState({},'',location.pathname+location.search+next);
    try{sessionStorage.setItem('rdi-last-admin-tab',tab)}catch(e){}
  }
  qa('#adminNav [data-tab]').forEach(function(b){b.onclick=function(){if(b.style.display==='none')return;qa('#adminNav button').forEach(function(x){x.classList.remove('active')});b.classList.add('active');qa('.admin-panel').forEach(function(x){x.classList.remove('active')});var panel=q('#'+b.dataset.tab);if(panel)panel.classList.add('active');q('#pageTitle').textContent=portalNavLabel(b);var sub=q('#pageSub');if(sub)sub.textContent=portalSubtitles[b.dataset.tab]||'RDI identity, projects, tasks and services workspace.';syncPortalHash(b.dataset.tab);renderAll()}});
  var initialParams;try{initialParams=new URLSearchParams((location.hash.split('?')[1]||''))}catch(e){initialParams=new URLSearchParams()}
  var initialTab=initialParams.get('tab')||'';
  if(!initialTab&&initialParams.get('project'))initialTab='projects';
  if(!initialTab&&initialParams.get('task'))initialTab='tasks';
  if(!initialTab){try{initialTab=sessionStorage.getItem('rdi-last-admin-tab')||''}catch(e){}}
  if(!initialTab)initialTab='dashboard';
  var initialBtn=q('#adminNav [data-tab="'+initialTab.replace(/[^a-z0-9_-]/gi,'')+'"]');
  if(!initialBtn||initialBtn.style.display==='none')initialBtn=q('#adminNav [data-tab="dashboard"]');
  if(initialBtn)setTimeout(function(){initialBtn.click()},0);
  var initialTask='';try{initialTask=new URLSearchParams((location.hash.split('?')[1]||'')).get('task')||''}catch(e){}if(initialTask)setTimeout(function(){openTaskDetail(initialTask)},350);

  function renderAll(){var d=RDIStore.get();renderDashboard(d);renderTasks(d);renderProfile(d);renderMyHr(d);if(can('view_users'))renderUsers(d);if(can('create_member_ids'))renderMemberIds(d);if(can('manage_roles')){renderRbac(d);renderSecurityPolicy(d);}if(can('view_audit_logs'))renderAudit(d);if(can('view_hr_records'))renderHrAdmin(d);if(can('manage_content')){renderGallery(d);renderBlogs(d);renderSections(d);renderMessages(d)}if(can('manage_research_news'))renderNews(d);if(can('manage_system_config'))renderSettings(d)}
  window.RDI_RENDER_ADMIN=renderAll;

  var dashboardCache=null,dashboardFetchedAt=0,dashboardLoading=false;
  function dashboardTab(name){var b=q('#adminNav [data-tab="'+name+'"]');if(b&&b.style.display!=='none')b.click();}
  qa('[data-dashboard-tab]').forEach(function(b){b.onclick=function(){dashboardTab(b.dataset.dashboardTab)}});
  if(q('#dashboardRefreshBtn'))q('#dashboardRefreshBtn').onclick=function(){dashboardCache=null;dashboardFetchedAt=0;renderDashboard(RDIStore.get(),true)};

  function dashboardEmpty(text){return'<div class="dashboard-empty">'+esc(text)+'</div>'}
  function dashboardBadge(status){var c=status==='Completed'||status==='Approved'||status==='Active'?'ok':status==='Rejected'||status==='Cancelled'?'danger':status==='On Hold'||status==='Under Review'||status==='Review'?'warn':'blue';return'<span class="badge '+c+'">'+esc(status||'—')+'</span>'}
  function dashboardDue(date){if(!date)return'No deadline';var now=new Date(),d=new Date(date+'T23:59:59'),days=Math.ceil((d-now)/86400000);if(days<0)return Math.abs(days)+' day'+(Math.abs(days)===1?'':'s')+' overdue';if(days===0)return'Due today';if(days===1)return'Due tomorrow';return'Due in '+days+' days'}
  function dashboardTaskRows(items,completed){if(!items||!items.length)return dashboardEmpty(completed?'No completed tasks yet.':'No active tasks assigned to you.');return items.map(function(t){return'<button class="dashboard-row dashboard-row-button" type="button" data-dashboard-task="'+esc(t.id)+'"><span><b>'+esc(t.title)+'</b><small>'+esc(t.project_name||'No project')+' · '+esc(completed?('Completed '+fmt(t.updated_at)):dashboardDue(t.due_date))+'</small></span>'+dashboardBadge(t.status)+'</button>'}).join('')}
  function dashboardNotificationRows(items){if(!items||!items.length)return dashboardEmpty('No notifications yet.');return items.map(function(n){var link=n.link?'<small>'+fmt(n.created_at)+'</small>':'<small>'+fmt(n.created_at)+'</small>';return'<div class="dashboard-row '+(!Number(n.is_read)?'is-unread':'')+'"><span><b>'+esc(n.title)+'</b><small>'+esc(n.message)+'</small>'+link+'</span></div>'}).join('')}
  function renderMemberDashboard(data){
    q('#userDashboardContent').hidden=false;q('#adminDashboardContent').hidden=true;q('#dashboardHeading').textContent='My Dashboard';
    var m=data.summary||{},cards=[['My Projects',m.project_count||0],['Active Tasks',m.active_tasks||0],['Completed Tasks',m.completed_tasks||0],['Overdue',m.overdue_tasks||0],['Pending HR',m.pending_hr||0],['Unread',m.unread_notifications||0]];
    q('#stats').innerHTML=cards.map(function(x){return'<div class="stat-card"><strong>'+esc(x[1])+'</strong><span>'+esc(x[0])+'</span></div>'}).join('');
    var ps=data.projects||[];q('#dashboardProjects').innerHTML=ps.length?ps.map(function(p){return'<button class="dashboard-row dashboard-row-button" type="button" data-dashboard-project="'+esc(p.id)+'"><span><b>'+esc(p.name)+'</b><small>'+esc(p.membership_role||((p.leader_user_id===s.id)?'Project Lead':'Member'))+' · '+esc(p.status)+'</small><span class="mini-progress"><i style="width:'+Math.max(0,Math.min(100,Number(p.progress)||0))+'%"></i></span></span><em>'+esc(p.progress||0)+'%</em></button>'}).join(''):dashboardEmpty('No projects assigned yet.');
    q('#dashboardActiveTasks').innerHTML=dashboardTaskRows(data.activeTasks,false);q('#dashboardCompletedTasks').innerHTML=dashboardTaskRows(data.completedTasks,true);
    var dl=data.deadlines||[];q('#dashboardDeadlines').innerHTML=dl.length?dl.map(function(t){var cls=Number(t.days_remaining)<0?'danger':Number(t.days_remaining)<=2?'warn':'blue';return'<button class="dashboard-row dashboard-row-button" type="button" data-dashboard-task="'+esc(t.id)+'"><span><b>'+esc(t.title)+'</b><small>'+esc(t.project_name||'No project')+' · '+esc(dashboardDue(t.due_date))+'</small></span><span class="badge '+cls+'">'+esc(t.due_date||'—')+'</span></button>'}).join(''):dashboardEmpty('No upcoming deadlines.');
    var hr=data.hrRequests||[];q('#dashboardHrRequests').innerHTML=hr.length?hr.map(function(h){return'<button class="dashboard-row dashboard-row-button" type="button" data-dashboard-hr><span><b>'+esc(h.document_type)+'</b><small>Requested '+fmt(h.requested_at)+'</small></span>'+dashboardBadge(h.status)+'</button>'}).join(''):dashboardEmpty('No HR requests yet.');
    q('#dashboardNotifications').innerHTML=dashboardNotificationRows(data.notifications||[]);bindDashboardRows();
  }
  function renderTaskCompletionChart(counts){var order=['Backlog','In Progress','On Hold','Review','Completed','Cancelled'],total=order.reduce(function(n,k){return n+(Number(counts[k])||0)},0);if(!total)return dashboardEmpty('No task data yet.');return'<div class="chart-stack" aria-label="Task completion chart">'+order.map(function(k){var n=Number(counts[k])||0,p=total?Math.round(n/total*100):0;return'<div class="chart-bar-row"><span>'+esc(k)+'</span><div class="chart-track"><i class="chart-status-'+k.toLowerCase().replace(/[^a-z]+/g,'-')+'" style="width:'+p+'%"></i></div><b>'+n+'</b></div>'}).join('')+'</div>'}
  function renderProjectProgressChart(items){if(!items||!items.length)return dashboardEmpty('No project data yet.');return'<div class="chart-stack">'+items.map(function(p){var v=Math.max(0,Math.min(100,Number(p.progress)||0));return'<div class="project-progress-row"><div><span>'+esc(p.name)+'</span><small>'+esc(p.status)+' · '+esc(p.task_count)+' tasks</small></div><div class="chart-track"><i style="width:'+v+'%"></i></div><b>'+v+'%</b></div>'}).join('')+'</div>'}
  function renderActivityChart(items){if(!items||!items.length)return dashboardEmpty('No activity data yet.');var vals=items.map(function(x){return Number(x.total)||0}),max=Math.max.apply(null,vals.concat([1])),w=680,h=190,pad=24,pts=vals.map(function(v,i){var x=pad+(items.length===1?0:i*(w-pad*2)/(items.length-1)),y=h-pad-(v/max)*(h-pad*2);return x.toFixed(1)+','+y.toFixed(1)}).join(' ');var labels=items.map(function(x,i){if(i!==0&&i!==items.length-1&&i!==Math.floor(items.length/2))return'';return'<text x="'+(pad+(items.length===1?0:i*(w-pad*2)/(items.length-1))).toFixed(1)+'" y="184" text-anchor="middle">'+esc(String(x.date).slice(5))+'</text>'}).join('');return'<svg class="activity-svg" viewBox="0 0 '+w+' '+h+'" role="img" aria-label="User activity over 14 days"><line x1="'+pad+'" y1="'+(h-pad)+'" x2="'+(w-pad)+'" y2="'+(h-pad)+'"></line><polyline points="'+pts+'"></polyline>'+items.map(function(x,i){var xy=pts.split(' ')[i].split(',');return'<circle cx="'+xy[0]+'" cy="'+xy[1]+'" r="4"><title>'+esc(x.date+': '+x.total+' activities')+'</title></circle>'}).join('')+labels+'</svg>'}
  function readableAction(a){return String(a||'activity').replace(/_/g,' ').replace(/\b\w/g,function(c){return c.toUpperCase()})}
  function renderAdminDashboard(data){
    q('#userDashboardContent').hidden=true;q('#adminDashboardContent').hidden=false;q('#dashboardHeading').textContent='Admin Dashboard';
    var k=data.kpis||{},defs=[['Active Members','activeMembers'],['Active Projects','activeProjects'],['Open Tasks','openTasks'],['Overdue Tasks','overdueTasks'],['Pending HR Requests','pendingHrRequests'],['Pending Members','pendingMembers'],['Research News Today','researchNewsToday']];q('#stats').innerHTML=defs.filter(function(x){return Object.prototype.hasOwnProperty.call(k,x[1])}).map(function(x){return'<div class="stat-card"><strong>'+esc(k[x[1]])+'</strong><span>'+esc(x[0])+'</span></div>'}).join('')||dashboardEmpty('No dashboard metrics are available for your permissions.');
    q('#taskCompletionChart').innerHTML=renderTaskCompletionChart(data.taskCompletion||{});q('#projectProgressChart').innerHTML=renderProjectProgressChart(data.projectProgress||[]);q('#userActivityChart').innerHTML=renderActivityChart(data.userActivity||[]);
    var a=data.recentActivity||[];q('#dashboardRecentActivity').innerHTML=a.length?a.map(function(x){return'<div class="dashboard-row"><span><b>'+esc(x.actor_name)+'</b><small>'+esc(readableAction(x.action))+(x.details?' · '+esc(x.details):'')+'</small></span><em>'+fmt(x.created_at)+'</em></div>'}).join(''):dashboardEmpty('No recent activity.');q('#dashboardAdminNotifications').innerHTML=dashboardNotificationRows(data.notifications||[]);bindDashboardRows();
  }
  function bindDashboardRows(){qa('[data-dashboard-task]').forEach(function(b){b.onclick=function(){dashboardTab('tasks');setTimeout(function(){openTaskDetail(b.dataset.dashboardTask)},60)}});qa('[data-dashboard-project]').forEach(function(b){b.onclick=function(){location.hash='admin?tab=projects&project='+encodeURIComponent(b.dataset.dashboardProject)}});qa('[data-dashboard-hr]').forEach(function(b){b.onclick=function(){dashboardTab('hr-help')}});}
  async function fetchDashboard(force){if(dashboardLoading)return;if(!force&&dashboardCache&&Date.now()-dashboardFetchedAt<15000){if(dashboardCache.mode==='admin')renderAdminDashboard(dashboardCache);else renderMemberDashboard(dashboardCache);return;}dashboardLoading=true;if(q('#dashboardRefreshBtn'))q('#dashboardRefreshBtn').disabled=true;try{var r=await fetch('api/v1/dashboard.php',{credentials:'same-origin',cache:'no-store'}),j=await rdiApiJson(r);dashboardCache=j.dashboard||{};dashboardFetchedAt=Date.now();if(dashboardCache.mode==='admin')renderAdminDashboard(dashboardCache);else renderMemberDashboard(dashboardCache);}catch(ex){q('#stats').innerHTML='<div class="notice danger">'+esc(ex.message)+'</div>';}finally{dashboardLoading=false;if(q('#dashboardRefreshBtn'))q('#dashboardRefreshBtn').disabled=false;}}
  function renderDashboard(d,force){if(!q('#dashboard'))return;fetchDashboard(!!force);}


  var TASK_STATUSES=['Backlog','In Progress','On Hold','Review','Completed','Cancelled'];
  var taskDrag=null,taskDragFrame=0,taskDragListenersBound=false,taskOptionsCache={users:[],projects:[]};
  function taskApiGet(id){var url='api/v1/tasks.php'+(id?'?id='+encodeURIComponent(id):'');return fetch(url,{credentials:'same-origin',cache:'no-store'}).then(rdiApiJson)}
  function taskPost(payload){return rdiPost('api/v1/tasks.php',payload)}
  function taskForm(d,task,options){task=task||{};options=options||{};var users=(options.users&&options.users.length?options.users:(d.users||[])).filter(function(u){return !u.status||u.status==='Active'}),projects=(options.projects&&options.projects.length?options.projects:(d.projects||[]));return'<div class="cardx top-gap task-editor"><h3>'+(task.id?'Edit Task':'Create Task')+'</h3><form id="taskForm" class="form-grid"><div class="field full"><label>Task title</label><input name="title" required maxlength="255" value="'+esc(task.title||'')+'"></div><div class="field full"><label>Description</label><textarea name="description" maxlength="20000" placeholder="Task scope, expected output and notes">'+esc(task.description||'')+'</textarea></div><div class="field"><label>Project</label><select name="projectId"><option value="">No project</option>'+projects.map(function(p){return'<option value="'+esc(p.id)+'" '+(p.id===(task.projectId||'')?'selected':'')+'>'+esc(p.name)+'</option>'}).join('')+'</select></div><div class="field"><label>Assignee</label><select name="assigneeUserId" required><option value="">Choose member</option>'+users.map(function(u){return'<option value="'+esc(u.id)+'" '+(u.id===(task.assigneeUserId||s.id)?'selected':'')+'>'+esc(u.name)+' · '+esc(u.rdi_member_id||'')+'</option>'}).join('')+'</select></div><div class="field"><label>Deadline</label><input name="due" type="date" value="'+esc(task.due||'')+'"></div><div class="field"><label>Priority</label><select name="priority">'+['Low','Medium','High'].map(function(x){return'<option '+((task.priority||'Medium')===x?'selected':'')+'>'+x+'</option>'}).join('')+'</select></div><div class="field"><label>Status</label><select name="status">'+TASK_STATUSES.map(function(x){return'<option '+((task.status||'Backlog')===x?'selected':'')+'>'+x+'</option>'}).join('')+'</select></div><div class="field"><label>Completion %</label><input name="completionPercentage" type="number" min="0" max="100" value="'+esc(task.completionPercentage==null?0:task.completionPercentage)+'"></div><div class="full"><button class="btnx primary">'+(task.id?'Save Task':'Create Task')+'</button> <button class="btnx" type="button" data-task-form-cancel>Cancel</button></div></form></div>'}
  function bindTaskForm(task){var f=q('#taskForm');if(!f)return;f.onsubmit=async function(e){e.preventDefault();var fd=new FormData(f),payload={action:task&&task.id?'update':'create',title:fd.get('title'),description:fd.get('description'),projectId:fd.get('projectId'),assigneeUserId:fd.get('assigneeUserId'),due:fd.get('due'),priority:fd.get('priority'),status:fd.get('status'),completionPercentage:Number(fd.get('completionPercentage')||0)};if(task&&task.id)payload.taskId=task.id;try{var j=await taskPost(payload);q('#taskFormWrap').innerHTML='';await reload();renderTasks(RDIStore.get());if(j.task&&j.task.id)openTaskDetail(j.task.id);toast(task&&task.id?'Task updated':'Task created')}catch(ex){toast(ex.message)}};var c=q('[data-task-form-cancel]');if(c)c.onclick=function(){q('#taskFormWrap').innerHTML=''};}
  if(q('#addTaskBtn'))q('#addTaskBtn').onclick=async function(){if(!can('manage_tasks'))return;try{var j=await taskApiGet();taskOptionsCache=j.options||taskOptionsCache;q('#taskFormWrap').innerHTML=taskForm(RDIStore.get(),null,taskOptionsCache);bindTaskForm(null)}catch(ex){toast(ex.message)}};
  function priorityClass(v){return v==='High'?'danger':v==='Low'?'blue':'warn'}
  function taskCard(t){var movable=!!t.canUpdate;return'<article class="task-card task-card-v3" data-task-id="'+esc(t.id)+'" '+(movable?'draggable="true"':'')+'><div class="task-card-top"><button class="task-drag-handle" type="button" '+(movable?'':'disabled')+' aria-label="Drag task" title="'+(movable?'Drag task':'You cannot move this task')+'">⋮⋮</button><span class="badge '+priorityClass(t.priority)+'">'+esc(t.priority)+'</span></div><button class="task-open" type="button" data-task-open="'+esc(t.id)+'"><b>'+esc(t.title)+'</b><small>'+esc(t.project||'No project')+'<br>'+esc(t.assignee||'Unassigned')+' · Due '+esc(t.due||'—')+'</small><span class="task-progress"><i style="width:'+Math.max(0,Math.min(100,Number(t.completionPercentage)||0))+'%"></i></span><em>'+esc(t.completionPercentage||0)+'% complete</em></button>'+(movable?'<select class="task-status-fallback" data-task-status="'+esc(t.id)+'" aria-label="Move '+esc(t.title)+'">'+TASK_STATUSES.map(function(x){return'<option '+(x===t.status?'selected':'')+'>'+x+'</option>'}).join('')+'</select>':'')+'</article>'}
  function renderTasks(d){var board=q('#taskBoard');if(!board)return;stopTaskDrag();board.innerHTML=TASK_STATUSES.map(function(st){var list=(d.tasks||[]).filter(function(t){return t.status===st});return'<section class="kan-col kan-col-v3" data-kanban-status="'+esc(st)+'"><header><h4>'+esc(st)+'</h4><span>'+list.length+'</span></header><div class="kan-dropzone">'+(list.length?list.map(taskCard).join(''):'<div class="kan-empty">Drop task here</div>')+'</div></section>'}).join('');bindTaskBoard();}
  async function moveTask(id,status){var task=(RDIStore.get().tasks||[]).find(function(t){return t.id===id});if(!task||task.status===status)return;try{await taskPost({action:'move',taskId:id,status:status,completionPercentage:status==='Completed'?100:task.completionPercentage});await reload();renderTasks(RDIStore.get());toast('Task moved to '+status)}catch(ex){renderTasks(RDIStore.get());toast(ex.message)}}
  // Kanban auto-scroll: one drag session for native mouse and touch/pen.
  function taskDragColumn(x,y){
    var el=document.elementFromPoint(x,y),col=el&&el.closest('[data-kanban-status]');
    return col&&taskDrag&&taskDrag.board.contains(col)?col:null;
  }
  function highlightTaskDrop(col){
    if(!taskDrag||taskDrag.target===col)return;
    if(taskDrag.target)taskDrag.target.classList.remove('is-over');
    taskDrag.target=col;
    if(col)col.classList.add('is-over');
  }
  function taskEdgeSpeed(p,min,max,zone,limit){
    if(max<=min||p<min||p>max)return 0;
    zone=Math.min(zone,(max-min)/2);
    if(p<min+zone)return -limit*Math.pow((min+zone-p)/zone,1.35);
    if(p>max-zone)return limit*Math.pow((p-max+zone)/zone,1.35);
    return 0;
  }
  function taskDragTick(now){
    taskDragFrame=0;
    var d=taskDrag;if(!d)return;
    if(!d.board.isConnected||!d.board.getClientRects().length||!d.card.isConnected){stopTaskDrag();return;}
    var dt=d.lastTime?Math.min(32,Math.max(1,now-d.lastTime)):16;d.lastTime=now;
    var r=d.board.getBoundingClientRect(),topbar=q('.admin-topbar'),top=topbar?Math.max(0,topbar.getBoundingClientRect().bottom):0;
    var left=Math.max(0,r.left),right=Math.min(window.innerWidth,r.right);
    var visibleTop=Math.max(top,r.top),visibleBottom=Math.min(window.innerHeight,r.bottom);
    if(d.x>=left&&d.x<=right&&d.y>=visibleTop&&d.y<=visibleBottom){
      var vx=taskEdgeSpeed(d.x,left,right,88,900);
      if(vx)d.board.scrollBy({left:Math.sign(vx)*Math.max(1,Math.abs(vx)*dt/1000),behavior:'instant'});
      // The portal scrolls with the document. Only scroll vertically while the
      // pointer is over the visible board; stop at the board's ends.
      var vy=taskEdgeSpeed(d.y,top,window.innerHeight,72,650);
      if((vy<0&&r.top<top)||(vy>0&&r.bottom>window.innerHeight)){
        var root=document.scrollingElement;
        if(root)root.scrollBy({top:Math.sign(vy)*Math.max(1,Math.abs(vy)*dt/1000),behavior:'instant'});
      }
    }
    // Re-hit-test even when the pointer is stationary and the board moves.
    highlightTaskDrop(taskDragColumn(d.x,d.y));
    if(taskDrag===d)taskDragFrame=requestAnimationFrame(taskDragTick);
  }
  function updateTaskDrag(e){
    if(!taskDrag)return;
    taskDrag.x=e.clientX;taskDrag.y=e.clientY;
    if(taskDrag.ghost){var g=taskDrag.ghost;g.style.left=Math.max(0,Math.min(e.clientX+12,window.innerWidth-g.offsetWidth))+'px';g.style.top=Math.max(0,Math.min(e.clientY+12,window.innerHeight-g.offsetHeight))+'px';}
    highlightTaskDrop(taskDragColumn(e.clientX,e.clientY));
  }
  function startTaskDrag(card,e,handle){
    stopTaskDrag();
    var board=card.closest('#taskBoard');if(!board)return;
    taskDrag={id:card.dataset.taskId,card:card,board:board,handle:handle||null,pointerId:e.pointerId,x:e.clientX,y:e.clientY,target:null,lastTime:0,ghost:null};
    if(handle){
      var ghost=card.cloneNode(true);ghost.classList.add('task-touch-ghost');ghost.removeAttribute('draggable');ghost.removeAttribute('data-task-id');ghost.setAttribute('aria-hidden','true');ghost.inert=true;
      ghost.querySelectorAll('select, .rdi-select, [id]').forEach(function(el){if(el.matches('select, .rdi-select'))el.remove();else el.removeAttribute('id');});
      ghost.style.width=card.getBoundingClientRect().width+'px';document.body.appendChild(ghost);taskDrag.ghost=ghost;
    }
    card.classList.add('is-dragging');board.classList.add('is-task-dragging');
    updateTaskDrag(e);taskDragFrame=requestAnimationFrame(taskDragTick);
  }
  function stopTaskDrag(){
    if(taskDragFrame)cancelAnimationFrame(taskDragFrame);taskDragFrame=0;
    var d=taskDrag;taskDrag=null;if(!d)return;
    d.card.classList.remove('is-dragging');d.board.classList.remove('is-task-dragging');
    d.board.querySelectorAll('.is-over').forEach(function(c){c.classList.remove('is-over')});
    if(d.ghost)d.ghost.remove();
    if(d.handle&&d.handle.hasPointerCapture(d.pointerId))d.handle.releasePointerCapture(d.pointerId);
  }
  function finishTaskDrag(e){
    if(!taskDrag)return;
    var id=taskDrag.id,col=taskDragColumn(e.clientX,e.clientY),status=col&&col.dataset.kanbanStatus;
    stopTaskDrag();if(id&&status)moveTask(id,status);
  }
  function bindTaskBoard(){
    var board=q('#taskBoard');if(!board)return;
    qa('[data-task-open]').forEach(function(b){b.onclick=function(){openTaskDetail(b.dataset.taskOpen)}});
    qa('[data-task-status]').forEach(function(sel){sel.onchange=function(){moveTask(sel.dataset.taskStatus,sel.value)}});
    board.querySelectorAll('.task-card-v3[draggable="true"]').forEach(function(card){
      card.ondragstart=function(e){
        if(taskDrag&&taskDrag.handle){e.preventDefault();return;}
        startTaskDrag(card,e,null);
        if(e.dataTransfer){e.dataTransfer.effectAllowed='move';e.dataTransfer.setData('text/plain',card.dataset.taskId);}
      };
      card.ondragend=stopTaskDrag;
    });
    board.ondragover=function(e){if(taskDrag&&!taskDrag.handle){e.preventDefault();if(e.dataTransfer)e.dataTransfer.dropEffect='move';updateTaskDrag(e);}};
    board.ondrop=function(e){if(taskDrag&&!taskDrag.handle){e.preventDefault();finishTaskDrag(e);}};
    if(!taskDragListenersBound){
      taskDragListenersBound=true;
      document.addEventListener('dragover',function(e){if(taskDrag&&!taskDrag.handle)updateTaskDrag(e);},true);
      document.addEventListener('dragend',stopTaskDrag,true);
      document.addEventListener('drop',function(e){if(taskDrag&&!taskDrag.handle&&!taskDrag.board.contains(e.target))stopTaskDrag();},true);
      document.addEventListener('dragleave',function(e){if(taskDrag&&!taskDrag.handle&&!e.relatedTarget&&(e.clientX<=0||e.clientY<=0||e.clientX>=window.innerWidth||e.clientY>=window.innerHeight)){taskDrag.x=-1;taskDrag.y=-1;highlightTaskDrop(null);}},true);
      document.addEventListener('keydown',function(e){if(e.key==='Escape')stopTaskDrag();});
      document.addEventListener('visibilitychange',function(){if(document.hidden)stopTaskDrag();});
      window.addEventListener('blur',stopTaskDrag);window.addEventListener('hashchange',stopTaskDrag);
    }
    bindTouchTaskDrag();
  }
  function bindTouchTaskDrag(){
    qa('.task-drag-handle:not([disabled])').forEach(function(handle){
      function owns(e){return taskDrag&&taskDrag.handle===handle&&taskDrag.pointerId===e.pointerId;}
      handle.onpointerdown=function(e){if(e.pointerType==='mouse'||!e.isPrimary||taskDrag)return;e.preventDefault();startTaskDrag(handle.closest('.task-card-v3'),e,handle);try{handle.setPointerCapture(e.pointerId)}catch(x){stopTaskDrag();}};
      handle.onpointermove=function(e){if(!owns(e))return;e.preventDefault();updateTaskDrag(e);};
      handle.onpointerup=function(e){if(owns(e)){e.preventDefault();finishTaskDrag(e);}};
      handle.onpointercancel=handle.onlostpointercapture=function(e){if(owns(e))stopTaskDrag();};
    });
  }
  async function openTaskDetail(id){var wrap=q('#taskDetailWrap');if(!wrap)return;wrap.innerHTML='<div class="cardx notification-empty">Loading task…</div>';try{var j=await taskApiGet(id),t=j.task;taskOptionsCache=j.options||taskOptionsCache;wrap.innerHTML=taskDetailHtml(t);bindTaskDetail(t);wrap.scrollIntoView({behavior:'smooth',block:'start'})}catch(ex){wrap.innerHTML='<div class="cardx empty-state">'+esc(ex.message)+'</div>'}}
  function mentionHint(){return'<small class="mention-hint">Mention a teammate with <code>@RDI-RES-2026-0001</code> or <code>@[Full Name]</code>. Only teammates who can access this item are notified.</small>'}
  function taskCommentsHtml(t){var comments=t.comments||[],byParent={};comments.forEach(function(c){var k=c.parent_id||'root';(byParent[k]||(byParent[k]=[])).push(c)});function nodes(parent,depth){return(byParent[parent]||[]).map(function(c){return'<article class="task-comment" style="--comment-depth:'+Math.min(depth,4)+'"><div><b>'+esc(c.name)+'</b><small>'+esc(fmt(c.created_at))+'</small></div><p>'+esc(c.message)+'</p>'+(t.canComment?'<button class="link-button" type="button" data-task-reply="'+esc(c.id)+'">Reply</button>':'')+nodes(c.id,depth+1)+'</article>'}).join('')}return comments.length?nodes('root',0):'<div class="empty-state">No comments yet.</div>'}
  function taskHistoryLine(h,t){if(h.readable_line)return h.readable_line;var actor=h.actor_name||'System',action=String(h.action||'').replace(/_/g,' ');if(h.action==='status_changed')return actor+' changed “'+t.title+'” from '+(h.from_value||'')+' to '+(h.to_value||'')+'.';if(h.action==='completion_changed')return actor+' changed “'+t.title+'” completion from '+(h.from_value||'0')+'% to '+(h.to_value||'0')+'%.';if(h.action==='comment_added')return actor+' commented on “'+t.title+'”.';return actor+' '+action+(h.details?' · '+h.details:'')}
  function taskDetailHtml(t){var manager=can('manage_tasks'),canUpdate=!!t.canUpdate,canComment=!!t.canComment;return'<div class="cardx task-detail"><div class="task-detail-head"><div><span class="badge '+priorityClass(t.priority)+'">'+esc(t.priority)+'</span> <span class="badge blue">'+esc(t.status)+'</span><h3>'+esc(t.title)+'</h3><p>'+esc(t.description||'No description.')+'</p></div><button class="btnx small" type="button" data-task-close>Close</button></div><div class="task-meta-grid"><div><small>Project</small><b>'+esc(t.project||'—')+'</b></div><div><small>Assignee</small><b>'+esc(t.assignee||'—')+'</b></div><div><small>Assigned by</small><b>'+esc(t.assignedBy||'—')+'</b></div><div><small>Deadline</small><b>'+esc(t.due||'—')+'</b></div><div><small>Progress</small><b>'+esc(t.completionPercentage)+'%</b></div><div><small>Updated</small><b>'+esc(fmt(t.updatedAt||t.createdAt))+'</b></div></div>'+(canUpdate?'<form id="taskProgressForm" class="form-grid task-progress-form"><div class="field"><label>Status</label><select name="status">'+TASK_STATUSES.map(function(x){return'<option '+(x===t.status?'selected':'')+'>'+x+'</option>'}).join('')+'</select></div><div class="field"><label>Completion %</label><input name="completionPercentage" type="number" min="0" max="100" value="'+esc(t.completionPercentage)+'"></div><div class="full"><button class="btnx primary">Update progress</button>'+(manager?' <button class="btnx" type="button" data-task-edit>Edit full task</button>':'')+'</div></form>':'')+'<div class="task-detail-grid"><section><h4>Discussion</h4>'+(canComment?'<form id="taskCommentForm" class="task-inline-form"><textarea name="message" maxlength="5000" required placeholder="Add a task comment or @mention…"></textarea>'+mentionHint()+'<button class="btnx primary">Post</button></form>':'')+'<div class="task-comments">'+taskCommentsHtml(t)+'</div></section><section><h4>Attachments</h4><div class="notice">Attachments are stored in protected server storage and checked before download.</div>'+(canComment?'<form id="taskAttachmentForm" class="task-inline-form"><input name="file" type="file" required><button class="btnx primary">Upload attachment</button></form>':'')+'<div class="task-attachments">'+((t.attachments||[]).length?(t.attachments||[]).map(function(a){return'<article><a href="'+esc(a.attachment_url)+'" target="_blank" rel="noopener">'+esc(a.display_name)+'</a><small>'+esc(a.added_by_name||'')+' · '+esc(fmt(a.created_at))+'</small>'+(canUpdate?'<button class="btnx danger small" type="button" data-task-attachment-delete="'+esc(a.id)+'">Remove</button>':'')+'</article>'}).join(''):'<div class="empty-state">No attachments yet.</div>')+'</div></section></div><section class="task-history"><h4>Task Timeline</h4>'+((t.history||[]).length?(t.history||[]).map(function(h){return'<div class="task-history-row"><span></span><div><p><b>'+esc(taskHistoryLine(h,t))+'</b></p><small>'+esc(fmt(h.created_at))+'</small></div></div>'}).join(''):'<div class="empty-state">No history yet.</div>')+'</section></div>'}
  function bindTaskDetail(t){var wrap=q('#taskDetailWrap'),close=wrap.querySelector('[data-task-close]');if(close)close.onclick=function(){wrap.innerHTML=''};var pf=q('#taskProgressForm');if(pf)pf.onsubmit=async function(e){e.preventDefault();var fd=new FormData(pf);try{await taskPost({action:'move',taskId:t.id,status:fd.get('status'),completionPercentage:Number(fd.get('completionPercentage')||0)});await reload();renderTasks(RDIStore.get());openTaskDetail(t.id);toast('Task progress updated')}catch(ex){toast(ex.message)}};var edit=wrap.querySelector('[data-task-edit]');if(edit)edit.onclick=function(){q('#taskFormWrap').innerHTML=taskForm(RDIStore.get(),t,taskOptionsCache);bindTaskForm(t);q('#taskFormWrap').scrollIntoView({behavior:'smooth',block:'start'})};var cf=q('#taskCommentForm');if(cf)cf.onsubmit=async function(e){e.preventDefault();var fd=new FormData(cf);try{await taskPost({action:'comment',taskId:t.id,message:fd.get('message')});openTaskDetail(t.id);toast('Comment posted')}catch(ex){toast(ex.message)}};qa('[data-task-reply]').forEach(function(b){b.onclick=async function(){var msg=prompt('Reply to this task comment. You can use @RDI-ID or @[Full Name]:','');if(!msg)return;try{await taskPost({action:'comment',taskId:t.id,parentId:b.dataset.taskReply,message:msg});openTaskDetail(t.id);toast('Reply posted')}catch(ex){toast(ex.message)}}});var af=q('#taskAttachmentForm');if(af)af.onsubmit=async function(e){e.preventDefault();var file=af.querySelector('[name="file"]').files[0];try{var up=await rdiUpload(file,'task_attachment','task',t.id);await taskPost({action:'attachment_add',taskId:t.id,uploadId:up.id});openTaskDetail(t.id);toast('Attachment uploaded')}catch(ex){toast(ex.message)}};qa('[data-task-attachment-delete]').forEach(function(b){b.onclick=async function(){if(!confirm('Remove this uploaded attachment?'))return;try{await taskPost({action:'attachment_delete',taskId:t.id,attachmentId:b.dataset.taskAttachmentDelete});openTaskDetail(t.id);toast('Attachment removed')}catch(ex){toast(ex.message)}}})}

  function renderProfile(d){var u=d.currentUser||s;q('#profileMemberId').value=u.rdi_member_id||s.rdiMemberId||'';q('#profileEmail').value=u.email||s.email||'';q('#profileName').value=u.name||s.name||'';q('#profileDepartment').value=u.department||s.department||'';q('#profileTeam').value=u.team||s.team||'';var preview=q('#profilePreview'),src=u.profile_image||s.profileImage||'';if(preview){preview.src=src;preview.hidden=!src}q('#profileRole').value=String(u.role||s.role||'').replace('_',' ');q('#profileStatus').value=u.status||s.status||'Active'}
  q('#profileForm').onsubmit=async function(e){e.preventDefault();try{var payload={name:q('#profileName').value.trim(),department:q('#profileDepartment').value.trim(),team:q('#profileTeam').value.trim()},input=q('#profileImageFile'),file=input&&input.files?input.files[0]:null;if(file){var up=await rdiUpload(file,'profile_picture','user',s.id);payload.profileFileId=up.id;}await api('api/profile.php',payload);var auth=await fetch('api/auth.php',{credentials:'same-origin',cache:'no-store'}),j=await rdiApiJson(auth);if(j.user){RDIStore.setSession(j.user);s=RDIStore.session()}if(input)input.value='';await reload();toast('Profile updated')}catch(ex){toast(ex.message)}};
  q('#changePasswordForm').onsubmit=async function(e){e.preventDefault();var st=q('#passwordChangeStatus'),n=q('#newPassword').value,c=q('#newPasswordConfirm').value;if(n!==c){st.textContent='New passwords do not match.';return;}try{await api('api/password.php',{currentPassword:q('#currentPassword').value,newPassword:n});st.className='form-status success';st.textContent='Password changed successfully.';e.target.reset()}catch(ex){st.className='form-status error';st.textContent=ex.message}};
  async function refreshTwoFactor(){var st=q('#twoFactorStatus'),start=q('#twoFactorStartBtn'),setup=q('#twoFactorSetup'),disable=q('#twoFactorDisable');if(!st)return;try{var r=await fetch('api/v1/security.php',{credentials:'same-origin',cache:'no-store'}),j=await rdiApiJson(r);var enabled=!!j.twoFactorEnabled;st.textContent=enabled?'2FA is enabled on your account.':'2FA is not enabled.';st.className='notice '+(enabled?'success':'');start.hidden=enabled;setup.hidden=true;disable.hidden=!enabled;}catch(e){st.textContent=e.message;}}
  if(q('#twoFactorStartBtn'))q('#twoFactorStartBtn').onclick=async function(){try{var j=await api('api/v1/security.php',{action:'totp_begin'});q('#twoFactorSecret').textContent=j.secret;q('#twoFactorSetup').hidden=false;q('#twoFactorStartBtn').hidden=true;toast('Authenticator setup started')}catch(e){toast(e.message)}};
  if(q('#twoFactorConfirmBtn'))q('#twoFactorConfirmBtn').onclick=async function(){try{await api('api/v1/security.php',{action:'totp_confirm',code:q('#twoFactorConfirmCode').value.trim()});q('#twoFactorConfirmCode').value='';await refreshTwoFactor();toast('Two-factor authentication enabled')}catch(e){toast(e.message)}};
  if(q('#twoFactorDisableBtn'))q('#twoFactorDisableBtn').onclick=async function(){try{await api('api/v1/security.php',{action:'totp_disable',password:q('#twoFactorDisablePassword').value,code:q('#twoFactorDisableCode').value.trim()});q('#twoFactorDisablePassword').value='';q('#twoFactorDisableCode').value='';await refreshTwoFactor();toast('Two-factor authentication disabled')}catch(e){toast(e.message)}};
  refreshTwoFactor();

  var hrSelfLoading=false,hrAdminLoading=false,hrAdminEmployees=[];
  function hrGet(resource,params){params=params||{};var qs=new URLSearchParams(Object.assign({resource:resource},params));return fetch('api/v1/hr.php?'+qs.toString(),{credentials:'same-origin',cache:'no-store'}).then(rdiApiJson)}
  function statusBadge(x){var c=x==='Approved'||x==='Active'||x==='Used'||x==='Present'||x==='Signed'?'ok':x==='Rejected'||x==='Deleted'||x==='Revoked'||x==='Locked'||x==='Terminated'||x==='Absent'?'danger':x==='Deactivated'||x==='On Leave'||x==='Probation'||x==='Cancelled'?'warn':'blue';return'<span class="badge '+c+'">'+esc(x)+'</span>'}
  function money(v,c){var n=Number(v||0);return esc((c||'BDT')+' '+n.toLocaleString(undefined,{minimumFractionDigits:2,maximumFractionDigits:2}))}
  function toggleHrPayPeriod(){var type=q('#hrDocumentType')?q('#hrDocumentType').value:'',field=q('#hrPayPeriodField');if(field)field.hidden=['Salary Certificate','Payslip'].indexOf(type)===-1}
  if(q('#hrDocumentType')){q('#hrDocumentType').onchange=toggleHrPayPeriod;toggleHrPayPeriod();if(q('#hrPayPeriod')&&!q('#hrPayPeriod').value)q('#hrPayPeriod').value=new Date().toISOString().slice(0,7)}
  if(q('#hrRequestForm'))q('#hrRequestForm').onsubmit=async function(e){e.preventDefault();try{await api('api/v1/hr.php',{action:'request_document',documentType:q('#hrDocumentType').value,payPeriod:q('#hrPayPeriod')?q('#hrPayPeriod').value:'',note:q('#hrRequestNote').value.trim()});q('#hrRequestNote').value='';await loadMyHr(true);toast('HR document request sent')}catch(ex){toast(ex.message)}};
  if(q('#leaveRequestForm'))q('#leaveRequestForm').onsubmit=async function(e){e.preventDefault();try{await api('api/v1/hr.php',{action:'request_leave',leaveType:q('#leaveType').value,startDate:q('#leaveStartDate').value,endDate:q('#leaveEndDate').value,reason:q('#leaveReason').value.trim()});e.target.reset();await loadMyHr(true);toast('Leave request submitted')}catch(ex){toast(ex.message)}};
  function renderMyHrData(hr){
    var emp=hr.employee||{},card=q('#myEmploymentCard');if(card)card.innerHTML='<span class="eyebrow">MY EMPLOYMENT</span><h3>'+esc(emp.position_title||'Position not recorded')+'</h3><div class="hr-kv"><span>RDI ID</span><b>'+esc(emp.rdi_member_id||'—')+'</b><span>Status</span><b>'+statusBadge(emp.employment_status||'Not recorded')+'</b><span>Joining date</span><b>'+esc(emp.joining_date||emp.account_join_date||'—')+'</b><span>Department</span><b>'+esc(emp.department||'—')+'</b><span>Manager</span><b>'+esc(emp.manager_name||'—')+'</b><span>Location</span><b>'+esc(emp.work_location||'—')+'</b></div>';
    var att=hr.attendance||[],attEl=q('#myAttendanceList');if(attEl)attEl.innerHTML=att.length?att.slice(0,10).map(function(a){return'<div class="hr-mini-row"><span><b>'+esc(a.attendance_date)+'</b><small>'+esc((a.check_in||'').slice(0,5))+(a.check_out?' – '+esc(a.check_out.slice(0,5)):'')+'</small></span>'+statusBadge(a.status)+'</div>'}).join(''):'<div class="empty-state">No attendance recorded in the last 30 days.</div>';
    var leaves=hr.leaveRequests||[],lr=q('#myLeaveRows');if(lr)lr.innerHTML=leaves.length?leaves.map(function(x){return'<tr><td><b>'+esc(x.leave_type)+'</b><br><small>'+esc(x.reason||'')+'</small></td><td>'+esc(x.start_date)+' → '+esc(x.end_date)+'</td><td>'+statusBadge(x.status)+'</td><td>'+(x.status==='Requested'?'<button class="btnx danger small" data-leave-cancel="'+esc(x.id)+'">Cancel</button>':'—')+'</td></tr>'}).join(''):'<tr><td colspan="4">No leave requests yet.</td></tr>';
    qa('[data-leave-cancel]').forEach(function(b){b.onclick=async function(){if(!confirm('Cancel this leave request?'))return;try{await api('api/v1/hr.php',{action:'cancel_leave',id:b.dataset.leaveCancel});await loadMyHr(true);toast('Leave request cancelled')}catch(ex){toast(ex.message)}}});
    var docs=hr.documentRequests||[],dr=q('#myHrRows');if(dr)dr.innerHTML=docs.length?docs.map(function(x){var doc='—';if(x.status==='Approved'){doc='<a class="btnx small" target="_blank" href="api/hr-document.php?request='+encodeURIComponent(x.id)+'">Open / Print</a>';if(x.document_type==='NDA'&&!x.signed_at)doc='<button class="btnx primary small" data-sign-nda="'+x.id+'">Sign NDA</button> '+doc;else if(x.document_type==='NDA'&&x.signed_at)doc='<span class="badge ok">SIGNED</span> '+doc;}return'<tr><td><b>'+esc(x.document_type)+'</b>'+(x.pay_period?'<br><small>Period '+esc(x.pay_period)+'</small>':'')+'<br><small>'+esc(x.request_note||'')+'</small></td><td>'+statusBadge(x.status)+'</td><td>'+fmt(x.requested_at)+'</td><td>'+esc(x.admin_note||'—')+'</td><td>'+doc+'</td></tr>'}).join(''):'<tr><td colspan="5">No HR document requests yet.</td></tr>';
    qa('[data-sign-nda]').forEach(function(b){b.onclick=async function(){var sig=prompt('Type your full name to acknowledge/sign this approved NDA:',s.name)||'';if(!sig.trim())return;try{await api('api/v1/hr.php',{action:'sign_nda',id:b.dataset.signNda,signatureName:sig.trim()});await loadMyHr(true);toast('NDA signed and stored')}catch(ex){toast(ex.message)}}});
    var history=(hr.certificates||[]),ndas=hr.ndas||[],hist=q('#myCertificateList');if(hist)hist.innerHTML=(history.length||ndas.length)?history.slice(0,8).map(function(x){return'<div class="hr-mini-row"><span><b>'+esc(x.document_type)+'</b><small>'+esc(x.document_number)+' · '+fmt(x.issued_at)+'</small></span><a class="btnx small" target="_blank" href="api/hr-document.php?request='+encodeURIComponent(x.request_id)+'">Open</a></div>'}).join('')+ndas.slice(0,5).map(function(x){return'<div class="hr-mini-row"><span><b>NDA</b><small>'+esc(x.document_number||'')+'</small></span>'+statusBadge(x.status)+'</div>'}).join(''):'<div class="empty-state">No issued certificates or NDAs yet.</div>';
  }
  async function loadMyHr(force){if(hrSelfLoading&&!force)return;hrSelfLoading=true;try{var j=await hrGet('self');renderMyHrData(j.hr||{})}catch(ex){var el=q('#myEmploymentCard');if(el)el.innerHTML='<div class="notice danger">'+esc(ex.message)+'</div>'}finally{hrSelfLoading=false}}
  function renderMyHr(){loadMyHr(false)}

  function userAction(id,action,extra){return api('api/v1/users.php',Object.assign({id:id,action:action},extra||{})).then(reload).then(function(){toast('User updated')}).catch(function(e){toast(e.message)})}
  function renderUsers(d){
    var roles=d.roles||[],roleFilter=q('#userRoleFilter');
    if(roleFilter.options.length<=1)roles.forEach(function(r){var o=document.createElement('option');o.value=r.slug;o.textContent=r.name;roleFilter.appendChild(o)});
    var search=(q('#userSearch').value||'').toLowerCase(),rf=roleFilter.value,sf=q('#userStatusFilter').value;
    var users=(d.users||[]).filter(function(u){var hay=(u.name+' '+u.email+' '+(u.rdi_member_id||'')).toLowerCase();return(!search||hay.indexOf(search)!==-1)&&(!rf||u.role===rf)&&(!sf||u.status===sf)});
    q('#userRows').innerHTML=users.length?users.map(function(u){
      var protectedAdmin=(u.role==='admin'||u.role==='super_admin')&&!can('manage_admins');
      var roleOpts=roles.map(function(r){return'<option value="'+esc(r.slug)+'" '+(r.slug===u.role?'selected':'')+'>'+esc(r.name)+'</option>'}).join('');
      var statusOpts=['Pending','Active','Deactivated','Locked'].map(function(x){return'<option '+(x===u.status?'selected':'')+'>'+x+'</option>'}).join('');var deleted=u.status==='Deleted';
      var roleCell=(can('assign_roles')&&!deleted&&!protectedAdmin)?'<select data-user-role="'+u.id+'">'+roleOpts+'</select>':esc(u.role);
      var statusCell=(can('activate_users')&&!deleted&&!protectedAdmin)?'<select data-user-status="'+u.id+'">'+statusOpts+'</select>':statusBadge(u.status);
      var permCell='<small>'+esc((u.permissions||[]).join(', ')).slice(0,120)+'</small><br>'+((can('assign_permissions')&&!protectedAdmin)?'<button class="btnx small" data-user-perms="'+u.id+'">Permissions</button>':'');
      var actions=protectedAdmin?'<span class="badge warn">Super Admin controlled</span>':'<button class="btnx small" data-user-edit="'+u.id+'">Edit</button> '+(deleted?'<button class="btnx small" data-user-restore="'+u.id+'">Restore</button>':'<button class="btnx danger small" data-user-delete="'+u.id+'">Soft Delete</button>');
      return'<tr><td><b>'+esc(u.name)+'</b><br><small>'+esc(u.email)+'</small></td><td><b>'+esc(u.rdi_member_id||'—')+'</b><br><small>'+esc((u.department||'')+(u.team?' / '+u.team:''))+'</small></td><td>'+roleCell+'</td><td>'+statusCell+'</td><td>'+permCell+'</td><td>'+actions+'</td></tr>';
    }).join(''):'<tr><td colspan="6">No users match the filters.</td></tr>';
    qa('[data-user-role]').forEach(function(el){el.onchange=function(){userAction(el.dataset.userRole,'role',{role:el.value})}});qa('[data-user-status]').forEach(function(el){el.onchange=function(){userAction(el.dataset.userStatus,'status',{status:el.value})}});qa('[data-user-delete]').forEach(function(el){el.onclick=function(){if(confirm('Soft-delete this user? Historical data will be kept.'))userAction(el.dataset.userDelete,'delete')}});qa('[data-user-restore]').forEach(function(el){el.onclick=function(){userAction(el.dataset.userRestore,'restore')}});qa('[data-user-edit]').forEach(function(el){el.onclick=function(){openUserEditor(d,el.dataset.userEdit,false)}});qa('[data-user-perms]').forEach(function(el){el.onclick=function(){openUserEditor(d,el.dataset.userPerms,true)}})
  }
  q('#userSearch').oninput=function(){renderUsers(RDIStore.get())};q('#userRoleFilter').onchange=function(){renderUsers(RDIStore.get())};q('#userStatusFilter').onchange=function(){renderUsers(RDIStore.get())};
  function openUserEditor(d,id,permsMode){
    var u=(d.users||[]).find(function(x){return x.id===id});if(!u)return;var box=q('#userEditor');
    if(permsMode){
      var roleDefault=d.rolePermissions[u.role]||[],effective=u.permissions||[];
      box.innerHTML='<div class="cardx top-gap"><h3>Permission overrides — '+esc(u.name)+'</h3><p>Unchecked permissions can explicitly revoke a role permission; checked permissions can grant a permission directly.</p><form id="permEditor" class="permission-grid">'+(d.permissions||[]).map(function(p){return'<label><input type="checkbox" name="p" value="'+esc(p.permission_key)+'" '+(effective.indexOf(p.permission_key)!==-1?'checked':'')+'> <span><b>'+esc(p.name)+'</b><small>'+esc(p.permission_key)+(roleDefault.indexOf(p.permission_key)!==-1?' · role default':'')+'</small></span></label>'}).join('')+'<div class="full"><button class="btnx primary">Save Permissions</button></div></form></div>';
      q('#permEditor').onsubmit=async function(e){e.preventDefault();var selected=Array.from(e.target.querySelectorAll('input[name="p"]:checked')).map(function(x){return x.value}),over={};(d.permissions||[]).forEach(function(p){var def=roleDefault.indexOf(p.permission_key)!==-1,now=selected.indexOf(p.permission_key)!==-1;if(def!==now)over[p.permission_key]=now});try{await api('api/v1/users.php',{id:id,action:'permissions',overrides:over});box.innerHTML='';await reload();toast('Permissions updated')}catch(ex){toast(ex.message)}};
      return;
    }
    var projectChecks=can('assign_projects')?'<div class="field full"><label>Project membership</label><div class="permission-grid compact-projects">'+(d.projects||[]).map(function(pr){return'<label><input type="checkbox" name="projectIds" value="'+esc(pr.id)+'" '+((u.projectIds||[]).indexOf(pr.id)!==-1?'checked':'')+'> <span><b>'+esc(pr.name)+'</b></span></label>'}).join('')+'</div></div>':'';
    box.innerHTML='<div class="cardx top-gap"><h3>Edit User — '+esc(u.name)+'</h3><form id="userEditForm" class="form-grid"><div class="field"><label>Name</label><input name="name" value="'+esc(u.name)+'" required></div><div class="field"><label>Approved email</label><input name="email" type="email" value="'+esc(u.email)+'" required></div><div class="field"><label>Department</label><input name="department" value="'+esc(u.department||'')+'"></div><div class="field"><label>Team</label><input name="team" value="'+esc(u.team||'')+'"></div><div class="field full"><label>Profile picture</label>'+(u.profile_image?'<img class="profile-preview" src="'+esc(u.profile_image)+'" alt="Current profile picture">':'')+'<input name="profileImageFile" type="file" accept="image/jpeg,image/png,image/webp,image/gif"></div>'+projectChecks+'<div class="full"><button class="btnx primary">Save User</button></div></form></div>';
    q('#userEditForm').onsubmit=async function(e){e.preventDefault();var f=new FormData(e.target);try{var payload={id:id,action:'update',name:f.get('name'),email:f.get('email'),department:f.get('department'),team:f.get('team')},file=e.target.querySelector('[name="profileImageFile"]').files[0];if(file){var up=await rdiUpload(file,'profile_picture','user',id);payload.profileFileId=up.id;}await api('api/v1/users.php',payload);if(can('assign_projects'))await api('api/v1/users.php',{id:id,action:'projects',projectIds:f.getAll('projectIds')});box.innerHTML='';await reload();toast('User saved')}catch(ex){toast(ex.message)}};
  }

  q('#memberIdForm').onsubmit=async function(e){e.preventDefault();try{var j=await api('api/v1/member-ids.php',{action:'create',email:q('#inviteEmail').value.trim().toLowerCase(),role:q('#inviteRole').value,department:q('#inviteDepartment').value.trim(),team:q('#inviteTeam').value.trim()});e.target.reset();await reload();toast('Member ID created: '+j.memberId)}catch(ex){toast(ex.message)}};
  function renderMemberIds(d){var roleSel=q('#inviteRole');roleSel.innerHTML=(d.roles||[]).filter(function(r){return s.role==='super_admin'||(r.slug!=='super_admin'&&r.slug!=='admin')}).map(function(r){return'<option value="'+esc(r.slug)+'">'+esc(r.name)+'</option>'}).join('');q('#emailFormatHint').textContent=d.settings.rdiEmailFormat||'username.rdi@gmail.com';q('#memberIdRows').innerHTML=(d.memberInvites||[]).length?(d.memberInvites||[]).map(function(x){return'<tr><td><b>'+esc(x.member_id)+'</b></td><td>'+esc(x.approved_email)+'</td><td>'+esc(x.initial_role)+'<br><small>'+esc((x.department||'')+(x.team?' / '+x.team:''))+'</small></td><td>'+statusBadge(x.status)+'</td><td>'+fmt(x.created_at)+'</td><td>'+(x.status==='Unused'?'<button class="btnx danger small" data-invite-revoke="'+esc(x.member_id)+'">Revoke</button>':x.status==='Revoked'?'<button class="btnx small" data-invite-restore="'+esc(x.member_id)+'">Restore</button>':esc(x.used_by_name||'Used'))+'</td></tr>'}).join(''):'<tr><td colspan="6">No Member IDs issued yet.</td></tr>';qa('[data-invite-revoke]').forEach(function(b){b.onclick=function(){api('api/v1/member-ids.php',{action:'revoke',memberId:b.dataset.inviteRevoke}).then(reload).catch(function(e){toast(e.message)})}});qa('[data-invite-restore]').forEach(function(b){b.onclick=function(){api('api/v1/member-ids.php',{action:'restore',memberId:b.dataset.inviteRestore}).then(reload).catch(function(e){toast(e.message)})}})}


  function renderRbac(d){
    var perms=d.permissions||[],protectedPerms=['manage_roles','assign_permissions','assign_roles','manage_admins','manage_security_settings','manage_system_config','manage_settings'];
    q('#rbacMatrix').innerHTML=(d.roles||[]).map(function(r){
      var selected=d.rolePermissions[r.slug]||[],superRole=r.slug==='super_admin';
      return'<div class="cardx top-gap"><div class="toolbar"><div><h3>'+esc(r.name)+'</h3><small>'+esc(r.member_code?'Member code: '+r.member_code+' · ':'')+esc(r.description||'')+'</small></div>'+(superRole?'<span class="badge ok">ALL PERMISSIONS</span>':'<button class="btnx primary small" data-save-role="'+esc(r.slug)+'">Save Role</button>')+'</div><div class="permission-grid" data-role-box="'+esc(r.slug)+'">'+perms.map(function(p){var protectedOnly=protectedPerms.indexOf(p.permission_key)!==-1&&!superRole;var checked=superRole||selected.indexOf(p.permission_key)!==-1;return'<label class="'+(protectedOnly?'permission-protected':'')+'"><input type="checkbox" value="'+esc(p.permission_key)+'" '+(checked?'checked':'')+' '+((superRole||protectedOnly)?'disabled':'')+'> <span><b>'+esc(p.name)+'</b><small>'+esc(p.permission_key)+(protectedOnly?' · Super Admin only':'')+'</small></span></label>'}).join('')+'</div></div>';
    }).join('');
    qa('[data-save-role]').forEach(function(b){b.onclick=async function(){var box=q('[data-role-box="'+b.dataset.saveRole+'"]'),arr=Array.from(box.querySelectorAll('input:checked:not(:disabled)')).map(function(x){return x.value});try{await api('api/v1/roles.php',{role:b.dataset.saveRole,permissions:arr});await reload();toast('Role permissions saved')}catch(ex){toast(ex.message)}}})
  }


  function renderSecurityPolicy(d){
    if(!can('manage_security_settings')||!q('#securityPolicyForm'))return;var x=d.settings||{};
    q('#securityPasswordMinLength').value=x.securityPasswordMinLength||12;q('#securityLoginMaxAttempts').value=x.securityLoginMaxAttempts||5;q('#securityLoginWindowSeconds').value=x.securityLoginWindowSeconds||900;q('#securityLoginLockSeconds').value=x.securityLoginLockSeconds||900;q('#securityTotpIssuer').value=x.securityTotpIssuer||'RDI Innovators';q('#securityRequireEmailVerification').checked=String(x.securityRequireEmailVerification||'1')!=='0';
  }
  if(q('#securityPolicyForm'))q('#securityPolicyForm').onsubmit=async function(e){e.preventDefault();try{await api('api/v1/security-policy.php',{securityPasswordMinLength:parseInt(q('#securityPasswordMinLength').value||'12',10),securityLoginMaxAttempts:parseInt(q('#securityLoginMaxAttempts').value||'5',10),securityLoginWindowSeconds:parseInt(q('#securityLoginWindowSeconds').value||'900',10),securityLoginLockSeconds:parseInt(q('#securityLoginLockSeconds').value||'900',10),securityTotpIssuer:q('#securityTotpIssuer').value.trim(),securityRequireEmailVerification:q('#securityRequireEmailVerification').checked});await reload();toast('Security policy saved')}catch(ex){toast(ex.message)}};

  var auditLoading=false;
  async function loadAuditTimeline(){var el=q('#auditTimeline');if(!el||auditLoading)return;auditLoading=true;el.innerHTML='<div class="empty-state">Loading activity…</div>';try{var action=q('#auditActionFilter')?q('#auditActionFilter').value.trim():'',entity=q('#auditEntityFilter')?q('#auditEntityFilter').value.trim():'',url='api/v1/activity.php?scope=global&limit=200'+(action?'&action='+encodeURIComponent(action):'')+(entity?'&entityType='+encodeURIComponent(entity):''),r=await fetch(url,{credentials:'same-origin',cache:'no-store'}),j=await rdiApiJson(r),rows=j.activity||[];el.innerHTML=rows.length?rows.map(function(x){return'<article class="activity-timeline__item"><span class="activity-timeline__dot"></span><div><p>'+esc(x.readable_line||readableAction(x.action))+'</p><small>'+esc(fmt(x.created_at))+' · '+esc((x.entity_type||'activity')+(x.entity_id?' / '+x.entity_id:''))+'</small></div></article>'}).join(''):'<div class="empty-state">No activity matches these filters.</div>';}catch(ex){el.innerHTML='<div class="notice danger">'+esc(ex.message)+'</div>'}finally{auditLoading=false}}
  function renderAudit(d){loadAuditTimeline();var refresh=q('#auditRefreshBtn'),apply=q('#auditApplyFilters'),clear=q('#auditClearFilters');if(refresh)refresh.onclick=loadAuditTimeline;if(apply)apply.onclick=loadAuditTimeline;if(clear)clear.onclick=function(){q('#auditActionFilter').value='';q('#auditEntityFilter').value='';loadAuditTimeline()}}


  function hrAdminAction(id,action){var note=prompt('HR note (optional):','')||'';api('api/v1/hr.php',{action:'document_action',id:id,decision:action,adminNote:note}).then(function(){return loadHrAdmin(true)}).then(function(){toast('HR document request updated')}).catch(function(e){toast(e.message)})}
  function fillEmployeeSelect(el,employees,includeBlank){if(!el)return;var current=el.value;el.innerHTML=(includeBlank?'<option value="">All employees</option>':'')+employees.map(function(x){return'<option value="'+esc(x.id)+'">'+esc(x.name)+' · '+esc(x.rdi_member_id||'No ID')+'</option>'}).join('');if(current&&employees.some(function(x){return x.id===current}))el.value=current}
  function renderEmployeeRows(rows){var el=q('#hrEmployeeRows');if(!el)return;el.innerHTML=rows.length?rows.map(function(x){return'<tr><td><b>'+esc(x.name)+'</b><br><small>'+esc(x.rdi_member_id||'')+' · '+esc(x.email)+'</small></td><td>'+esc(x.position_title||'—')+'</td><td>'+statusBadge(x.employment_status||'Not recorded')+'<br><small>'+esc(x.employment_type||'—')+'</small></td><td>'+esc(x.joining_date||x.account_join_date||'—')+'</td><td>'+esc(x.work_location||'—')+'</td><td>'+(can('manage_hr_records')?'<button class="btnx small" data-hr-employee-edit="'+esc(x.id)+'">Edit</button>':'—')+'</td></tr>'}).join(''):'<tr><td colspan="6">No employee records match.</td></tr>';qa('[data-hr-employee-edit]').forEach(function(b){b.onclick=function(){openHrEmployeeEditor(b.dataset.hrEmployeeEdit)}})}
  function openHrEmployeeEditor(id){var x=hrAdminEmployees.find(function(e){return e.id===id});if(!x)return;var managers=hrAdminEmployees.filter(function(e){return e.id!==id}).map(function(e){return'<option value="'+esc(e.id)+'" '+(e.id===x.reporting_manager_user_id?'selected':'')+'>'+esc(e.name)+'</option>'}).join('');q('#hrEmployeeEditor').innerHTML='<div class="cardx top-gap"><div class="toolbar"><h3>Edit HR Record — '+esc(x.name)+'</h3><button class="btnx small" type="button" data-hr-editor-close>Close</button></div><form id="hrEmployeeForm" class="form-grid"><div class="field"><label>Position</label><input name="positionTitle" value="'+esc(x.position_title||'')+'"></div><div class="field"><label>Employment type</label><select name="employmentType">'+['Full-time','Part-time','Contract','Intern','Volunteer'].map(function(v){return'<option '+(v===x.employment_type?'selected':'')+'>'+v+'</option>'}).join('')+'</select></div><div class="field"><label>Employment status</label><select name="employmentStatus">'+['Active','Probation','On Leave','Suspended','Resigned','Terminated','Inactive'].map(function(v){return'<option '+(v===x.employment_status?'selected':'')+'>'+v+'</option>'}).join('')+'</select></div><div class="field"><label>Joining date</label><input name="joiningDate" type="date" value="'+esc(x.joining_date||x.account_join_date||'')+'"></div><div class="field"><label>Reporting manager</label><select name="reportingManagerUserId"><option value="">— None —</option>'+managers+'</select></div><div class="field"><label>Work location</label><input name="workLocation" value="'+esc(x.work_location||'')+'"></div><div class="field"><label>Emergency contact</label><input name="emergencyContactName" value="'+esc(x.emergency_contact_name||'')+'"></div><div class="field"><label>Emergency phone</label><input name="emergencyContactPhone" value="'+esc(x.emergency_contact_phone||'')+'"></div><div class="field full"><label>HR notes</label><textarea name="notes">'+esc(x.notes||'')+'</textarea></div><div class="full"><button class="btnx primary">Save HR Record</button></div></form></div>';q('[data-hr-editor-close]').onclick=function(){q('#hrEmployeeEditor').innerHTML=''};q('#hrEmployeeForm').onsubmit=async function(e){e.preventDefault();var f=new FormData(e.target),payload={action:'save_employee',userId:id};['positionTitle','employmentType','employmentStatus','joiningDate','reportingManagerUserId','workLocation','emergencyContactName','emergencyContactPhone','notes'].forEach(function(k){payload[k]=f.get(k)});try{await api('api/v1/hr.php',payload);q('#hrEmployeeEditor').innerHTML='';await loadHrAdmin(true);toast('Employee HR record saved')}catch(ex){toast(ex.message)}}}
  function renderHrDocuments(rows){var el=q('#hrAdminRows');if(!el)return;el.innerHTML=rows.length?rows.map(function(x){var actions=x.status==='Requested'?'<button class="btnx small" data-hr-accept="'+x.id+'">Accept</button>':x.status==='Accepted'?'<button class="btnx small" data-hr-review="'+x.id+'">Review</button>':x.status==='Under Review'?'<button class="btnx primary small" data-hr-approve="'+x.id+'">Approve</button>':'';if((x.document_type==='Salary Certificate'||x.document_type==='Payslip')&&!can('view_salary_data')&&x.status==='Under Review')actions='<span class="badge warn">Salary permission required</span>';if(x.status!=='Approved'&&x.status!=='Rejected')actions+=' <button class="btnx danger small" data-hr-reject="'+x.id+'">Reject</button>';if(x.status==='Approved')actions='<a class="btnx small" target="_blank" href="api/hr-document.php?request='+encodeURIComponent(x.id)+'">'+(x.uploaded_file_id?'Download Final':'Open Generated')+'</a> <div class="hr-file-upload"><input type="file" accept="application/pdf,.docx" data-hr-file="'+x.id+'"><button class="btnx small" type="button" data-hr-upload="'+x.id+'">'+(x.uploaded_file_id?'Replace Final':'Upload Final')+'</button></div>';return'<tr><td><b>'+esc(x.name)+'</b><br><small>'+esc(x.rdi_member_id||'')+' · '+esc(x.email)+'</small></td><td><b>'+esc(x.document_type)+'</b>'+(x.pay_period?'<br><small>Period '+esc(x.pay_period)+'</small>':'')+'<br><small>'+esc(x.request_note||'')+'</small></td><td>'+statusBadge(x.status)+(x.uploaded_file_id?' <span class="badge ok">FILE</span>':'')+'</td><td>'+fmt(x.requested_at)+'</td><td>'+esc(x.admin_note||'—')+'</td><td>'+actions+'</td></tr>'}).join(''):'<tr><td colspan="6">No HR document requests.</td></tr>';qa('[data-hr-accept]').forEach(function(b){b.onclick=function(){hrAdminAction(b.dataset.hrAccept,'accept')}});qa('[data-hr-review]').forEach(function(b){b.onclick=function(){hrAdminAction(b.dataset.hrReview,'review')}});qa('[data-hr-approve]').forEach(function(b){b.onclick=function(){hrAdminAction(b.dataset.hrApprove,'approve')}});qa('[data-hr-reject]').forEach(function(b){b.onclick=function(){hrAdminAction(b.dataset.hrReject,'reject')}});qa('[data-hr-upload]').forEach(function(b){b.onclick=async function(){var id=b.dataset.hrUpload,input=q('[data-hr-file="'+id+'"]'),file=input&&input.files?input.files[0]:null;try{var up=await rdiUpload(file,'hr_document','hr_request',id);await api('api/v1/hr.php',{action:'document_upload',id:id,uploadId:up.id});await loadHrAdmin(true);toast('Final HR document uploaded')}catch(ex){toast(ex.message)}}})}
  function renderHrLeaves(rows){var el=q('#hrLeaveAdminRows');if(!el)return;el.innerHTML=rows.length?rows.map(function(x){var act=x.status==='Requested'?'<button class="btnx primary small" data-leave-approve="'+x.id+'">Approve</button> <button class="btnx danger small" data-leave-reject="'+x.id+'">Reject</button>':'—';return'<tr><td><b>'+esc(x.name)+'</b><br><small>'+esc(x.rdi_member_id||'')+'</small></td><td>'+esc(x.leave_type)+'</td><td>'+esc(x.start_date)+' → '+esc(x.end_date)+'</td><td>'+esc(x.reason||'—')+'</td><td>'+statusBadge(x.status)+'</td><td>'+act+'</td></tr>'}).join(''):'<tr><td colspan="6">No leave requests.</td></tr>';function decide(id,decision){var note=prompt('HR note (optional):','')||'';api('api/v1/hr.php',{action:'decide_leave',id:id,decision:decision,adminNote:note}).then(function(){return loadHrAdmin(true)}).then(function(){toast('Leave '+decision.toLowerCase())}).catch(function(e){toast(e.message)})}qa('[data-leave-approve]').forEach(function(b){b.onclick=function(){decide(b.dataset.leaveApprove,'Approved')}});qa('[data-leave-reject]').forEach(function(b){b.onclick=function(){decide(b.dataset.leaveReject,'Rejected')}})}
  function renderHrAttendance(rows){var el=q('#hrAttendanceRows');if(!el)return;el.innerHTML=rows.length?rows.map(function(x){return'<tr><td>'+esc(x.attendance_date)+'</td><td><b>'+esc(x.name||'')+'</b><br><small>'+esc(x.rdi_member_id||'')+'</small></td><td>'+statusBadge(x.status)+'</td><td>'+esc((x.check_in||'').slice(0,5)||'—')+' → '+esc((x.check_out||'').slice(0,5)||'—')+'</td><td>'+esc(x.note||'—')+'</td></tr>'}).join(''):'<tr><td colspan="5">No attendance records in this period.</td></tr>'}
  async function loadSalaryHistory(uid){var el=q('#hrSalaryRows');if(!el||!uid)return;if(!can('view_salary_data')){el.innerHTML='<tr><td colspan="6">Salary permission required.</td></tr>';return}try{var j=await hrGet('salary',{userId:uid}),rows=j.salary||[];el.innerHTML=rows.length?rows.map(function(x){var gross=Number(x.basic_salary)+Number(x.allowances),net=gross-Number(x.deductions);return'<tr><td>'+esc(x.effective_from)+' → '+esc(x.effective_to||'Current')+'</td><td>'+money(x.basic_salary,x.currency)+'</td><td>'+money(x.allowances,x.currency)+'</td><td>'+money(x.deductions,x.currency)+'</td><td>'+money(gross,x.currency)+'<br><small>Net '+money(net,x.currency)+'</small></td><td>'+(can('manage_salary_data')?'<button class="btnx danger small" data-salary-delete="'+x.id+'">Delete</button>':'—')+'</td></tr>'}).join(''):'<tr><td colspan="6">No salary records for this employee.</td></tr>';qa('[data-salary-delete]').forEach(function(b){b.onclick=async function(){if(!confirm('Delete this salary record?'))return;try{await api('api/v1/hr.php',{action:'delete_salary',id:b.dataset.salaryDelete});await loadSalaryHistory(uid);toast('Salary record deleted')}catch(ex){toast(ex.message)}}})}catch(ex){el.innerHTML='<tr><td colspan="6">'+esc(ex.message)+'</td></tr>'}}
  function renderHrHistory(certs,ndas){var ce=q('#hrCertificateHistory'),ne=q('#hrNdaHistory');if(ce)ce.innerHTML=certs.length?certs.map(function(x){return'<div class="hr-mini-row"><span><b>'+esc(x.name)+' · '+esc(x.document_type)+'</b><small>'+esc(x.document_number)+' · '+fmt(x.issued_at)+'</small></span><a class="btnx small" target="_blank" href="api/hr-document.php?request='+encodeURIComponent(x.request_id)+'">Open</a></div>'}).join(''):'<div class="empty-state">No certificate history.</div>';if(ne)ne.innerHTML=ndas.length?ndas.map(function(x){return'<div class="hr-mini-row"><span><b>'+esc(x.name)+'</b><small>'+esc(x.document_number||'NDA')+' · '+fmt(x.issued_at)+'</small></span>'+statusBadge(x.status)+'</div>'}).join(''):'<div class="empty-state">No NDA records.</div>'}
  function bindHrAdminTabs(){qa('[data-hr-admin-tab]').forEach(function(b){if(b.dataset.bound)return;b.dataset.bound='1';b.onclick=function(){qa('[data-hr-admin-tab]').forEach(function(x){x.classList.remove('active')});b.classList.add('active');qa('[data-hr-pane]').forEach(function(p){p.hidden=p.dataset.hrPane!==b.dataset.hrAdminTab;p.classList.toggle('active',!p.hidden)})}})}
  async function loadHrAdmin(force){if(hrAdminLoading&&!force)return;hrAdminLoading=true;try{var ej=await hrGet('employees',{q:q('#hrEmployeeSearch')?q('#hrEmployeeSearch').value.trim():'',status:q('#hrEmploymentStatusFilter')?q('#hrEmploymentStatusFilter').value:''});hrAdminEmployees=ej.employees||[];renderEmployeeRows(hrAdminEmployees);fillEmployeeSelect(q('#attendanceUser'),hrAdminEmployees,false);fillEmployeeSelect(q('#salaryUser'),hrAdminEmployees,false);fillEmployeeSelect(q('#salaryHistoryUser'),hrAdminEmployees,false);var jobs=[];if(can('manage_hr_requests'))jobs.push(hrGet('documents',{all:'1'}).then(function(j){renderHrDocuments(j.requests||[])}));if(can('manage_leave_requests'))jobs.push(hrGet('leaves',{all:'1'}).then(function(j){renderHrLeaves(j.leaves||[])}));if(can('manage_attendance'))jobs.push(hrGet('attendance',{userId:'',from:new Date(new Date().getFullYear(),new Date().getMonth(),1).toISOString().slice(0,10),to:new Date().toISOString().slice(0,10)}).then(function(j){renderHrAttendance(j.attendance||[])}));jobs.push(hrGet('certificates',{all:'1'}).then(function(c){return hrGet('ndas',{all:'1'}).then(function(n){renderHrHistory(c.certificates||[],n.ndas||[])})}));await Promise.all(jobs);if(can('view_salary_data')&&q('#salaryHistoryUser')&&q('#salaryHistoryUser').value)await loadSalaryHistory(q('#salaryHistoryUser').value);bindHrAdminTabs()}catch(ex){toast(ex.message)}finally{hrAdminLoading=false}}
  function renderHrAdmin(){loadHrAdmin(false)}
  if(q('#hrAdminRefreshBtn'))q('#hrAdminRefreshBtn').onclick=function(){loadHrAdmin(true)};if(q('#hrEmployeeFilterBtn'))q('#hrEmployeeFilterBtn').onclick=function(){loadHrAdmin(true)};
  if(q('#attendanceDate'))q('#attendanceDate').value=new Date().toISOString().slice(0,10);if(q('#salaryEffectiveFrom'))q('#salaryEffectiveFrom').value=new Date().toISOString().slice(0,10);
  if(q('#attendanceForm'))q('#attendanceForm').onsubmit=async function(e){e.preventDefault();try{await api('api/v1/hr.php',{action:'save_attendance',userId:q('#attendanceUser').value,date:q('#attendanceDate').value,status:q('#attendanceStatus').value,checkIn:q('#attendanceCheckIn').value,checkOut:q('#attendanceCheckOut').value,note:q('#attendanceNote').value.trim()});await loadHrAdmin(true);toast('Attendance saved')}catch(ex){toast(ex.message)}};
  if(q('#salaryForm'))q('#salaryForm').onsubmit=async function(e){e.preventDefault();try{await api('api/v1/hr.php',{action:'add_salary',userId:q('#salaryUser').value,currency:q('#salaryCurrency').value.trim(),basicSalary:Number(q('#salaryBasic').value||0),allowances:Number(q('#salaryAllowances').value||0),deductions:Number(q('#salaryDeductions').value||0),effectiveFrom:q('#salaryEffectiveFrom').value,effectiveTo:q('#salaryEffectiveTo').value,note:q('#salaryNote').value.trim()});q('#salaryHistoryUser').value=q('#salaryUser').value;await loadSalaryHistory(q('#salaryUser').value);toast('Salary record added')}catch(ex){toast(ex.message)}};
  if(q('#salaryHistoryUser'))q('#salaryHistoryUser').onchange=function(){loadSalaryHistory(this.value)};

  function formWrap(id,html,onSubmit){q(id).innerHTML='<div class="cardx top-gap">'+html+'</div>';var f=q(id+' form');f.onsubmit=onSubmit}
  if(q('#addGalleryBtn'))q('#addGalleryBtn').onclick=function(){formWrap('#galleryFormWrap','<form class="form-grid"><div class="field"><label>Title</label><input name="title" required></div><div class="field"><label>Category</label><input name="category" value="Project"></div><div class="field full"><label>Gallery image</label><input name="imageFile" type="file" accept="image/jpeg,image/png,image/webp,image/gif" required><small>The image is stored outside the public web root and served through RDI.</small></div><div class="field full"><label>Description</label><textarea name="description"></textarea></div><div class="field"><label>Date</label><input name="date" type="date" value="'+new Date().toISOString().slice(0,10)+'"></div><div class="full"><button class="btnx primary">Upload & Add Item</button></div></form>',async function(e){e.preventDefault();var f=new FormData(e.target),id=RDIStore.id('g'),file=e.target.querySelector('[name="imageFile"]').files[0];try{var up=await rdiUpload(file,'gallery_image','gallery',id),d=RDIStore.get();d.gallery.unshift({id:id,title:f.get('title'),category:f.get('category'),image:up.url,imageFileId:up.id,description:f.get('description'),date:f.get('date')});await rdiPost('api/state.php',d);q('#galleryFormWrap').innerHTML='';await reload();toast('Gallery item uploaded')}catch(ex){toast(ex.message)}})};
  function renderGallery(d){q('#galleryRows').innerHTML=d.gallery.map(function(x){return'<tr><td>'+(x.image?'<img class="thumb" src="'+esc(x.image)+'">':'—')+'</td><td class="table-primary-cell"><b>'+esc(x.title)+'</b><br><small class="table-secondary">'+esc(clip(x.description,90))+'</small></td><td>'+esc(x.category)+'</td><td>'+esc(x.date)+'</td><td><button class="btnx danger small" data-del-gallery="'+x.id+'">Delete</button></td></tr>'}).join('');qa('[data-del-gallery]').forEach(function(b){b.onclick=async function(){if(!confirm('Delete this gallery item and its uploaded image?'))return;var d=RDIStore.get();d.gallery=d.gallery.filter(function(z){return z.id!==b.dataset.delGallery});try{await rdiPost('api/state.php',d);await reload();toast('Gallery item deleted')}catch(ex){toast(ex.message)}}})}
  if(q('#addBlogBtn'))q('#addBlogBtn').onclick=function(){var now=new Date(Date.now()+3600000);formWrap('#blogFormWrap','<form class="form-grid"><div class="field full"><label>Title</label><input name="title" required></div><div class="field full"><label>Excerpt</label><textarea name="excerpt"></textarea></div><div class="field full"><label>Body</label><textarea name="body" required></textarea></div><div class="field"><label>Thumbnail</label><input name="imageFile" type="file" accept="image/jpeg,image/png,image/webp,image/gif" required></div><div class="field"><label>Status</label><select name="status"><option>draft</option><option>scheduled</option><option>published</option></select></div><div class="field"><label>Publish at</label><input name="publishAt" type="datetime-local" value="'+now.toISOString().slice(0,16)+'"></div><div class="full"><button class="btnx primary">Upload & Save Blog</button></div></form>',async function(e){e.preventDefault();var f=new FormData(e.target),title=f.get('title'),id=RDIStore.id('b'),file=e.target.querySelector('[name="imageFile"]').files[0];try{var up=await rdiUpload(file,'blog_thumbnail','blog',id),d=RDIStore.get();d.blogs.unshift({id:id,title:title,slug:title.toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,''),excerpt:f.get('excerpt'),body:f.get('body'),image:up.url,thumbnailFileId:up.id,status:f.get('status'),publishAt:f.get('publishAt'),createdAt:new Date().toISOString()});await rdiPost('api/state.php',d);q('#blogFormWrap').innerHTML='';await reload();toast('Blog saved with protected thumbnail')}catch(ex){toast(ex.message)}})};
  function renderBlogs(d){q('#blogRows').innerHTML=d.blogs.map(function(x){var cls=x.status==='published'?'ok':x.status==='scheduled'?'warn':'blue';return'<tr><td class="table-primary-cell"><b>'+esc(x.title)+'</b><br><small class="table-secondary">'+esc(clip(x.excerpt,100))+'</small></td><td><span class="badge '+cls+'">'+esc(x.status)+'</span></td><td>'+fmt(x.publishAt)+'</td><td>'+fmt(x.createdAt)+'</td><td><button class="btnx danger small" data-del-blog="'+x.id+'">Delete</button></td></tr>'}).join('');qa('[data-del-blog]').forEach(function(b){b.onclick=async function(){if(!confirm('Delete this blog and its uploaded thumbnail?'))return;var d=RDIStore.get();d.blogs=d.blogs.filter(function(z){return z.id!==b.dataset.delBlog});try{await rdiPost('api/state.php',d);await reload();toast('Blog deleted')}catch(ex){toast(ex.message)}}})}

  var phase12NewsItems=[];
  function newsDateInput(v){if(!v)return'';var d=new Date(String(v).replace(' ','T'));if(isNaN(d.getTime()))return'';var z=new Date(d.getTime()-d.getTimezoneOffset()*60000);return z.toISOString().slice(0,16)}
  function newsPad2(v){return String(v).padStart(2,'0')}
  function newsFormat12(v){if(!v)return'—';var d=new Date(String(v).replace(' ','T'));if(isNaN(d.getTime()))return String(v);return d.toLocaleString(undefined,{year:'numeric',month:'short',day:'numeric',hour:'numeric',minute:'2-digit',hour12:true})}
  function newsLocalDateValue(d){var z=new Date(d.getTime()-d.getTimezoneOffset()*60000);return z.toISOString().slice(0,10)}
  function newsScheduleParts(d){var h=d.getHours(),period=h>=12?'PM':'AM',h12=h%12||12;return{date:newsLocalDateValue(d),hour:h12,minute:newsPad2(d.getMinutes()),period:period}}
  function newsScheduleString(date,hour,minute,period){var h=parseInt(hour||'12',10),m=parseInt(minute||'0',10);if(period==='AM'&&h===12)h=0;if(period==='PM'&&h!==12)h+=12;return String(date||'')+' '+newsPad2(h)+':'+newsPad2(m)+':00'}
  function newsScheduleDate(date,hour,minute,period){var raw=newsScheduleString(date,hour,minute,period);var d=new Date(raw.replace(' ','T'));return isNaN(d.getTime())?null:d}
  function openNewsSchedulePicker(id){var x=phase12NewsItems.find(function(n){return n.id===id});if(!x)return;var state=RDIStore.get(),delay=parseInt((state.settings||{}).newsDefaultPublishDelayMinutes||'60',10),base=x.scheduled_publish_at?new Date(String(x.scheduled_publish_at).replace(' ','T')):new Date(Date.now()+Math.max(1,delay)*60000);if(isNaN(base.getTime()))base=new Date(Date.now()+3600000);base.setSeconds(0,0);var rounded=Math.ceil(base.getMinutes()/5)*5;if(rounded>=60){base.setHours(base.getHours()+1);rounded=0}base.setMinutes(rounded);var parts=newsScheduleParts(base),wrap=q('#newsEditWrap'),hours=Array.from({length:12},function(_,i){var v=i+1;return'<option value="'+v+'" '+(v===parts.hour?'selected':'')+'>'+v+'</option>'}).join(''),mins=[];for(var m=0;m<60;m+=5)mins.push('<option value="'+newsPad2(m)+'" '+(newsPad2(m)===parts.minute?'selected':'')+'>'+newsPad2(m)+'</option>');wrap.innerHTML='<div class="cardx top-gap news-schedule-card"><div class="section-heading"><div><h3>Schedule Research News</h3><p>'+esc(clip(x.title||'',140))+'</p></div><button class="btnx small" type="button" data-news-schedule-close>Close</button></div><form id="newsScheduleForm" class="news-schedule-form"><div class="field"><label>Publish date</label><input type="date" name="date" value="'+esc(parts.date)+'" required></div><div class="news-date-shortcuts" aria-label="Quick date values"><button type="button" class="btnx small" data-news-date-offset="0">Today</button><button type="button" class="btnx small" data-news-date-offset="1">Tomorrow</button><button type="button" class="btnx small" data-news-date-offset="2">+2 Days</button><button type="button" class="btnx small" data-news-date-offset="7">+7 Days</button></div><div class="news-time-fields"><div class="field"><label>Hour</label><select name="hour">'+hours+'</select></div><div class="field"><label>Minute</label><select name="minute">'+mins.join('')+'</select></div><div class="field"><label>AM / PM</label><input type="hidden" name="period" value="'+parts.period+'"><div class="news-period-toggle"><button type="button" data-news-period="AM" class="'+(parts.period==='AM'?'is-active':'')+'">AM</button><button type="button" data-news-period="PM" class="'+(parts.period==='PM'?'is-active':'')+'">PM</button></div></div></div><div class="news-time-shortcuts"><span>Quick time</span><button type="button" class="btnx small" data-news-clock="09:00:AM">9:00 AM</button><button type="button" class="btnx small" data-news-clock="12:00:PM">12:00 PM</button><button type="button" class="btnx small" data-news-clock="03:00:PM">3:00 PM</button><button type="button" class="btnx small" data-news-clock="06:00:PM">6:00 PM</button><button type="button" class="btnx small" data-news-clock="09:00:PM">9:00 PM</button></div><div class="news-delay-shortcuts"><span>From now</span><button type="button" class="btnx small" data-news-delay="60">+1 Hour</button><button type="button" class="btnx small" data-news-delay="180">+3 Hours</button><button type="button" class="btnx small" data-news-delay="360">+6 Hours</button><button type="button" class="btnx small" data-news-delay="720">+12 Hours</button><button type="button" class="btnx small" data-news-delay="1440">+24 Hours</button></div><div class="news-schedule-preview" id="newsSchedulePreview"></div><div class="news-schedule-actions"><button class="btnx primary" type="submit">Schedule Publication</button><button class="btnx" type="button" data-news-schedule-cancel>Cancel</button></div></form></div>';var form=q('#newsScheduleForm'),dateEl=form.elements.date,hourEl=form.elements.hour,minuteEl=form.elements.minute,periodEl=form.elements.period,preview=q('#newsSchedulePreview');function setPeriod(v){periodEl.value=v;qa('[data-news-period]').forEach(function(btn){btn.classList.toggle('is-active',btn.dataset.newsPeriod===v)})}function refreshPreview(){var d=newsScheduleDate(dateEl.value,hourEl.value,minuteEl.value,periodEl.value);preview.textContent=d?'Will publish: '+newsFormat12(d.toISOString()):'Choose a valid future date and time.'}function setFromDate(d){var p=newsScheduleParts(d);dateEl.value=p.date;hourEl.value=String(p.hour);minuteEl.value=newsPad2(Math.round(parseInt(p.minute,10)/5)*5%60);setPeriod(p.period);refreshPreview()}q('[data-news-schedule-close]').onclick=function(){wrap.innerHTML=''};q('[data-news-schedule-cancel]').onclick=function(){wrap.innerHTML=''};qa('[data-news-period]').forEach(function(btn){btn.onclick=function(){setPeriod(btn.dataset.newsPeriod);refreshPreview()}});qa('[data-news-date-offset]').forEach(function(btn){btn.onclick=function(){var d=new Date();d.setHours(12,0,0,0);d.setDate(d.getDate()+parseInt(btn.dataset.newsDateOffset||'0',10));dateEl.value=newsLocalDateValue(d);refreshPreview()}});qa('[data-news-clock]').forEach(function(btn){btn.onclick=function(){var p=btn.dataset.newsClock.split(':');hourEl.value=String(parseInt(p[0],10));minuteEl.value=p[1];setPeriod(p[2]);refreshPreview()}});qa('[data-news-delay]').forEach(function(btn){btn.onclick=function(){var d=new Date(Date.now()+parseInt(btn.dataset.newsDelay||'60',10)*60000);d.setSeconds(0,0);var mm=Math.ceil(d.getMinutes()/5)*5;if(mm>=60){d.setHours(d.getHours()+1);mm=0}d.setMinutes(mm);setFromDate(d)}});[dateEl,hourEl,minuteEl].forEach(function(el){el.onchange=refreshPreview});form.onsubmit=async function(e){e.preventDefault();var whenDate=newsScheduleDate(dateEl.value,hourEl.value,minuteEl.value,periodEl.value);if(!whenDate||whenDate.getTime()<=Date.now()+30000){toast('Choose a future publication time.');return}var when=newsScheduleString(dateEl.value,hourEl.value,minuteEl.value,periodEl.value);try{await rdiPost('api/v1/research-news.php',{action:'review',id:id,decision:'approve',publishAt:when});wrap.innerHTML='';await loadResearchNewsQueue();toast('Research news scheduled for '+newsFormat12(whenDate.toISOString()))}catch(ex){toast(ex.message)}};refreshPreview();wrap.scrollIntoView({behavior:'smooth',block:'start'})}
  async function researchNewsGet(params){var qs=new URLSearchParams(params||{}),r=await fetch('api/v1/research-news.php?'+qs.toString(),{credentials:'same-origin',cache:'no-store'});return rdiApiJson(r)}
  function newsStatusBadge(s){var map={pending:'warn',scheduled:'blue',published:'ok',rejected:'danger',duplicate:'danger'};return'<span class="badge '+(map[s]||'blue')+'">'+esc(String(s||'pending').replace(/_/g,' '))+'</span>'}
  function newsScore(v){v=Math.round(Number(v)||0);var cls=v>=70?'ok':v>=40?'warn':'danger';return'<span class="badge '+cls+'">'+v+'/100</span>'}
  function renderNewsStats(stats){var el=q('#newsQueueStats');if(!el)return;stats=stats||{};el.innerHTML=['pending','scheduled','published','duplicate','rejected'].map(function(k){return'<span class="news-stat-pill"><b>'+esc(stats[k]||0)+'</b> '+esc(k)+'</span>'}).join('')}
  function renderNewsRows(){var el=q('#newsRows');if(!el)return;el.innerHTML=phase12NewsItems.length?phase12NewsItems.map(function(x){var ident=x.doi?'DOI '+x.doi:(x.arxiv_id?'arXiv '+x.arxiv_id:'—'),dup=x.duplicate_reason?'<div class="news-duplicate-note">Duplicate: '+esc(x.duplicate_reason)+(x.duplicate_of_title?' · '+esc(x.duplicate_of_title):'')+'</div>':'',ai=Number(x.ai_generated)?'<span class="badge blue">AI summary</span>':'',schedule=x.scheduled_publish_at?newsFormat12(x.scheduled_publish_at):'—';return'<tr><td class="table-primary-cell"><b>'+esc(x.title)+'</b><br><small class="table-secondary">'+esc(clip(x.summary||'',150))+'</small><div class="news-row-meta">'+ai+' <span class="badge">'+esc(x.category||'Research')+'</span></div>'+dup+'</td><td><b>'+esc(String(x.source_type||'manual').toUpperCase())+'</b><br><small>'+esc(ident)+'</small><br><small>'+esc(clip(x.source||'',80))+'</small></td><td>'+newsScore(x.relevance_score)+'</td><td>'+newsStatusBadge(x.review_status)+'</td><td>'+esc(schedule)+'</td><td><div class="news-actions"><button class="btnx primary small" data-news-approve="'+esc(x.id)+'">Approve</button><button class="btnx small" data-news-schedule="'+esc(x.id)+'">Schedule</button><button class="btnx small" data-news-edit="'+esc(x.id)+'">Edit</button><button class="btnx danger small" data-news-reject="'+esc(x.id)+'">Reject</button></div></td></tr>'}).join(''):'<tr><td colspan="6">No research-news items match these filters.</td></tr>';bindNewsActions()}
  async function loadResearchNewsQueue(){if(!q('#newsRows'))return;var params={status:q('#newsStatusFilter')?q('#newsStatusFilter').value:'pending',source:q('#newsSourceFilter')?q('#newsSourceFilter').value:'all',topic:q('#newsTopicFilter')?q('#newsTopicFilter').value:'all',q:q('#newsSearchFilter')?q('#newsSearchFilter').value.trim():''};try{var j=await researchNewsGet(params);phase12NewsItems=j.items||[];renderNewsStats(j.stats||{});var topic=q('#newsTopicFilter');if(topic){var cur=topic.value,topics=[];phase12NewsItems.forEach(function(x){if(x.category&&topics.indexOf(x.category)<0)topics.push(x.category)});topic.innerHTML='<option value="all">All topics</option>'+topics.sort().map(function(x){return'<option value="'+esc(x)+'">'+esc(x)+'</option>'}).join('');if(Array.from(topic.options).some(function(o){return o.value===cur}))topic.value=cur;}renderNewsRows()}catch(ex){q('#newsRows').innerHTML='<tr><td colspan="6">'+esc(ex.message)+'</td></tr>'}}
  function openNewsEditor(id){var x=phase12NewsItems.find(function(n){return n.id===id});if(!x)return;var wrap=q('#newsEditWrap');wrap.innerHTML='<div class="cardx top-gap"><div class="section-heading"><div><h3>Edit Research News</h3><p>Review source metadata and edit the public-facing title, summary and topic before approval.</p></div><button class="btnx small" type="button" data-news-editor-close>Close</button></div><form id="newsEditForm" class="form-grid"><div class="field full"><label>Title</label><input name="title" required value="'+esc(x.title||'')+'"></div><div class="field full"><label>Summary</label><textarea name="summary">'+esc(x.summary||'')+'</textarea></div><div class="field"><label>Topic / category</label><input name="category" value="'+esc(x.category||'')+'"></div><div class="field"><label>Source label</label><input name="source" value="'+esc(x.source||'')+'"></div><div class="field full"><label>Source URL</label><input name="url" type="url" value="'+esc(x.url||'')+'"></div><div class="field"><label>DOI</label><input name="doi" value="'+esc(x.doi||'')+'"></div><div class="field"><label>arXiv ID</label><input name="arxivId" value="'+esc(x.arxiv_id||'')+'"></div><div class="full"><button class="btnx primary">Save Changes</button></div></form></div>';q('[data-news-editor-close]').onclick=function(){wrap.innerHTML=''};q('#newsEditForm').onsubmit=async function(e){e.preventDefault();var f=new FormData(e.target);try{await rdiPost('api/v1/research-news.php',{action:'edit',id:id,title:f.get('title'),summary:f.get('summary'),category:f.get('category'),source:f.get('source'),url:f.get('url'),doi:f.get('doi'),arxivId:f.get('arxivId')});wrap.innerHTML='';await loadResearchNewsQueue();await reload();toast('Research news updated')}catch(ex){toast(ex.message)}}}
  function bindNewsActions(){qa('[data-news-approve]').forEach(function(b){b.onclick=async function(){if(!confirm('Approve and publish this research-news item now?'))return;try{await rdiPost('api/v1/research-news.php',{action:'review',id:b.dataset.newsApprove,decision:'approve'});await loadResearchNewsQueue();await reload();toast('Research news published')}catch(ex){toast(ex.message)}}});qa('[data-news-schedule]').forEach(function(b){b.onclick=function(){openNewsSchedulePicker(b.dataset.newsSchedule)}});qa('[data-news-edit]').forEach(function(b){b.onclick=function(){openNewsEditor(b.dataset.newsEdit)}});qa('[data-news-reject]').forEach(function(b){b.onclick=async function(){var reason=prompt('Reason for rejection (optional):','');if(reason===null)return;try{await rdiPost('api/v1/research-news.php',{action:'review',id:b.dataset.newsReject,decision:'reject',reason:reason});await loadResearchNewsQueue();toast('Research news rejected')}catch(ex){toast(ex.message)}}})}
  if(q('#applyNewsFiltersBtn'))q('#applyNewsFiltersBtn').onclick=loadResearchNewsQueue;
  if(q('#diagnoseNewsBtn'))q('#diagnoseNewsBtn').onclick=async function(){var btn=q('#diagnoseNewsBtn'),notice=q('#researchNewsNotice'),old=btn.textContent;btn.disabled=true;btn.textContent='Testing…';try{var j=await researchNewsGet({diagnostics:'1'}),d=j.diagnostics||{},parts=['PHP '+(d.phpVersion||'?'),'DB: '+(d.database||'?'),'cURL: '+(d.curl?'ON':'OFF'),'arXiv: '+(d.arxiv||'?'),'Crossref: '+(d.crossref||'?')];if(d.arxiv==='error'&&d.arxivError)parts.push('arXiv detail: '+clip(d.arxivError,220));if(d.crossref==='error'&&d.crossrefError)parts.push('Crossref detail: '+clip(d.crossrefError,220));notice.textContent=parts.join(' | ')}catch(e){notice.textContent='Diagnostics failed: '+e.message}finally{btn.disabled=false;btn.textContent=old}};
  if(q('#generateNewsBtn'))q('#generateNewsBtn').onclick=async function(){var btn=q('#generateNewsBtn'),notice=q('#researchNewsNotice'),old=btn.textContent;btn.disabled=true;btn.textContent='Scanning…';try{var j=await rdiPost('api/v1/research-news.php',{action:'run'});notice.textContent=j.message||'Research scan completed.';await loadResearchNewsQueue();await reload();toast(notice.textContent)}catch(e){notice.textContent='Research scan failed: '+e.message;toast(e.message)}finally{btn.disabled=false;btn.textContent=old}};
  function renderNews(d){loadResearchNewsQueue()}
  if(q('#addSectionBtn'))q('#addSectionBtn').onclick=function(){formWrap('#sectionFormWrap','<form class="form-grid"><div class="field"><label>Section type</label><select name="type"><option>banner</option><option>image</option><option>video</option><option>carousel</option><option>text</option></select></div><div class="field"><label>Title</label><input name="title" required></div><div class="field full"><label>Description</label><textarea name="description"></textarea></div><div class="field full"><label>Media upload</label><input name="mediaFiles" type="file" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm" multiple><small>Use one MP4/WebM for video; one image for banner/image; multiple images for carousel. Text sections need no media.</small></div><div class="field"><label>Button text</label><input name="buttonText"></div><div class="field"><label>Button link</label><input name="buttonLink"></div><label class="switch full"><input type="checkbox" name="enabled" checked> Enabled</label><div class="full"><button class="btnx primary">Upload & Add Section</button></div></form>',async function(e){e.preventDefault();var f=new FormData(e.target),type=String(f.get('type')||'banner'),id=RDIStore.id('s'),files=Array.from(e.target.querySelector('[name="mediaFiles"]').files||[]);try{if(type!=='text'&&!files.length)throw new Error('Choose media for this section.');if(type==='video'&&files.length!==1)throw new Error('Video sections require exactly one video file.');if(type!=='carousel'&&type!=='text'&&files.length>1)throw new Error('This section type accepts one media file.');var uploads=[];for(var i=0;i<files.length;i++)uploads.push(await rdiUpload(files[i],type==='video'?'home_media_video':'home_media_image','home_section',id));var d=RDIStore.get();d.homeSections.push({id:id,type:type,title:f.get('title'),description:f.get('description'),media:uploads.map(function(x){return x.url}).join(','),mediaFileIds:uploads.map(function(x){return x.id}),buttonText:f.get('buttonText'),buttonLink:f.get('buttonLink'),enabled:!!f.get('enabled')});await rdiPost('api/state.php',d);q('#sectionFormWrap').innerHTML='';await reload();toast('Homepage section added')}catch(ex){toast(ex.message)}})};
  function renderSections(d){q('#sectionRows').innerHTML=d.homeSections.map(function(x){var count=(x.mediaFileIds||[]).length;return'<tr><td><span class="badge blue">'+esc(x.type)+'</span></td><td class="table-primary-cell"><b>'+esc(x.title)+'</b><br><small class="table-secondary">'+esc(clip(x.description,95))+'</small></td><td class="table-media-cell">'+(count?count+' protected file'+(count>1?'s':''):esc(x.media||'—').slice(0,55))+'</td><td>'+(x.enabled?'Yes':'No')+'</td><td><button class="btnx small" data-toggle-section="'+x.id+'">Toggle</button> <button class="btnx danger small" data-del-section="'+x.id+'">Delete</button></td></tr>'}).join('');qa('[data-toggle-section]').forEach(function(b){b.onclick=async function(){var d=RDIStore.get(),z=d.homeSections.find(function(k){return k.id===b.dataset.toggleSection});if(z)z.enabled=!z.enabled;try{await rdiPost('api/state.php',d);await reload()}catch(ex){toast(ex.message)}}});qa('[data-del-section]').forEach(function(b){b.onclick=async function(){if(!confirm('Delete this section and its uploaded media?'))return;var d=RDIStore.get();d.homeSections=d.homeSections.filter(function(z){return z.id!==b.dataset.delSection});try{await rdiPost('api/state.php',d);await reload();toast('Section deleted')}catch(ex){toast(ex.message)}}})}
  function renderMessages(d){q('#messageCount').textContent=d.messages.length+' messages';q('#messageRows').innerHTML=d.messages.length?d.messages.map(function(x){return'<tr><td><b>'+esc(x.name)+'</b><br>'+esc(x.email)+'</td><td>'+esc(x.subject)+'</td><td>'+esc(x.message).slice(0,110)+'</td><td>'+statusBadge(x.emailStatus||'stored')+'</td><td>'+fmt(x.createdAt)+'</td><td><button class="btnx danger small" data-del-message="'+x.id+'">Delete</button></td></tr>'}).join(''):'<tr><td colspan="6">No messages yet.</td></tr>';qa('[data-del-message]').forEach(function(b){b.onclick=function(){rdiPost('api/message.php',{id:b.dataset.delMessage,action:'delete'}).then(reload).catch(function(e){toast(e.message)})}})}
  function renderSettings(d){var x=d.settings||{};q('#contactEmail').value=x.contactEmail||'';q('#contactEndpoint').value=x.contactEndpoint||'';q('#rdiEmailFormat').value=x.rdiEmailFormat||'username.rdi@gmail.com';q('#rdiEmailDomain').value=x.rdiEmailDomain||'gmail.com';q('#passwordResetMinutes').value=x.passwordResetMinutes||'30';q('#newsCategories').value=x.newsCategories||'cs.AI,cs.LG,cs.CV,cs.CL,cs.RO';q('#newsSources').value=x.newsSources||'arxiv,crossref';q('#newsTopics').value=x.newsTopics||'Artificial Intelligence,Machine Learning,Computer Vision,Natural Language Processing,Robotics,Cybersecurity';q('#newsTitleSimilarityThreshold').value=x.newsTitleSimilarityThreshold||'88';q('#newsMinimumRelevanceScore').value=x.newsMinimumRelevanceScore||'25';q('#newsDefaultPublishDelayMinutes').value=x.newsDefaultPublishDelayMinutes||'0';q('#newsAutomationIntervalHours').value=x.newsAutomationIntervalHours||'6';q('#newsMaxItems').value=x.newsMaxItems||'5'}
  if(q('#settingsForm'))q('#settingsForm').onsubmit=async function(e){e.preventDefault();try{await api('api/v1/system-config.php',{contactEmail:q('#contactEmail').value.trim(),contactEndpoint:q('#contactEndpoint').value.trim(),rdiEmailFormat:q('#rdiEmailFormat').value.trim(),rdiEmailDomain:q('#rdiEmailDomain').value.trim(),passwordResetMinutes:Math.max(10,Math.min(120,parseInt(q('#passwordResetMinutes').value||'30',10))),newsCategories:q('#newsCategories').value.trim()||'cs.AI,cs.LG,cs.CV,cs.CL,cs.RO',newsSources:q('#newsSources').value,newsTopics:q('#newsTopics').value.trim(),newsTitleSimilarityThreshold:Math.max(70,Math.min(100,parseFloat(q('#newsTitleSimilarityThreshold').value||'88'))),newsMinimumRelevanceScore:Math.max(0,Math.min(100,parseFloat(q('#newsMinimumRelevanceScore').value||'25'))),newsDefaultPublishDelayMinutes:Math.max(0,Math.min(10080,parseInt(q('#newsDefaultPublishDelayMinutes').value||'0',10))),newsAutomationIntervalHours:Math.max(1,Math.min(168,parseInt(q('#newsAutomationIntervalHours').value||'6',10))),newsMaxItems:Math.max(1,Math.min(20,parseInt(q('#newsMaxItems').value||'5',10)))});await reload();renderAll();toast('System configuration saved')}catch(ex){toast(ex.message)}};

  renderAll();
})();

/* ===== Phase 1: Notification center ===== */
(function(){'use strict';
  if((location.hash||'').split('?')[0]!=='#admin'||!document.querySelector('#notificationBell'))return;
  var session=RDIStore.session();if(!session)return;
  var bell=document.getElementById('notificationBell'),drop=document.getElementById('notificationDropdown'),recent=document.getElementById('notificationRecentList'),badge=document.getElementById('notificationUnreadBadge'),navCount=document.getElementById('notificationNavCount'),pageList=document.getElementById('notificationPageList'),statusFilter=document.getElementById('notificationStatusFilter'),typeFilter=document.getElementById('notificationTypeFilter');
  function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]})}
  function when(v){if(!v)return'';var d=new Date(String(v).replace(' ','T'));if(isNaN(d.getTime()))return String(v);var diff=Math.floor((Date.now()-d.getTime())/1000);if(diff<60)return'just now';if(diff<3600)return Math.floor(diff/60)+'m ago';if(diff<86400)return Math.floor(diff/3600)+'h ago';if(diff<604800)return Math.floor(diff/86400)+'d ago';return d.toLocaleDateString()}
  function icon(type){var m={task_assigned:'✓',deadline_approaching:'⏱',hr_approved:'HR',hr_rejected:'HR',hr_document_requested:'HR',hr_leave_requested:'L',hr_leave_approved:'L',hr_leave_rejected:'L',member_id_created:'ID',account_status:'●',project_assignment:'P',research_update:'R',mention:'@'};return m[type]||'•'}
  async function getNotifications(opts){opts=opts||{};var qs=new URLSearchParams();qs.set('limit',String(opts.limit||30));if(opts.status)qs.set('status',opts.status);if(opts.type)qs.set('type',opts.type);var r=await fetch('api/v1/notifications.php?'+qs.toString(),{credentials:'same-origin',cache:'no-store'});return rdiApiJson(r)}
  async function action(payload){return rdiPost('api/v1/notifications.php',payload)}
  function updateCount(n){n=parseInt(n||0,10);badge.textContent=n>99?'99+':String(n);badge.hidden=n<1;navCount.textContent=n>99?'99+':String(n);navCount.hidden=n<1;bell.setAttribute('aria-label',n?('Notifications, '+n+' unread'):'Notifications')}
  function recentHtml(items){if(!items.length)return'<div class="notification-empty">No notifications yet.</div>';return items.map(function(n){return'<a class="notification-item '+(!Number(n.is_read)?'is-unread':'')+'" href="'+esc(n.link||'#admin?tab=notifications')+'" data-notification-open="'+esc(n.id)+'"><span class="notification-item__dot"></span><span class="notification-item__body"><b>'+esc(n.title)+'</b><p>'+esc(n.message)+'</p><time>'+esc(when(n.created_at))+'</time></span></a>'}).join('')}
  function pageHtml(items){if(!items.length)return'<div class="notification-empty cardx">No notifications match these filters.</div>';return items.map(function(n){var unread=!Number(n.is_read);return'<article class="notification-row '+(unread?'is-unread':'')+'"><div class="notification-row__main"><span class="notification-type-icon">'+esc(icon(n.type))+'</span><div><h3>'+esc(n.title)+'</h3><p>'+esc(n.message)+'</p><div class="notification-row__meta"><span class="badge blue">'+esc(String(n.type||'notification').replace(/_/g,' '))+'</span><small>'+esc(when(n.created_at))+'</small></div></div></div><div class="notification-row__actions">'+(unread?'<button class="btnx small" data-notification-read="'+esc(n.id)+'">Mark read</button>':'<span class="badge ok">Read</span>')+(n.link?'<a class="btnx small" data-notification-link="'+esc(n.id)+'" href="'+esc(n.link)+'">Open</a>':'')+'</div></article>'}).join('')}
  async function loadRecent(){try{var j=await getNotifications({limit:8,status:'all'});updateCount(j.unreadCount);recent.innerHTML=recentHtml(j.items||[]);bindRecent()}catch(e){recent.innerHTML='<div class="notification-empty">'+esc(e.message)+'</div>'}}
  async function loadPage(){if(!pageList)return;pageList.innerHTML='<div class="notification-empty">Loading…</div>';try{var j=await getNotifications({limit:100,status:statusFilter?statusFilter.value:'all',type:typeFilter?typeFilter.value:''});updateCount(j.unreadCount);pageList.innerHTML=pageHtml(j.items||[]);bindPage()}catch(e){pageList.innerHTML='<div class="notification-empty cardx">'+esc(e.message)+'</div>'}}
  function bindRecent(){Array.from(recent.querySelectorAll('[data-notification-open]')).forEach(function(a){a.onclick=async function(e){e.preventDefault();var href=a.getAttribute('href')||'#admin?tab=notifications';try{await action({action:'mark_read',id:a.dataset.notificationOpen})}catch(x){}location.hash=href.replace(/^#/,'');}})}
  function bindPage(){Array.from(pageList.querySelectorAll('[data-notification-read]')).forEach(function(b){b.onclick=async function(){try{await action({action:'mark_read',id:b.dataset.notificationRead});await loadPage();await loadRecent()}catch(e){alert(e.message)}}});Array.from(pageList.querySelectorAll('[data-notification-link]')).forEach(function(a){a.onclick=async function(e){e.preventDefault();var href=a.getAttribute('href');try{await action({action:'mark_read',id:a.dataset.notificationLink})}catch(x){}location.hash=href.replace(/^#/,'')}})}
  async function markAll(){try{await action({action:'mark_all_read'});await loadRecent();await loadPage()}catch(e){alert(e.message)}}
  bell.onclick=function(e){e.stopPropagation();var show=drop.hidden;drop.hidden=!show;bell.setAttribute('aria-expanded',show?'true':'false');if(show)loadRecent()};
  document.addEventListener('click',function(e){if(!drop.hidden&&!drop.contains(e.target)&&e.target!==bell){drop.hidden=true;bell.setAttribute('aria-expanded','false')}});
  var topAll=document.getElementById('notificationMarkAllTop'),pageAll=document.getElementById('notificationMarkAllBtn'),refresh=document.getElementById('notificationRefreshBtn'),viewAll=document.getElementById('notificationViewAll');
  var navBtn=document.querySelector('#adminNav [data-tab="notifications"]');if(navBtn)navBtn.addEventListener('click',loadPage);if(topAll)topAll.onclick=markAll;if(pageAll)pageAll.onclick=markAll;if(refresh)refresh.onclick=function(){loadPage();loadRecent()};if(viewAll)viewAll.onclick=function(){drop.hidden=true;var b=document.querySelector('#adminNav [data-tab="notifications"]');if(b)b.click()};if(statusFilter)statusFilter.onchange=loadPage;if(typeFilter)typeFilter.onchange=loadPage;
  window.RDI_REFRESH_NOTIFICATIONS=function(){loadRecent();if(document.querySelector('#notifications.active'))loadPage()};loadRecent();if(document.querySelector('#notifications.active'))loadPage();setInterval(loadRecent,60000);
})();

/* ===== Live research-news automatic trigger ===== */
(function(){
  var ss=RDIStore.session();if(!ss||!(rdiCanonicalRole(ss.role)==='super_admin'||(ss.permissions||[]).indexOf('manage_research_news')!==-1))return;
  setTimeout(async function(){try{var j=await rdiResearchRequest('auto');if(j.ran){await RDIStore.reload();if(window.RDI_RENDER_PUBLIC_NEWS)window.RDI_RENDER_PUBLIC_NEWS();if(window.RDI_RENDER_ADMIN)window.RDI_RENDER_ADMIN();}}catch(e){console.warn('Research news auto-run:',e.message)}},1200);
})();

/* ===== Single-page view router ===== */
(function(){
  var views=['home','gallery','blog','research-news','researcher','signup','forgot','reset','verify','login','admin'];
  var homeSections=['about','services','opportunities','workflow','experts','contact','contact-form'];
  function setPublicActive(target){
    document.querySelectorAll('.nav__link[href^="#"]').forEach(function(link){
      var href=(link.getAttribute('href')||'').slice(1);
      link.classList.toggle('is-active',href===target||(target==='home'&&href==='home'));
    });
  }
  function route(){
    var raw=(location.hash||'#home').slice(1),target=raw.split('?')[0]||'home';
    var isSection=homeSections.indexOf(target)!==-1;
    var name=views.indexOf(target)!==-1?target:(isSection?'home':'home');
    if(name==='admin'&&!RDIStore.session()){location.hash='login';return;}
    document.querySelectorAll('.app-view').forEach(function(v){v.hidden=v.getAttribute('data-view')!==name});
    document.body.classList.toggle('admin-body',['admin','login','signup','forgot','reset','verify'].indexOf(name)!==-1);
    document.documentElement.classList.remove('rdi-prepaint-routing');
    document.documentElement.removeAttribute('data-rdi-prepaint-route');
    var titles={home:'RDI Innovators | Making Ideas Matter',gallery:'RDI Gallery',blog:'RDI Blog','research-news':'RDI Research News',researcher:'RDI Researcher Profile',signup:'RDI Member Sign Up',forgot:'RDI Password Recovery',reset:'RDI Reset Password',verify:'RDI Verify Email',login:'RDI Login',admin:'RDI Member Portal'};
    document.title=titles[name]||'RDI Innovators';
    setPublicActive(isSection?target:name);
    window.requestAnimationFrame(function(){
      if(isSection){var el=document.getElementById(target);if(el)el.scrollIntoView({behavior:'smooth',block:'start'});}
      else if(name!=='admin'||target!=='admin'){window.scrollTo({top:0,left:0,behavior:'auto'});}
    });
  }
  window.addEventListener('hashchange',route);
  route();
})();

/* ===== Phase 2: Project Management ===== */
(function(){'use strict';
  if((location.hash||'').split('?')[0]!=='#admin'||!document.getElementById('projects'))return;
  var session=RDIStore.session();if(!session)return;
  function can(p){return rdiCanonicalRole(session.role)==='super_admin'||(session.permissions||[]).indexOf(p)!==-1}
  if(!can('view_projects')&&!can('manage_projects'))return;
  var listEl=document.getElementById('projectList'),detailEl=document.getElementById('projectDetail'),searchEl=document.getElementById('projectSearch'),statusEl=document.getElementById('projectStatusFilter'),formWrap=document.getElementById('projectFormWrap');
  var projects=[],availableUsers=[],currentProject=null,currentUsers=[],detailTab='overview';
  function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]})}
  function mentionHint(){return'<small class="mention-hint">Mention a teammate with <code>@RDI-RES-2026-0001</code> or <code>@[Full Name]</code>. Only teammates who can access this item are notified.</small>'}
  function fmtDate(v){if(!v)return'—';var d=new Date(v.length===10?v+'T00:00:00':v);return isNaN(d.getTime())?v:d.toLocaleDateString()}
  function fmtDateTime(v){if(!v)return'—';var d=new Date(String(v).replace(' ','T'));return isNaN(d.getTime())?v:d.toLocaleString()}
  function statusClass(v){return v==='Active'?'ok':v==='Completed'?'blue':v==='Cancelled'?'danger':'warn'}
  function projectApiGet(id){var url='api/v1/projects.php'+(id?'?id='+encodeURIComponent(id):'');return fetch(url,{credentials:'same-origin',cache:'no-store'}).then(rdiApiJson)}
  function post(payload){return rdiPost('api/v1/projects.php',payload)}
  function toast(t){var el=document.getElementById('toast');if(!el)return;el.textContent=t;el.classList.add('show');setTimeout(function(){el.classList.remove('show')},2300)}
  function parseHashProject(){try{return new URLSearchParams((location.hash.split('?')[1]||'')).get('project')||''}catch(e){return''}}
  async function loadProjects(openId){
    listEl.innerHTML='<div class="notification-empty">Loading projects…</div>';
    try{var j=await projectApiGet();projects=j.projects||[];availableUsers=j.availableUsers||[];renderList();var id=openId||parseHashProject();if(id&&projects.some(function(p){return p.id===id}))await openProject(id);else if(currentProject&&projects.some(function(p){return p.id===currentProject.id}))await openProject(currentProject.id);else if(projects.length)await openProject(projects[0].id);else detailEl.innerHTML='<div class="empty-state cardx">No projects are available to your account.</div>';}
    catch(e){listEl.innerHTML='<div class="notification-empty">'+esc(e.message)+'</div>';detailEl.innerHTML='<div class="empty-state cardx">Project workspace could not be loaded.</div>';}
  }
  function renderList(){var q=(searchEl.value||'').trim().toLowerCase(),st=statusEl.value||'',items=projects.filter(function(p){return(!q||(p.name+' '+(p.description||'')+' '+(p.leader_name||'')).toLowerCase().indexOf(q)!==-1)&&(!st||p.status===st)});listEl.innerHTML=items.length?items.map(function(p){var active=currentProject&&currentProject.id===p.id?' is-active':'';return'<button class="project-list-item'+active+'" type="button" data-project-open="'+esc(p.id)+'"><span class="project-list-item__top"><b>'+esc(p.name)+'</b><span class="badge '+statusClass(p.status)+'">'+esc(p.status)+'</span></span><small>'+esc(p.leader_name||'No leader')+'</small><span class="project-list-item__meta"><span>'+esc(p.member_count||0)+' members</span><span>'+esc(p.task_count||0)+' tasks</span></span></button>'}).join(''):'<div class="notification-empty">No projects match the filters.</div>';Array.from(listEl.querySelectorAll('[data-project-open]')).forEach(function(b){b.onclick=function(){openProject(b.dataset.projectOpen)}})}
  async function openProject(id){detailEl.innerHTML='<div class="notification-empty cardx">Loading project…</div>';try{var j=await projectApiGet(id);currentProject=j.project;currentUsers=j.availableUsers||[];renderList();renderDetail();}catch(e){detailEl.innerHTML='<div class="empty-state cardx">'+esc(e.message)+'</div>';}}
  function tabButton(key,label){return'<button type="button" class="project-tab '+(detailTab===key?'is-active':'')+'" data-project-tab="'+key+'">'+label+'</button>'}
  function renderDetail(){var p=currentProject;if(!p)return;var manage=!!p.canManage;detailEl.innerHTML='<div class="project-detail-head"><div><div class="project-detail-title"><h2>'+esc(p.name)+'</h2><span class="badge '+statusClass(p.status)+'">'+esc(p.status)+'</span></div><p>'+esc(p.description||'No description yet.')+'</p></div>'+(manage?'<button class="btnx small" type="button" data-project-edit>Edit Project</button>':'')+'</div><div class="project-tabs" role="tablist">'+tabButton('overview','Overview')+tabButton('tasks','Tasks')+tabButton('files','Files')+tabButton('papers','Papers')+tabButton('members','Members')+tabButton('discussion','Discussion')+tabButton('activity','Activity')+'</div><div class="project-tab-content">'+tabContent(p,manage)+'</div>';bindDetailActions();}
  function tabContent(p,manage){
    if(detailTab==='overview')return overviewHtml(p);
    if(detailTab==='tasks')return tasksHtml(p);
    if(detailTab==='files')return filesHtml(p,manage);
    if(detailTab==='papers')return papersHtml(p,manage);
    if(detailTab==='members')return membersHtml(p,manage);
    if(detailTab==='discussion')return discussionHtml(p);
    return activityHtml(p);
  }
  function overviewHtml(p){return'<div class="project-overview-grid"><div class="cardx project-metric"><small>Leader</small><strong>'+esc(p.leader_name||'Unassigned')+'</strong></div><div class="cardx project-metric"><small>Timeline</small><strong>'+esc(fmtDate(p.start_date))+' → '+esc(fmtDate(p.end_date))+'</strong></div><div class="cardx project-metric"><small>Members</small><strong>'+esc((p.members||[]).length)+'</strong></div><div class="cardx project-metric"><small>Related tasks</small><strong>'+esc((p.tasks||[]).length)+'</strong></div></div><div class="cardx top-gap"><h3>Project Description</h3><p class="project-description">'+esc(p.description||'No project description has been added.')+'</p><div class="project-meta-line"><span>Started: <b>'+esc(fmtDate(p.start_date))+'</b></span><span>Target end: <b>'+esc(fmtDate(p.end_date))+'</b></span><span>Last updated: <b>'+esc(fmtDateTime(p.updated_at))+'</b></span></div></div>'}
  function tasksHtml(p){var rows=(p.tasks||[]);return'<div class="toolbar compact"><div><h3>Related Tasks</h3><p class="pill">Tasks linked to this project</p></div><button class="btnx small" type="button" data-open-task-board>Open Task Board</button></div><div class="project-task-grid">'+(rows.length?rows.map(function(t){return'<article class="cardx project-task"><div><span class="badge '+(t.priority==='High'?'danger':t.priority==='Low'?'blue':'warn')+'">'+esc(t.priority)+'</span><span class="badge blue">'+esc(t.status)+'</span></div><h4>'+esc(t.title)+'</h4><small>'+esc(t.assignee||'Unassigned')+' · Due '+esc(fmtDate(t.due_date))+' · '+esc(t.completion_percentage||0)+'%</small></article>'}).join(''):'<div class="empty-state cardx">No tasks are linked to this project yet.</div>')+'</div>'}
  function filesHtml(p,manage){var rows=p.files||[];return (manage?'<details class="cardx project-add-box"><summary>Upload project file</summary><form id="projectFileForm" class="form-grid"><div class="field"><label>Display name (optional)</label><input name="fileName" maxlength="255" placeholder="Defaults to uploaded filename"></div><div class="field"><label>File</label><input name="file" type="file" required></div><div class="field full"><label>Description</label><textarea name="description"></textarea></div><div class="full"><button class="btnx primary">Upload File</button></div></form></details>':'')+'<div class="resource-list">'+(rows.length?rows.map(function(f){return'<article class="cardx resource-row"><div><b>'+esc(f.file_name)+'</b><p>'+esc(f.description||'No description')+'</p><small>Added by '+esc(f.added_by_name||'RDI member')+' · '+esc(fmtDateTime(f.created_at))+'</small></div><div>'+(f.file_url?'<a class="btnx small" href="'+esc(f.file_url)+'" target="_blank" rel="noopener">Download</a>':'')+(manage?' <button class="btnx danger small" type="button" data-project-file-delete="'+esc(f.id)+'">Remove</button>':'')+'</div></article>'}).join(''):'<div class="empty-state cardx">No project files have been uploaded.</div>')+'</div>'}
  function papersHtml(p,manage){var rows=p.papers||[];return (manage?'<details class="cardx project-add-box"><summary>Upload research paper PDF</summary><form id="projectPaperForm" class="form-grid"><div class="field full"><label>Paper title</label><input name="title" required></div><div class="field"><label>Authors</label><input name="authors"></div><div class="field"><label>Venue</label><input name="venue"></div><div class="field"><label>DOI</label><input name="doi"></div><div class="field"><label>PDF</label><input name="pdf" type="file" accept="application/pdf" required></div><div class="field full"><label>Notes</label><textarea name="notes"></textarea></div><div class="full"><button class="btnx primary">Upload Paper</button></div></form></details>':'')+'<div class="resource-list">'+(rows.length?rows.map(function(x){return'<article class="cardx resource-row"><div><b>'+esc(x.title)+'</b><p>'+esc(x.authors||'')+(x.venue?' · '+esc(x.venue):'')+'</p><small>'+(x.doi?'DOI: '+esc(x.doi)+' · ':'')+'Added '+esc(fmtDateTime(x.created_at))+'</small></div><div>'+(x.paper_url?'<a class="btnx small" href="'+esc(x.paper_url)+'" target="_blank" rel="noopener">PDF</a>':'')+(manage?' <button class="btnx danger small" type="button" data-project-paper-delete="'+esc(x.id)+'">Remove</button>':'')+'</div></article>'}).join(''):'<div class="empty-state cardx">No research papers have been uploaded.</div>')+'</div>'}
  function membersHtml(p,manage){var members=p.members||[];var existing={};members.forEach(function(m){existing[m.user_id]=1});var choices=currentUsers.filter(function(u){return !existing[u.id]});return (manage&&choices.length?'<div class="cardx"><form id="projectMemberForm" class="project-member-form"><select name="userId" required>'+choices.map(function(u){return'<option value="'+esc(u.id)+'">'+esc(u.name)+' · '+esc(u.rdi_member_id||u.email)+'</option>'}).join('')+'</select><input name="membershipRole" value="Member" placeholder="Membership role"><button class="btnx primary">Add Member</button></form></div>':'')+'<div class="member-grid top-gap">'+(members.length?members.map(function(m){var isLeader=p.leader_user_id===m.user_id;return'<article class="cardx member-card"><div class="member-avatar">'+esc((m.name||'?').slice(0,1).toUpperCase())+'</div><div><b>'+esc(m.name)+'</b><small>'+esc(m.rdi_member_id||'')+' · '+esc(m.email)+'</small><span class="badge blue">'+esc(isLeader?'Project Lead':m.membership_role)+'</span></div>'+(manage&&!isLeader?'<button class="btnx danger small" type="button" data-project-member-remove="'+esc(m.user_id)+'">Remove</button>':'')+'</article>'}).join(''):'<div class="empty-state cardx">No project members yet.</div>')+'</div>'}
  function discussionHtml(p){var comments=p.comments||[],byParent={};comments.forEach(function(c){var k=c.parent_id||'root';(byParent[k]||(byParent[k]=[])).push(c)});function nodes(parent,depth){return(byParent[parent]||[]).map(function(c){return'<article class="project-comment" style="--comment-depth:'+Math.min(depth,4)+'"><div class="project-comment__head"><b>'+esc(c.name)+'</b><small>'+esc(fmtDateTime(c.created_at))+'</small></div><p>'+esc(c.message)+'</p>'+(p.canComment?'<button class="link-button" type="button" data-project-reply="'+esc(c.id)+'">Reply</button>':'')+nodes(c.id,depth+1)+'</article>'}).join('')}return (p.canComment?'<form id="projectCommentForm" class="cardx project-comment-form"><textarea name="message" required maxlength="5000" placeholder="Write a project discussion comment or @mention…"></textarea>'+mentionHint()+'<button class="btnx primary">Post Comment</button></form>':'')+'<div class="project-comments">'+(comments.length?nodes('root',0):'<div class="empty-state cardx">No discussion yet. Start the project thread.</div>')+'</div>'}
  function activityHtml(p){var rows=p.activity||[];return'<div class="project-timeline">'+(rows.length?rows.map(function(a){return'<div class="project-timeline-item"><span></span><div><b>'+esc(a.actor_name||'System')+'</b> <strong>'+esc(String(a.action||'').replace(/_/g,' '))+'</strong><p>'+esc(a.details||'')+'</p><small>'+esc(fmtDateTime(a.created_at))+'</small></div></div>'}).join(''):'<div class="empty-state cardx">No project activity recorded yet.</div>')+'</div>'}
  function projectFormHtml(p){p=p||{};var users=availableUsers.length?availableUsers:currentUsers;return'<div class="cardx top-gap"><h3>'+(p.id?'Edit Project':'Create Project')+'</h3><form id="projectEditorForm" class="form-grid"><div class="field full"><label>Name</label><input name="name" required value="'+esc(p.name||'')+'"></div><div class="field full"><label>Description</label><textarea name="description">'+esc(p.description||'')+'</textarea></div><div class="field"><label>Leader</label><select name="leaderUserId"><option value="">Unassigned</option>'+users.map(function(u){return'<option value="'+esc(u.id)+'" '+(u.id===p.leader_user_id?'selected':'')+'>'+esc(u.name)+' · '+esc(u.rdi_member_id||u.email)+'</option>'}).join('')+'</select></div><div class="field"><label>Status</label><select name="status">'+['Planned','Active','On Hold','Completed','Cancelled'].map(function(st){return'<option '+((p.status||'Active')===st?'selected':'')+'>'+st+'</option>'}).join('')+'</select></div><div class="field"><label>Start date</label><input type="date" name="startDate" value="'+esc(p.start_date||'')+'"></div><div class="field"><label>End date</label><input type="date" name="endDate" value="'+esc(p.end_date||'')+'"></div><div class="full"><button class="btnx primary">'+(p.id?'Save Project':'Create Project')+'</button> <button class="btnx" type="button" data-project-form-cancel>Cancel</button></div></form></div>'}
  function openEditor(p){formWrap.innerHTML=projectFormHtml(p);var f=document.getElementById('projectEditorForm');f.onsubmit=async function(e){e.preventDefault();var fd=new FormData(f),payload={action:p&&p.id?'update':'create',name:fd.get('name'),description:fd.get('description'),leaderUserId:fd.get('leaderUserId'),status:fd.get('status'),startDate:fd.get('startDate'),endDate:fd.get('endDate')};if(p&&p.id)payload.projectId=p.id;try{var j=await post(payload);formWrap.innerHTML='';await loadProjects(j.project&&j.project.id?j.project.id:(p?p.id:''));toast(p&&p.id?'Project updated':'Project created')}catch(ex){toast(ex.message)}};var cancel=formWrap.querySelector('[data-project-form-cancel]');if(cancel)cancel.onclick=function(){formWrap.innerHTML=''};}
  function bindDetailActions(){
    Array.from(detailEl.querySelectorAll('[data-project-tab]')).forEach(function(b){b.onclick=function(){detailTab=b.dataset.projectTab;renderDetail()}});
    var edit=detailEl.querySelector('[data-project-edit]');if(edit)edit.onclick=function(){availableUsers=currentUsers;openEditor(currentProject);formWrap.scrollIntoView({behavior:'smooth',block:'start'})};
    var taskBoard=detailEl.querySelector('[data-open-task-board]');if(taskBoard)taskBoard.onclick=function(){var b=document.querySelector('#adminNav [data-tab="tasks"]');if(b)b.click()};
    var ff=document.getElementById('projectFileForm');if(ff)ff.onsubmit=async function(e){e.preventDefault();var f=new FormData(ff),file=ff.querySelector('[name="file"]').files[0];try{var up=await rdiUpload(file,'project_file','project',currentProject.id);await post({action:'file_add',projectId:currentProject.id,fileName:f.get('fileName'),uploadId:up.id,description:f.get('description')});await openProject(currentProject.id);detailTab='files';renderDetail();toast('Project file uploaded')}catch(ex){toast(ex.message)}};
    Array.from(detailEl.querySelectorAll('[data-project-file-delete]')).forEach(function(b){b.onclick=async function(){if(!confirm('Remove this project file and delete it from protected storage?'))return;try{await post({action:'file_delete',projectId:currentProject.id,fileId:b.dataset.projectFileDelete});await openProject(currentProject.id);detailTab='files';renderDetail();toast('File removed')}catch(ex){toast(ex.message)}}});
    var pf=document.getElementById('projectPaperForm');if(pf)pf.onsubmit=async function(e){e.preventDefault();var f=new FormData(pf),file=pf.querySelector('[name="pdf"]').files[0];try{var up=await rdiUpload(file,'project_paper','project',currentProject.id);await post({action:'paper_add',projectId:currentProject.id,title:f.get('title'),authors:f.get('authors'),venue:f.get('venue'),doi:f.get('doi'),uploadId:up.id,notes:f.get('notes')});await openProject(currentProject.id);detailTab='papers';renderDetail();toast('Research paper uploaded')}catch(ex){toast(ex.message)}};
    Array.from(detailEl.querySelectorAll('[data-project-paper-delete]')).forEach(function(b){b.onclick=async function(){if(!confirm('Remove this project paper?'))return;try{await post({action:'paper_delete',projectId:currentProject.id,paperId:b.dataset.projectPaperDelete});await openProject(currentProject.id);detailTab='papers';renderDetail();toast('Paper removed')}catch(ex){toast(ex.message)}}});
    var mf=document.getElementById('projectMemberForm');if(mf)mf.onsubmit=async function(e){e.preventDefault();var f=new FormData(mf);try{await post({action:'member_add',projectId:currentProject.id,userId:f.get('userId'),membershipRole:f.get('membershipRole')});await openProject(currentProject.id);detailTab='members';renderDetail();await RDIStore.reload();toast('Project member added')}catch(ex){toast(ex.message)}};
    Array.from(detailEl.querySelectorAll('[data-project-member-remove]')).forEach(function(b){b.onclick=async function(){if(!confirm('Remove this member from the project?'))return;try{await post({action:'member_remove',projectId:currentProject.id,userId:b.dataset.projectMemberRemove});await openProject(currentProject.id);detailTab='members';renderDetail();await RDIStore.reload();toast('Project member removed')}catch(ex){toast(ex.message)}}});
    var cf=document.getElementById('projectCommentForm');if(cf)cf.onsubmit=async function(e){e.preventDefault();var f=new FormData(cf);try{await post({action:'comment',projectId:currentProject.id,message:f.get('message')});await openProject(currentProject.id);detailTab='discussion';renderDetail();toast('Comment posted')}catch(ex){toast(ex.message)}};
    Array.from(detailEl.querySelectorAll('[data-project-reply]')).forEach(function(b){b.onclick=async function(){var msg=prompt('Reply to this comment:','');if(!msg)return;try{await post({action:'comment',projectId:currentProject.id,parentId:b.dataset.projectReply,message:msg});await openProject(currentProject.id);detailTab='discussion';renderDetail();toast('Reply posted')}catch(ex){toast(ex.message)}}});
  }
  if(searchEl)searchEl.oninput=renderList;if(statusEl)statusEl.onchange=renderList;
  var add=document.getElementById('addProjectBtn');if(add)add.onclick=function(){availableUsers=currentUsers.length?currentUsers:availableUsers;openEditor(null)};
  var nav=document.querySelector('#adminNav [data-tab="projects"]');if(nav)nav.addEventListener('click',function(){loadProjects(parseHashProject())});
  if(document.getElementById('projects').classList.contains('active')||parseHashProject())loadProjects(parseHashProject());
})();

/* ===== Phase 9: Permission-aware global search ===== */
(function(){'use strict';
  if(!document.getElementById('globalSearchInput'))return;
  var input=document.getElementById('globalSearchInput'),button=document.getElementById('globalSearchBtn'),results=document.getElementById('globalSearchResults'),timer=null,seq=0;
  function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]})}
  var labels={users:'Users',projects:'Projects',tasks:'Tasks',blogs:'Blogs',researchNews:'Research News',documents:'Documents'};
  function render(data){var groups=data.groups||{},html='',shown=0,maxTotal=10,maxPerGroup=4;Object.keys(labels).forEach(function(k){if(shown>=maxTotal)return;var rows=(groups[k]||[]).slice(0,Math.min(maxPerGroup,maxTotal-shown));if(!rows.length)return;shown+=rows.length;html+='<section class="global-search__group"><h4>'+esc(labels[k])+'</h4>'+rows.map(function(x){var external=/^https?:\/\//i.test(x.link||'')||k==='documents';return'<a class="global-search__item" href="'+esc(x.link||'#')+'" '+(external?'target="_blank" rel="noopener"':'')+'><span><b>'+esc(x.title)+'</b><small>'+esc(x.subtitle||'')+'</small></span><em>'+esc(x.meta||x.type||'')+'</em></a>'}).join('')+'</section>'});results.innerHTML=html||'<div class="global-search__empty">No permitted results found.</div>';results.hidden=false;}
  async function run(){var q=input.value.trim(),my=++seq;if(q.length<2){results.innerHTML='<div class="global-search__empty">Type at least 2 characters to search.</div>';results.hidden=false;return;}results.innerHTML='<div class="global-search__empty">Searching…</div>';results.hidden=false;try{var r=await fetch('api/v1/search.php?q='+encodeURIComponent(q)+'&limit=8',{credentials:'same-origin',cache:'no-store'}),j=await rdiApiJson(r);if(my!==seq)return;render(j.search||{});}catch(e){if(my!==seq)return;results.innerHTML='<div class="notice danger">'+esc(e.message)+'</div>';results.hidden=false;}}
  input.addEventListener('input',function(){clearTimeout(timer);timer=setTimeout(run,280)});input.addEventListener('keydown',function(e){if(e.key==='Enter'){e.preventDefault();clearTimeout(timer);run()}if(e.key==='Escape')results.hidden=true});button.addEventListener('click',run);
  document.addEventListener('keydown',function(e){if((e.ctrlKey||e.metaKey)&&String(e.key).toLowerCase()==='k'){e.preventDefault();input.focus();input.select();results.hidden=false;}});
  results.addEventListener('click',function(e){if(e.target.closest('.global-search__item'))results.hidden=true;});
  document.addEventListener('click',function(e){var root=document.getElementById('globalSearch');if(root&&!root.contains(e.target))results.hidden=true;});
})();


/* ===== Admin mobile drawer ===== */
(function(){
  var toggle=document.getElementById('adminMenuToggle'),side=document.getElementById('adminSidebar'),back=document.getElementById('adminBackdrop');
  if(!toggle||!side||!back)return;
  function setOpen(open){
    side.classList.toggle('is-open',open);
    back.hidden=!open;
    toggle.setAttribute('aria-expanded',open?'true':'false');
    toggle.setAttribute('aria-label',open?'Close menu':'Open menu');
    document.body.classList.toggle('admin-drawer-open',open);
  }
  toggle.addEventListener('click',function(){setOpen(!side.classList.contains('is-open'))});
  back.addEventListener('click',function(){setOpen(false)});
  side.addEventListener('click',function(e){if(e.target.closest('#adminNav [data-tab], #adminNav a'))setOpen(false)});
  document.addEventListener('keydown',function(e){if(e.key==='Escape'&&side.classList.contains('is-open')){setOpen(false);toggle.focus()}});
  window.addEventListener('resize',function(){if(window.innerWidth>980)setOpen(false)});
})();


/* ===== Phase 12.12: Animated RDI dropdown system ===== */
(function(){'use strict';
  var active=null, menu=null, highlight=-1, uid=0;
  function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]})}
  function eligible(sel){return sel&&sel.tagName==='SELECT'&&!sel.multiple&&Number(sel.size||0)<=1&&!sel.dataset.rdiSelectNative;}
  function selectedText(sel){var o=sel.options[sel.selectedIndex];return o?o.textContent.trim():'Select an option';}
  function sync(inst){
    if(!inst||!inst.select||!inst.button)return;
    inst.button.querySelector('.rdi-select-trigger__label').textContent=selectedText(inst.select);
    inst.button.disabled=!!inst.select.disabled;
    inst.button.setAttribute('aria-disabled',inst.select.disabled?'true':'false');
    inst.button.dataset.rdiValue=inst.select.value;
  }
  function enhance(sel){
    if(!eligible(sel)||sel.dataset.rdiSelectEnhanced==='1')return;
    sel.dataset.rdiSelectEnhanced='1';
    sel.classList.add('rdi-native-select');
    var wrap=document.createElement('div');wrap.className='rdi-select';
    var parent=sel.parentNode;parent.insertBefore(wrap,sel);wrap.appendChild(sel);
    var id='rdi-select-'+(++uid);
    var btn=document.createElement('button');btn.type='button';btn.className='rdi-select-trigger';btn.setAttribute('role','combobox');btn.setAttribute('aria-haspopup','listbox');btn.setAttribute('aria-expanded','false');btn.setAttribute('aria-controls',id+'-menu');
    btn.innerHTML='<span class="rdi-select-trigger__label"></span><svg class="rdi-select-trigger__chevron" aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="M6 9l6 6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    wrap.appendChild(btn);
    var inst={select:sel,wrap:wrap,button:btn,id:id};sel._rdiSelect=inst;
    sync(inst);
    btn.addEventListener('click',function(){if(sel.disabled)return;if(active&&active!==inst)close();active===inst?close():open(inst)});
    btn.addEventListener('keydown',function(e){
      if(sel.disabled)return;
      if(['ArrowDown','ArrowUp','Enter',' '].indexOf(e.key)!==-1){e.preventDefault();if(active!==inst)open(inst);else if((e.key==='Enter'||e.key===' ')&&highlight>=0)choose(highlight);else move(e.key==='ArrowUp'?-1:1)}
      else if(e.key==='Escape'&&active===inst){e.preventDefault();close();btn.focus()}
      else if(e.key==='Home'&&active===inst){e.preventDefault();setHighlight(0)}
      else if(e.key==='End'&&active===inst){e.preventDefault();setHighlight(optionButtons().length-1)}
    });
    sel.addEventListener('change',function(){sync(inst);if(active===inst)renderMenu()});
    var mo=new MutationObserver(function(){sync(inst);if(active===inst)renderMenu()});mo.observe(sel,{childList:true,subtree:true,attributes:true,attributeFilter:['disabled','selected','label']});
  }
  function optionButtons(){return menu?Array.prototype.slice.call(menu.querySelectorAll('.rdi-select-option:not([disabled])')):[]}
  function renderMenu(){
    if(!active)return;
    if(menu)menu.remove();
    menu=document.createElement('div');menu.className='rdi-select-menu';menu.id=active.id+'-menu';menu.setAttribute('role','listbox');
    var html='';
    Array.prototype.forEach.call(active.select.children,function(node){
      if(node.tagName==='OPTGROUP'){
        html+='<div class="rdi-select-group-label">'+esc(node.label)+'</div>';
        Array.prototype.forEach.call(node.children,function(o){html+=optionHtml(o)});
      }else if(node.tagName==='OPTION'){html+=optionHtml(node)}
    });
    menu.innerHTML=html||'<div class="rdi-select-group-label">No options</div>';
    document.body.appendChild(menu);
    Array.prototype.forEach.call(menu.querySelectorAll('.rdi-select-option'),function(b){b.addEventListener('click',function(){if(!b.disabled)choose(Number(b.dataset.index))})});
    positionMenu();
    var selected=Array.prototype.findIndex.call(active.select.options,function(o){return o.selected&&!o.disabled});
    setHighlight(selected>=0?selected:0,false);
  }
  function optionHtml(o){
    var idx=Array.prototype.indexOf.call(active.select.options,o),selected=o.selected?' is-selected':'',disabled=o.disabled?' disabled aria-disabled="true"':'';
    return '<button type="button" class="rdi-select-option'+selected+'" role="option" aria-selected="'+(o.selected?'true':'false')+'" data-index="'+idx+'"'+disabled+'><span class="rdi-select-option__text">'+esc(o.textContent.trim())+'</span><span class="rdi-select-option__check"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none"><path d="M5 12.5l4.2 4.2L19 7" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></span></button>';
  }
  function open(inst){
    close();active=inst;inst.wrap.classList.add('is-open');inst.button.setAttribute('aria-expanded','true');sync(inst);renderMenu();
  }
  function close(){
    if(active){active.wrap.classList.remove('is-open');active.button.setAttribute('aria-expanded','false')}
    if(menu){menu.remove();menu=null}active=null;highlight=-1;
  }
  function choose(index){
    if(!active)return;var o=active.select.options[index];if(!o||o.disabled)return;
    active.select.selectedIndex=index;active.select.dispatchEvent(new Event('input',{bubbles:true}));active.select.dispatchEvent(new Event('change',{bubbles:true}));sync(active);close();active&&active.button.focus();
  }
  function setHighlight(index,scroll){
    var all=menu?Array.prototype.slice.call(menu.querySelectorAll('.rdi-select-option')):[];if(!all.length)return;
    index=Math.max(0,Math.min(index,all.length-1));
    while(all[index]&&all[index].disabled&&index<all.length-1)index++;
    all.forEach(function(b,i){b.classList.toggle('is-highlighted',i===index)});highlight=index;
    if(scroll!==false&&all[index])all[index].scrollIntoView({block:'nearest'});
  }
  function move(delta){var all=menu?Array.prototype.slice.call(menu.querySelectorAll('.rdi-select-option')):[];if(!all.length)return;var i=highlight<0?0:highlight;do{i=(i+delta+all.length)%all.length}while(all[i].disabled);setHighlight(i)}
  function positionMenu(){
    if(!active||!menu)return;var r=active.button.getBoundingClientRect(),gap=7,w=Math.max(r.width,220),maxW=Math.min(440,window.innerWidth-20);w=Math.min(w,maxW);
    var below=window.innerHeight-r.bottom-gap,above=r.top-gap,openUp=below<220&&above>below;
    menu.style.width=w+'px';menu.style.left=Math.max(10,Math.min(r.left,window.innerWidth-w-10))+'px';
    menu.style.maxHeight=Math.max(150,Math.min(360,(openUp?above:below)-8))+'px';
    menu.dataset.openUp=openUp?'true':'false';
    if(openUp){menu.style.top='auto';menu.style.bottom=(window.innerHeight-r.top+gap)+'px'}else{menu.style.bottom='auto';menu.style.top=(r.bottom+gap)+'px'}
  }
  function scan(root){
    if(root&&root.matches&&root.matches('select'))enhance(root);
    if(root&&root.querySelectorAll)Array.prototype.forEach.call(root.querySelectorAll('select'),enhance);
  }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',function(){scan(document)});else scan(document);
  new MutationObserver(function(ms){ms.forEach(function(m){Array.prototype.forEach.call(m.addedNodes,function(n){if(n.nodeType===1)scan(n)})})}).observe(document.documentElement,{childList:true,subtree:true});
  document.addEventListener('click',function(e){if(active&&!active.wrap.contains(e.target)&&!(menu&&menu.contains(e.target)))close()});
  document.addEventListener('keydown',function(e){if(e.key==='Escape'&&active){close()}});
  window.addEventListener('resize',positionMenu);
  window.addEventListener('scroll',function(){if(active)positionMenu()},{passive:true,capture:true});
  setInterval(function(){document.querySelectorAll('select[data-rdi-select-enhanced="1"]').forEach(function(s){if(s._rdiSelect&&s._rdiSelect.button.dataset.rdiValue!==s.value)sync(s._rdiSelect)})},500);
})();
