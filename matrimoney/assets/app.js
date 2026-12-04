const $=(s,r=document)=>r.querySelector(s),$$=(s,r=document)=>[...r.querySelectorAll(s)];
const side=$('#side'),ov=$('#overlay');
const toggle=o=>{side.classList.toggle('open',o);ov.classList.toggle('on',o)};
$('#menuBtn')?.addEventListener('click',()=>toggle(!side.classList.contains('open')));
ov?.addEventListener('click',()=>toggle(false));
document.addEventListener('keydown',e=>{if(e.key==='Escape'&&side)toggle(false)});
$$('form[data-confirm]').forEach(f=>f.addEventListener('submit',e=>{if(!confirm(f.dataset.confirm))e.preventDefault()}));
const fmt=(n,p)=>(p||'')+Math.round(n).toLocaleString('en-IN');
$$('[data-count]').forEach(el=>{const to=+el.dataset.count,p=el.dataset.prefix||'',t0=performance.now(),d=900;
 const step=t=>{const k=Math.min(1,(t-t0)/d);el.textContent=fmt(to*(1-Math.pow(1-k,3)),p);if(k<1)requestAnimationFrame(step)};requestAnimationFrame(step)});
$$('[data-open]').forEach(b=>b.addEventListener('click',()=>{const d=document.getElementById(b.dataset.open);
 if(b.dataset.fill){Object.entries(JSON.parse(b.dataset.fill)).forEach(([k,v])=>{const f=d.querySelector('[name="'+k+'"]');if(f)f.value=v})}
 else d.querySelectorAll('form [name]:not([type=hidden])').forEach(f=>{f.value=f.defaultValue});
 if(b.dataset.title)d.querySelector('[data-dtitle]').textContent=b.dataset.title;d.showModal()}));
$$('[data-close]').forEach(b=>b.addEventListener('click',()=>b.closest('dialog').close()));
$$('dialog').forEach(d=>d.addEventListener('click',e=>{if(e.target===d)d.close()}));
$$('[data-tpl]').forEach(b=>b.addEventListener('click',()=>{Object.entries(JSON.parse(b.dataset.tpl)).forEach(([k,v])=>{const f=document.querySelector('[name="'+k+'"]');if(f)f.value=v});$('[name=title]')?.focus()}));
$$('tbody').forEach(tb=>[...tb.children].forEach((tr,i)=>tr.style.setProperty('--i',Math.min(i,14))));
$$('.top h2,.crumb,.card-h h3,.auth-card h2,.pick h1,.auth-art h1,.soon h3').forEach((el,idx)=>{
 if([...el.children].some(c=>c.tagName!=='BR'))return;
 const base=.15+Math.min(idx,8)*.09;
 el.innerHTML=el.innerHTML.split(/<br\s*\/?>/i).map((line,n)=>'<span class="mask"><span style="--d:'+(base+n*.14).toFixed(2)+'s">'+line+'</span></span>').join('');
});
/* Issue 21: admin notification bell - polls every 20 seconds, no page refresh needed */
(()=>{const b=$('#plBell');if(!b)return;
 const btn=$('.bell-btn',b),pan=$('.bell-panel',b),list=$('.bell-list',b),cnt=$('.bell-n',b),feed=b.dataset.feed,base0=document.title.replace(/^\(\d+\+?\) /,'');
 let newest=null,busy=false,toasts=null;
 const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
 const go=id=>feed+'?go='+id;
 const row=n=>'<div class="bn'+(n.read?'':' unread')+'" data-id="'+n.id+'"><span class="bn-ic" style="background:'+esc(n.color)+'"><i class="fa-solid '+esc(n.icon)+'"></i></span>'
  +'<a class="bn-b" href="'+go(n.id)+'"><span class="bn-t">'+esc(n.title)+'</span>'+(n.message?'<span class="bn-m">'+esc(n.message)+'</span>':'')
  +'<span class="bn-w">'+esc(n.type_label)+(n.community?' · '+esc(n.community):'')+' · '+esc(n.when)+'</span></a>'
  +'<button type="button" class="bn-x" data-act="'+(n.read?'unread':'read')+'" title="Mark as '+(n.read?'unread':'read')+'" aria-label="Mark as '+(n.read?'unread':'read')+'"><i class="fa-solid '+(n.read?'fa-envelope':'fa-check')+'"></i></button></div>';
 const setCount=u=>{cnt.hidden=!u;cnt.textContent=u>99?'99+':u;btn.setAttribute('aria-label','Notifications'+(u?' ('+u+' unread)':''));document.title=(u?'('+(u>99?'99+':u)+') ':'')+base0};
 const toast=n=>{if(!toasts){toasts=document.createElement('div');toasts.className='bell-toasts';toasts.setAttribute('aria-live','polite');document.body.appendChild(toasts)}
  const t=document.createElement('div');t.className='bell-toast';t.style.borderLeftColor=n.color;
  t.innerHTML='<span class="bn-ic" style="background:'+esc(n.color)+'"><i class="fa-solid '+esc(n.icon)+'"></i></span><span class="bn-b"><span class="bn-t">'+esc(n.title)+'</span><span class="bn-m">'+esc(n.message)+'</span><span class="bn-w">'+esc(n.when)+'</span></span>';
  t.onclick=()=>location.href=go(n.id);toasts.appendChild(t);setTimeout(()=>t.remove(),8000)};
 const render=d=>{setCount(d.unread);list.innerHTML=d.items.length?d.items.map(row).join(''):'<div class="bell-empty"><i class="fa-regular fa-bell-slash"></i><br>No notifications yet</div>';
  if(newest!==null&&d.fresh&&d.fresh.length){b.classList.remove('ring');void b.offsetWidth;b.classList.add('ring');d.fresh.slice(0,3).reverse().forEach(toast)}
  newest=Math.max(newest||0,d.newest||0)};
 const load=(post)=>{if(busy&&!post)return;busy=true;
  const o=post?{method:'POST',body:new URLSearchParams({...post,csrf:b.dataset.csrf}),credentials:'same-origin'}:{credentials:'same-origin'};
  return fetch(feed+(newest!==null?'?after='+newest:''),o).then(r=>r.ok?r.json():null).then(d=>{if(d&&d.ok)render(d)}).catch(()=>{}).finally(()=>busy=false)};
 const open=o=>{pan.hidden=!o;btn.setAttribute('aria-expanded',o);if(o)load()};
 btn.addEventListener('click',e=>{e.stopPropagation();open(pan.hidden)});
 document.addEventListener('click',e=>{if(!pan.hidden&&!b.contains(e.target))open(false)});
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!pan.hidden){open(false);btn.focus()}});
 list.addEventListener('click',e=>{const x=e.target.closest('.bn-x');if(!x)return;e.preventDefault();load({action:x.dataset.act,id:x.closest('.bn').dataset.id})});
 $('.bell-all',b).addEventListener('click',()=>load({action:'read_all'}));
 load();setInterval(()=>{if(!document.hidden)load()},20000);
 document.addEventListener('visibilitychange',()=>{if(!document.hidden)load()});
})();
