(() => {
  'use strict';
  const menu = document.querySelector('#site-menu');
  const menuButton = document.querySelector('.menu-toggle');
  const closeMenu = () => { if(menu?.open) menu.close(); document.body.classList.remove('menu-open'); menuButton?.setAttribute('aria-expanded','false'); menuButton?.focus(); };
  menuButton?.addEventListener('click', () => { menu.showModal(); document.body.classList.add('menu-open'); menuButton.setAttribute('aria-expanded','true'); });
  document.querySelector('.menu-close')?.addEventListener('click',closeMenu);
  menu?.addEventListener('cancel', () => { document.body.classList.remove('menu-open'); menuButton?.setAttribute('aria-expanded','false'); });
  menu?.querySelectorAll('a').forEach(a => a.addEventListener('click',closeMenu));
  try { const theme=localStorage.getItem('pexdel-theme');if(['light','dark'].includes(theme))document.documentElement.dataset.theme=theme; } catch {}
  document.querySelector('.theme-toggle')?.addEventListener('click', () => {const theme=document.documentElement.dataset.theme==='dark'?'light':'dark';document.documentElement.dataset.theme=theme;try{localStorage.setItem('pexdel-theme',theme)}catch{}});
  const header=document.querySelector('.site-header');const syncHeader=()=>header?.classList.toggle('scrolled',window.scrollY>60);window.addEventListener('scroll',syncHeader,{passive:true});syncHeader();
  document.querySelectorAll('.hover-gallery').forEach(card => {let timer=null;let i=0;let images=[];try{images=JSON.parse(card.dataset.hoverImages||'[]')}catch{}const img=card.querySelector('img');const start=()=>{if(matchMedia('(prefers-reduced-motion: reduce)').matches||images.length<2)return;timer=setInterval(()=>{i=(i+1)%images.length;img.src=images[i]},650)};const stop=()=>{clearInterval(timer);timer=null;i=0;if(images[0])img.src=images[0]};card.addEventListener('mouseenter',start);card.addEventListener('mouseleave',stop);card.addEventListener('focus',start);card.addEventListener('blur',stop)});
  const photoDialog=document.querySelector('#photo-dialog');document.querySelectorAll('[data-photo]').forEach(button=>button.addEventListener('click',()=>{photoDialog.querySelector('img').src=button.dataset.photo;photoDialog.querySelector('img').alt=button.dataset.caption;photoDialog.querySelector('p').textContent=button.dataset.caption;photoDialog.showModal()}));document.querySelector('.photo-close')?.addEventListener('click',()=>photoDialog.close());photoDialog?.addEventListener('click',event=>{if(event.target===photoDialog)photoDialog.close()});
  document.querySelectorAll('[data-confirm]').forEach(form=>form.addEventListener('submit',event=>{if(!confirm(form.dataset.confirm))event.preventDefault()}));
  document.querySelectorAll('[data-media-picker]').forEach(select=>select.addEventListener('change',()=>{const preview=select.closest('form').querySelector('[data-media-preview]');const src=select.selectedOptions[0]?.dataset.image;if(preview&&src)preview.src=src}));
  // Copy job link
  document.querySelectorAll('[data-copy-link]').forEach(b=>b.addEventListener('click',async()=>{const label=b.querySelector('span');const old=label.textContent;try{await navigator.clipboard.writeText(b.dataset.copyLink);label.textContent='Link copied';}catch{window.prompt('Copy this link:',b.dataset.copyLink);}setTimeout(()=>label.textContent=old,2000);}));
  // Job application popup
  const applyDialog=document.querySelector('#apply-dialog');
  if(applyDialog){
    const openApply=()=>{if(!applyDialog.open){applyDialog.showModal();document.body.classList.add('menu-open');applyDialog.querySelector('input:not([type=hidden])')?.focus();}};
    const closeApply=()=>{applyDialog.close();};
    applyDialog.addEventListener('close',()=>{document.body.classList.remove('menu-open');if(location.hash==='#apply')history.replaceState(null,'',location.pathname+location.search);});
    document.querySelectorAll('[data-open-apply]').forEach(b=>b.addEventListener('click',openApply));
    applyDialog.querySelector('.apply-close')?.addEventListener('click',closeApply);
    applyDialog.addEventListener('click',e=>{if(e.target===applyDialog)closeApply();});
    if(location.hash==='#apply')openApply();
    const form=applyDialog.querySelector('[data-apply-form]');const MB=1024*1024;
    form.addEventListener('submit',e=>{
      const response=form.querySelector('.form-response');const fail=(msg,field)=>{e.preventDefault();e.stopImmediatePropagation();response.textContent=msg;response.className='form-response error';field?.focus();response.scrollIntoView({block:'nearest',behavior:'smooth'});};
      const invalid=[...form.elements].find(el=>el.willValidate&&!el.checkValidity());
      if(invalid){const label=invalid.closest('label');const name=(label?.childNodes[0]?.textContent||'This field').replace('*','').trim();return fail(invalid.type==='checkbox'?'Please confirm the consent box to continue.':`Please check “${name}”.`,invalid);}
      const cover=form.elements.cover_letter.value.trim();const coverFile=form.elements.cover_file.files[0];
      if(!coverFile&&cover.length<30)return fail('Add a cover letter: write a few sentences (at least 30 characters) or upload a file.',form.elements.cover_letter);
      const docs=[...form.elements['documents[]'].files];if(docs.length>3)return fail('Choose up to 3 other documents.',form.elements['documents[]']);
      const files=[...form.elements.resume.files,...(coverFile?[coverFile]:[]),...docs];const big=files.find(f=>f.size>5*MB);
      if(big)return fail(`“${big.name}” is larger than 5 MB. Please choose a smaller file.`);
      if(files.reduce((s,f)=>s+f.size,0)>20*MB)return fail('Your files add up to more than 20 MB. Please choose smaller files.');
    });
  }
  document.querySelectorAll('[data-async-form]').forEach(form=>form.addEventListener('submit',async event=>{
    event.preventDefault();const response=form.querySelector('.form-response');const submit=form.querySelector('[type=submit]');response.textContent='Sending…';response.className='form-response';submit.disabled=true;
    try{const result=await fetch(form.action,{method:'POST',body:new FormData(form),credentials:'same-origin',headers:{Accept:'application/json'}});let data;try{data=await result.json()}catch{throw new Error('We could not send your message. Please try again.')}if(!result.ok||!data.ok)throw new Error(data.message||'Please try again.');response.textContent=data.message;response.classList.add('success');form.reset();}
    catch(error){response.textContent=error.message;response.classList.add('error');}finally{submit.disabled=false;response.scrollIntoView({block:'nearest',behavior:'smooth'});}
  }));
  const social=document.querySelector('[data-social-feed]');if(social){fetch('/api/social',{credentials:'same-origin'}).then(r=>r.json()).then(data=>{if(!Array.isArray(data.items)||!data.items.length||data.items.every(item=>item.sample))return;const fragment=document.createDocumentFragment();for(const item of data.items.slice(0,3)){const card=document.createElement('article');card.className='social-card';const box=document.createElement('div');box.className='social-card-image';const img=document.createElement('img');img.src=item.image;img.alt=item.caption;img.loading='lazy';box.append(img);const platform=document.createElement('p');platform.className='eyebrow';platform.textContent=item.platform;const caption=document.createElement('p');caption.textContent=item.caption;card.append(box,platform,caption);if(/^https:\/\//.test(item.url)){const link=document.createElement('a');link.className='text-link';link.href=item.url;link.target='_blank';link.rel='noopener noreferrer';link.textContent='View post ↗';card.append(link)}fragment.append(card)}social.replaceChildren(fragment)}).catch(()=>{});}
})();
