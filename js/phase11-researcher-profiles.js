/* RDI Phase 11 — Researcher Profiles */
(function(){'use strict';
  var API='api/v1/researcher-profile.php';
  var state=null;
  function q(sel,root){return (root||document).querySelector(sel)}
  function qa(sel,root){return Array.prototype.slice.call((root||document).querySelectorAll(sel))}
  function esc(v){return String(v==null?'':v).replace(/[&<>"']/g,function(c){return{'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]})}
  function attr(v){return esc(v).replace(/`/g,'&#096;')}
  function text(el,value){if(el)el.textContent=value==null?'':String(value)}
  function formStatus(el,message,ok){if(!el)return;el.textContent=message||'';el.className='form-status'+(message?(ok?' success':' error'):'')}
  function csrf(){return window.RDI_CSRF_TOKEN||''}
  async function jsonFetch(url,opts){opts=opts||{};opts.credentials='same-origin';opts.cache='no-store';opts.headers=Object.assign({},opts.headers||{});if((opts.method||'GET').toUpperCase()!=='GET')opts.headers['X-CSRF-Token']=csrf();var r=await fetch(url,opts);var body=await r.text(),j={};try{j=body?JSON.parse(body):{}}catch(e){throw new Error('Server returned an invalid response.')}if(j.csrfToken)window.RDI_CSRF_TOKEN=j.csrfToken;if(!r.ok)throw new Error(j.error||('Request failed (HTTP '+r.status+')'));return j}
  function post(payload){return jsonFetch(API,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)})}
  function tagsToText(v){return Array.isArray(v)?v.join(', '):''}
  function setChecked(el,v){if(el)el.checked=!!v}
  function siteLink(url,label){if(!url)return'';return '<a class="researcher-social-link" href="'+attr(url)+'" target="_blank" rel="noopener noreferrer">'+esc(label)+' ↗</a>'}
  function doiUrl(doi){return doi?'https://doi.org/'+encodeURI(doi):''}
  function roleLabel(role){return String(role||'Researcher').replace(/_/g,' ').replace(/\b\w/g,function(c){return c.toUpperCase()})}

  function renderCompleteness(data){
    var c=data&&data.completeness?data.completeness:{percent:0,missing:[]};
    var box=q('#researcherCompleteness'),bar=q('#researcherCompletenessBar'),missing=q('#researcherCompletenessMissing');
    if(box){box.innerHTML='<strong>'+Number(c.percent||0)+'%</strong><span>Complete</span>';}
    if(bar)bar.style.width=Math.max(0,Math.min(100,Number(c.percent||0)))+'%';
    if(missing){missing.textContent=(c.missing&&c.missing.length)?'Complete next: '+c.missing.join(' • '):'Your researcher profile is complete.';missing.classList.toggle('complete',!(c.missing&&c.missing.length));}
  }
  function publicUrl(profile){if(!profile||!profile.public_slug)return'';return location.origin+location.pathname+'#researcher?slug='+encodeURIComponent(profile.public_slug)}
  function renderProfile(data){
    state=data;var p=data.profile||{},pubs=data.publications||[];
    if(q('#researcherBiography'))q('#researcherBiography').value=p.biography||'';
    if(q('#researcherInterests'))q('#researcherInterests').value=tagsToText(p.research_interests);
    if(q('#researcherExpertise'))q('#researcherExpertise').value=tagsToText(p.expertise);
    if(q('#researcherOrcid'))q('#researcherOrcid').value=p.orcid||'';
    if(q('#researcherScholar'))q('#researcherScholar').value=p.google_scholar_url||'';
    if(q('#researcherGithub'))q('#researcherGithub').value=p.github_url||'';
    if(q('#researcherLinkedin'))q('#researcherLinkedin').value=p.linkedin_url||'';
    setChecked(q('#researcherPublic'),p.is_public);
    renderCompleteness(data);
    var wrap=q('#researcherPublicLinkWrap'),link=q('#researcherPublicLink'),view=q('#researcherViewPublic'),url=publicUrl(p);
    if(wrap)wrap.hidden=!p.is_public;
    if(link)link.value=url;
    if(view)view.href=p.is_public?('#researcher?slug='+encodeURIComponent(p.public_slug)):'#';
    text(q('#researcherPublicationCount'),pubs.length);
    renderPublications(pubs);
  }
  function renderPublications(pubs){
    var list=q('#researcherPublicationList');if(!list)return;
    if(!pubs||!pubs.length){list.innerHTML='<div class="empty-state">No publications added yet.</div>';return;}
    list.innerHTML=pubs.map(function(p){
      var meta=[];if(p.publication_type)meta.push(esc(p.publication_type));if(p.venue)meta.push(esc(p.venue));if(p.publication_year)meta.push(esc(p.publication_year));
      var links=[];if(p.doi)links.push('<a href="'+attr(doiUrl(p.doi))+'" target="_blank" rel="noopener noreferrer">DOI ↗</a>');if(p.url)links.push('<a href="'+attr(p.url)+'" target="_blank" rel="noopener noreferrer">Open ↗</a>');
      return '<article class="publication-item" data-publication-id="'+attr(p.id)+'"><div class="publication-main"><div class="publication-title-row"><h3>'+esc(p.title)+'</h3><span class="publication-visibility '+(Number(p.is_public)?'public':'private')+'">'+(Number(p.is_public)?'Public':'Private')+'</span></div>'+(p.authors?'<p class="publication-authors">'+esc(p.authors)+'</p>':'')+(meta.length?'<div class="publication-meta">'+meta.join(' · ')+'</div>':'')+(links.length?'<div class="publication-links">'+links.join('')+'</div>':'')+'</div><div class="publication-actions"><button class="btnx" type="button" data-publication-edit="'+attr(p.id)+'">Edit</button><button class="btnx danger" type="button" data-publication-delete="'+attr(p.id)+'">Delete</button></div></article>';
    }).join('');
    qa('[data-publication-edit]',list).forEach(function(btn){btn.onclick=function(){beginEdit(btn.dataset.publicationEdit)}});
    qa('[data-publication-delete]',list).forEach(function(btn){btn.onclick=function(){removePublication(btn.dataset.publicationDelete)}});
  }
  function resetPublicationForm(){
    var f=q('#researcherPublicationForm');if(f)f.reset();if(q('#publicationId'))q('#publicationId').value='';setChecked(q('#publicationPublic'),true);text(q('#publicationSaveBtn'),'Add Publication');if(q('#publicationCancelBtn'))q('#publicationCancelBtn').hidden=true;formStatus(q('#publicationStatus'),'');
  }
  function beginEdit(id){
    if(!state)return;var p=(state.publications||[]).find(function(x){return String(x.id)===String(id)});if(!p)return;
    q('#publicationId').value=p.id||'';q('#publicationTitle').value=p.title||'';q('#publicationAuthors').value=p.authors||'';q('#publicationType').value=p.publication_type||'Other';q('#publicationYear').value=p.publication_year||'';q('#publicationVenue').value=p.venue||'';q('#publicationDoi').value=p.doi||'';q('#publicationUrl').value=p.url||'';setChecked(q('#publicationPublic'),Number(p.is_public)!==0);text(q('#publicationSaveBtn'),'Save Publication');q('#publicationCancelBtn').hidden=false;q('#researcherPublicationForm').scrollIntoView({behavior:'smooth',block:'center'});
  }
  async function removePublication(id){
    if(!confirm('Delete this publication from your researcher profile?'))return;try{var j=await post({action:'delete_publication',id:id});renderProfile(j.researcher);formStatus(q('#publicationStatus'),'Publication deleted.',true);resetPublicationForm();}catch(e){formStatus(q('#publicationStatus'),e.message,false)}
  }
  async function loadMyProfile(){
    if(!q('#researcherProfileForm')||!window.RDIStore||!RDIStore.session())return;
    try{var j=await jsonFetch(API);renderProfile(j.researcher);formStatus(q('#researcherProfileStatus'),'');}
    catch(e){formStatus(q('#researcherProfileStatus'),e.message+'. If Phase 11 was just installed, run database/migrate.php.',false);}
  }
  function bindAdmin(){
    var form=q('#researcherProfileForm');if(!form)return;
    form.onsubmit=async function(e){e.preventDefault();formStatus(q('#researcherProfileStatus'),'Saving…',true);try{var j=await post({action:'save_profile',biography:q('#researcherBiography').value,researchInterests:q('#researcherInterests').value,expertise:q('#researcherExpertise').value,orcid:q('#researcherOrcid').value,googleScholarUrl:q('#researcherScholar').value,githubUrl:q('#researcherGithub').value,linkedinUrl:q('#researcherLinkedin').value,isPublic:q('#researcherPublic').checked});renderProfile(j.researcher);formStatus(q('#researcherProfileStatus'),'Researcher profile saved.',true);}catch(ex){formStatus(q('#researcherProfileStatus'),ex.message,false)}};
    q('#researcherPublicationForm').onsubmit=async function(e){e.preventDefault();formStatus(q('#publicationStatus'),'Saving…',true);try{var j=await post({action:'save_publication',id:q('#publicationId').value,title:q('#publicationTitle').value,authors:q('#publicationAuthors').value,publicationType:q('#publicationType').value,publicationYear:q('#publicationYear').value,venue:q('#publicationVenue').value,doi:q('#publicationDoi').value,url:q('#publicationUrl').value,isPublic:q('#publicationPublic').checked});renderProfile(j.researcher);resetPublicationForm();formStatus(q('#publicationStatus'),'Publication saved.',true);}catch(ex){formStatus(q('#publicationStatus'),ex.message,false)}};
    q('#publicationCancelBtn').onclick=resetPublicationForm;
    q('#researcherCopyPublic').onclick=async function(){var v=q('#researcherPublicLink').value;if(!v)return;try{await navigator.clipboard.writeText(v);formStatus(q('#researcherProfileStatus'),'Public profile link copied.',true);}catch(e){q('#researcherPublicLink').select();document.execCommand('copy');formStatus(q('#researcherProfileStatus'),'Public profile link copied.',true)}};
    var basic=q('#profileForm');if(basic)basic.addEventListener('submit',function(){setTimeout(loadMyProfile,900)});
    qa('#adminNav [data-tab="profile"]').forEach(function(btn){btn.addEventListener('click',loadMyProfile)});
    loadMyProfile();
  }

  function renderPublicResearcher(data){
    var box=q('#publicResearcherProfile');if(!box)return;var u=data.user||{},p=data.profile||{},pubs=data.publications||[],interests=p.research_interests||[],expertise=p.expertise||[];
    var avatar=u.profile_image?'<img class="researcher-public-avatar" src="'+attr(u.profile_image)+'" alt="'+attr(u.name)+'">':'<div class="researcher-public-avatar fallback">'+esc((u.name||'R').charAt(0).toUpperCase())+'</div>';
    var socials=[siteLink(p.orcid?'https://orcid.org/'+p.orcid:'','ORCID'),siteLink(p.google_scholar_url,'Google Scholar'),siteLink(p.github_url,'GitHub'),siteLink(p.linkedin_url,'LinkedIn')].filter(Boolean).join('');
    var pubHtml=pubs.length?pubs.map(function(x){var m=[];if(x.publication_type)m.push(esc(x.publication_type));if(x.venue)m.push(esc(x.venue));if(x.publication_year)m.push(esc(x.publication_year));var links=[];if(x.doi)links.push('<a href="'+attr(doiUrl(x.doi))+'" target="_blank" rel="noopener noreferrer">DOI ↗</a>');if(x.url)links.push('<a href="'+attr(x.url)+'" target="_blank" rel="noopener noreferrer">Open publication ↗</a>');return '<article class="researcher-public-publication"><h3>'+esc(x.title)+'</h3>'+(x.authors?'<p>'+esc(x.authors)+'</p>':'')+(m.length?'<div class="publication-meta">'+m.join(' · ')+'</div>':'')+(links.length?'<div class="publication-links">'+links.join('')+'</div>':'')+'</article>'}).join(''):'<div class="empty-state">No public publications listed.</div>';
    box.innerHTML='<div class="researcher-public-header cardx">'+avatar+'<div class="researcher-public-identity"><span class="eyebrow">'+esc(roleLabel(u.role))+'</span><h2>'+esc(u.name||'RDI Researcher')+'</h2><p>'+esc([u.department,u.team].filter(Boolean).join(' · '))+'</p>'+(u.rdi_member_id?'<span class="researcher-member-id">'+esc(u.rdi_member_id)+'</span>':'')+'<div class="researcher-socials">'+socials+'</div></div></div>'+(p.biography?'<section class="researcher-public-section cardx"><span class="eyebrow">BIOGRAPHY</span><h2>About</h2><p class="researcher-biography">'+esc(p.biography).replace(/\n/g,'<br>')+'</p></section>':'')+'<div class="researcher-public-tags-grid">'+tagSection('Research Interests',interests)+tagSection('Expertise',expertise)+'</div><section class="researcher-public-section cardx"><span class="eyebrow">RESEARCH OUTPUT</span><h2>Publications</h2><div class="researcher-public-publications">'+pubHtml+'</div></section>';
    document.title=(u.name?u.name+' | ':'')+'RDI Researcher Profile';
  }
  function tagSection(title,items){if(!items||!items.length)return'';return '<section class="researcher-public-section cardx"><span class="eyebrow">'+esc(title.toUpperCase())+'</span><h2>'+esc(title)+'</h2><div class="researcher-tag-list">'+items.map(function(x){return'<span>'+esc(x)+'</span>'}).join('')+'</div></section>'}
  async function loadPublicFromHash(){
    var raw=(location.hash||'').slice(1),target=raw.split('?')[0];if(target!=='researcher')return;var query=raw.indexOf('?')>=0?raw.slice(raw.indexOf('?')+1):'',slug=new URLSearchParams(query).get('slug')||'',box=q('#publicResearcherProfile');if(!box)return;if(!slug){box.innerHTML='<div class="empty-state">Researcher profile link is incomplete.</div>';return;}box.innerHTML='<div class="researcher-public-loading">Loading researcher profile…</div>';try{var j=await jsonFetch(API+'?slug='+encodeURIComponent(slug));renderPublicResearcher(j.researcher);}catch(e){box.innerHTML='<div class="researcher-public-error cardx"><h2>Profile unavailable</h2><p>'+esc(e.message)+'</p><a class="btnx primary" href="#home">Back to RDI</a></div>';}
  }

  function init(){bindAdmin();loadPublicFromHash();window.addEventListener('hashchange',loadPublicFromHash)}
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();
