(function(){
"use strict";
const $=(s,r=document)=>r.querySelector(s), $$=(s,r=document)=>[...r.querySelectorAll(s)];
const money=v=>'£'+Number(v||0).toFixed(2);
function toast(msg,ms=3200){const t=$('#toast');if(!t)return;t.textContent=msg;t.hidden=false;clearTimeout(t._h);t._h=setTimeout(()=>t.hidden=true,ms);}
async function post(action,data){
  const res=await fetch('index.php?action='+action,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF':window.CSRF},body:JSON.stringify(data||{})});
  let body={};try{body=await res.json();}catch(e){}
  return {status:res.status,body};
}
async function postForm(action,form){
  const fd=new FormData(form);fd.append('csrf',window.CSRF);
  const res=await fetch('index.php?action='+action,{method:'POST',headers:{'X-CSRF':window.CSRF},body:fd});
  let body={};try{body=await res.json();}catch(e){}
  return {status:res.status,body};
}
// Elapsed timers
function tickElapsed(){
  $$('.elapsed').forEach(el=>{
    const since=new Date((el.dataset.since||'').replace(' ','T'));
    if(isNaN(since))return;
    const mins=Math.max(0,Math.floor((Date.now()-since.getTime())/60000));
    el.textContent=mins<1?'just now':mins<60?mins+' min ago':Math.floor(mins/60)+'h '+(mins%60)+'m ago';
    if(mins>=20)el.style.color='#b42318',el.style.fontWeight='800';
  });
}
tickElapsed();setInterval(tickElapsed,30000);
// Status buttons everywhere
$$('[data-status-btn]').forEach(btn=>btn.addEventListener('click',async()=>{
  if(btn.dataset.confirm&&!confirm(btn.dataset.confirm))return;
  btn.disabled=true;
  const {body}=await post('update_status',{id:+btn.dataset.id,status:btn.dataset.status});
  if(body.ok){toast('Order marked '+btn.dataset.status+' ✓');setTimeout(()=>location.reload(),450);}
  else{toast(body.error||'Could not update.');btn.disabled=false;}
}));
// Copy summary
$$('[data-copy-order]').forEach(btn=>btn.addEventListener('click',async()=>{
  const el=document.getElementById('copy-text-'+btn.dataset.copyOrder);
  try{await navigator.clipboard.writeText(el.textContent.trim());toast('Order summary copied ✓');}
  catch(e){toast('Copy not allowed on this browser.');}
}));
// Login
const loginForm=$('#login-form');
if(loginForm){
  const code=$('#user_code'),pinRow=$('#pin-row');
  const syncPin=()=>{pinRow.hidden=code.value.trim().toUpperCase()!=='ADMIN';};
  code.addEventListener('input',syncPin);syncPin();
  loginForm.addEventListener('submit',async ev=>{
    ev.preventDefault();
    const btn=$('button[type=submit]',loginForm);btn.disabled=true;btn.textContent='Logging in…';
    const {body}=await postForm('login',loginForm);
    if(body.ok){location.href='index.php?page=new';}
    else{const e=$('#login-error');e.textContent=body.error||'Login failed.';e.hidden=false;btn.disabled=false;btn.textContent='Start taking orders →';}
  });
}
// Edit order
const editForm=$('#edit-order-form');
if(editForm)editForm.addEventListener('submit',async ev=>{
  ev.preventDefault();
  const d=Object.fromEntries(new FormData(editForm).entries());d.id=+editForm.dataset.id;d.guest_count=+d.guest_count;
  const {body}=await post('update_order',d);
  if(body.ok){toast('Saved ✓');setTimeout(()=>location.reload(),450);}else toast(body.error||'Could not save.');
});
// Admin forms
const userForm=$('#user-form');
if(userForm){
  $$('[data-edit-user]').forEach(b=>b.addEventListener('click',()=>{
    const u=JSON.parse(b.dataset.editUser);
    userForm.user_code.value=u.user_code;userForm.name.value=u.name;userForm.role.value=u.role;userForm.is_active.checked=!!u.is_active;
    userForm.scrollIntoView({behavior:'smooth'});
  }));
  userForm.addEventListener('submit',async ev=>{
    ev.preventDefault();
    const d=Object.fromEntries(new FormData(userForm).entries());d.is_active=userForm.is_active.checked?1:0;
    const {body}=await post('user_save',d);
    if(body.ok){toast('Staff saved ✓');setTimeout(()=>location.reload(),450);}else toast(body.error||'Could not save staff.');
  });
}
const menuForm=$('#menu-form');
if(menuForm){
  const fill=m=>{
    menuForm.id.value=m.id||0;menuForm.category_id.value=m.category_id;menuForm.name.value=m.name||'';
    menuForm.variant.value=m.variant||'';menuForm.description.value=m.description||'';menuForm.price.value=m.price??'';
    menuForm.is_available.checked=m.is_available===undefined?true:!!m.is_available;
    menuForm.is_popular.checked=!!m.is_popular;
    $('#menu-form-title').textContent=m.id?('Edit: '+m.name):'Add new item';
  };
  $$('[data-edit-item]').forEach(b=>b.addEventListener('click',()=>{fill(JSON.parse(b.dataset.editItem));menuForm.scrollIntoView({behavior:'smooth'});}));
  $('#menu-form-reset').addEventListener('click',()=>{menuForm.reset();fill({category_id:menuForm.category_id.value});});
  const search=$('#admin-menu-search');
  if(search)search.addEventListener('input',()=>{
    const q=search.value.trim().toLowerCase();
    $$('.menu-edit-row').forEach(r=>r.style.display=(!q||r.dataset.search.includes(q))?'':'none');
  });
  menuForm.addEventListener('submit',async ev=>{
    ev.preventDefault();
    const d=Object.fromEntries(new FormData(menuForm).entries());
    d.id=+d.id;d.category_id=+d.category_id;d.price=+d.price;
    d.is_available=menuForm.is_available.checked?1:0;d.is_popular=menuForm.is_popular.checked?1:0;
    const {body}=await post('menu_save',d);
    if(body.ok){toast('Menu item saved ✓');setTimeout(()=>location.reload(),450);}else toast(body.error||'Could not save item.');
  });
  $('#category-form').addEventListener('submit',async ev=>{
    ev.preventDefault();
    const d=Object.fromEntries(new FormData(ev.target).entries());
    const {body}=await post('category_save',d);
    if(body.ok){toast('Category added ✓');setTimeout(()=>location.reload(),450);}else toast(body.error||'Could not add category.');
  });
  $('#reset-menu').addEventListener('click',async()=>{
    if(!confirm('Reset the whole menu to the photo menu? Your price changes will be replaced. Past orders are safe.'))return;
    const {body}=await post('reset_menu',{});
    if(body.ok){toast('Menu reset: '+body.menu_items+' items ✓');setTimeout(()=>location.reload(),600);}else toast(body.error||'Reset failed.');
  });
}

/* ---------------- New Order app ---------------- */
const app=$('#order-app');
if(!app)return;
const MENU=window.MENU||[];
const byId={};MENU.forEach(m=>byId[m.id]=m);
let guests=parseInt(app.dataset.guests||'2',10);
let addTo=parseInt(app.dataset.addTo||'0',10);
let activeCat='popular';
const cart=new Map(); // id -> {id,qty,note}
const DRAFT_KEY='baritalia_draft_v1';
const tableInput=$('#table_no'),guestEl=$('#guest-count'),grid=$('#menu-grid'),searchInput=$('#menu-search');
function cartCount(){let n=0;cart.forEach(l=>n+=l.qty);return n;}
function cartTotal(){let t=0;cart.forEach(l=>t+=byId[l.id].price*l.qty);return t;}
function saveDraft(){
  try{localStorage.setItem(DRAFT_KEY,JSON.stringify({
    table:tableInput.value,guests,addTo,
    items:[...cart.values()],note:$('#order-note').value,allergy:$('#allergy-note').value,saved:Date.now()
  }));}catch(e){}
}
function clearDraft(){try{localStorage.removeItem(DRAFT_KEY);}catch(e){}}
function restoreDraft(){
  let repeat=[];try{repeat=JSON.parse(app.dataset.repeat||'[]');}catch(e){}
  if(repeat.length){
    repeat.forEach(r=>{if(byId[r.id])cart.set(r.id,{id:r.id,qty:r.qty||1,note:r.note||''});});
    if(cart.size)toast('Previous order loaded — check table & items, then place ✓',4200);
    return;
  }
  if(addTo)return; // adding to a saved order: do not mix with an old draft
  try{
    const d=JSON.parse(localStorage.getItem(DRAFT_KEY)||'null');
    if(d&&d.items&&d.items.length&&Date.now()-d.saved<12*3600*1000){
      d.items.forEach(r=>{if(byId[r.id])cart.set(r.id,{id:r.id,qty:r.qty||1,note:r.note||''});});
      if(d.table&&!tableInput.value)tableInput.value=d.table;
      if(d.guests)guests=d.guests;
      $('#order-note').value=d.note||'';$('#allergy-note').value=d.allergy||'';
      if(cart.size)$('#draft-banner').hidden=false;
    }
  }catch(e){}
}
function renderGuests(){guestEl.textContent=guests;saveDraft();}
$('#guest-minus').addEventListener('click',()=>{guests=Math.max(1,guests-1);renderGuests();});
$('#guest-plus').addEventListener('click',()=>{guests=Math.min(50,guests+1);renderGuests();});
tableInput.addEventListener('input',saveDraft);
// Quick table chips 1-20
const chips=$('#table-chips');
for(let i=1;i<=20;i++){
  const b=document.createElement('button');b.type='button';b.className='chip';b.textContent='T'+i;
  b.addEventListener('click',()=>{tableInput.value=String(i);saveDraft();toast('Table '+i);});
  chips.appendChild(b);
}
['Bar','Outside','Takeaway'].forEach(t=>{
  const b=document.createElement('button');b.type='button';b.className='chip';b.textContent=t;
  b.addEventListener('click',()=>{tableInput.value=t;saveDraft();toast(t);});
  chips.appendChild(b);
});
function visibleItems(){
  const q=searchInput.value.trim().toLowerCase();
  let list=MENU;
  if(q)list=list.filter(m=>(m.name+' '+m.variant+' '+m.category+' '+m.description).toLowerCase().includes(q));
  else if(activeCat==='popular')list=list.filter(m=>m.popular);
  else if(activeCat!=='all')list=list.filter(m=>m.category_id===+activeCat);
  return list;
}
function esc(s){return String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));}
function renderMenu(){
  const list=visibleItems();
  $('#menu-empty').hidden=list.length>0;
  grid.innerHTML=list.map(m=>{
    const line=cart.get(m.id);
    return `<button type="button" class="menu-item ${line?'in-cart':''}" data-add="${m.id}">
      ${line?`<span class="qty-badge">${line.qty}</span>`:''}
      <span class="mi-cat">${esc(m.category)}${m.popular?' ★':''}</span>
      <span class="mi-name">${esc(m.name)}</span>
      ${m.variant?`<span class="mi-var">${esc(m.variant)}</span>`:''}
      ${m.description?`<span class="mi-desc">${esc(m.description)}</span>`:''}
      <span class="mi-price">${money(m.price)}</span>
    </button>`;
  }).join('');
  $$('[data-add]',grid).forEach(b=>b.addEventListener('click',()=>{
    const id=+b.dataset.add,line=cart.get(id);
    if(line)line.qty=Math.min(99,line.qty+1);else cart.set(id,{id,qty:1,note:''});
    if(navigator.vibrate)navigator.vibrate(12);
    renderMenu();renderCartBar();saveDraft();
  }));
}
$$('#cat-chips .chip').forEach(chip=>chip.addEventListener('click',()=>{
  $$('#cat-chips .chip').forEach(c=>c.classList.remove('active'));
  chip.classList.add('active');activeCat=chip.dataset.cat;searchInput.value='';renderMenu();
}));
searchInput.addEventListener('input',renderMenu);
function renderCartBar(){
  const bar=$('#cart-bar'),n=cartCount();
  bar.hidden=n===0;
  $('#cart-summary').textContent=n+(n===1?' item':' items')+(tableInput.value?' · Table '+tableInput.value:'');
  $('#cart-total').textContent=money(cartTotal());
}
tableInput.addEventListener('input',renderCartBar);
const QUICK_NOTES=['No sugar','Oat milk','Decaf','Extra hot','No ice','Less spicy','Gluten-free','Vegan cheese','Sauce on side','Well done'];
function renderSheet(){
  const wrap=$('#cart-lines');
  $('#sheet-title').textContent=(addTo?'Add to order':'Order')+(tableInput.value?' · Table '+tableInput.value:'')+' · '+guests+' guest'+(guests>1?'s':'');
  if(!cart.size){wrap.innerHTML='<p class="muted center">No items yet. Tap menu items to add.</p>';}
  else wrap.innerHTML=[...cart.values()].map(l=>{
    const m=byId[l.id];
    return `<div class="cart-line" data-line="${l.id}">
      <div class="cl-main">
        <div class="cl-name">${esc(m.name)}${m.variant?` <span class="muted">(${esc(m.variant)})</span>`:''}</div>
        <div class="muted small">${money(m.price)} each</div>
        <input placeholder="Item note — e.g. no sugar, oat milk" value="${esc(l.note)}" data-note="${l.id}">
        <div class="quick-notes">${QUICK_NOTES.map(n=>`<button type="button" data-quick="${l.id}" data-text="${n}">${n}</button>`).join('')}</div>
      </div>
      <div>
        <div class="mini-stepper">
          <button type="button" data-dec="${l.id}">−</button><b>${l.qty}</b><button type="button" data-inc="${l.id}">＋</button>
        </div>
        <div class="cl-price">${money(m.price*l.qty)}</div>
      </div>
    </div>`;
  }).join('');
  $('#sheet-total').textContent=money(cartTotal());
  $$('[data-inc]',wrap).forEach(b=>b.onclick=()=>{const l=cart.get(+b.dataset.inc);l.qty=Math.min(99,l.qty+1);sync();});
  $$('[data-dec]',wrap).forEach(b=>b.onclick=()=>{const id=+b.dataset.dec,l=cart.get(id);l.qty--;if(l.qty<=0)cart.delete(id);sync();});
  $$('[data-note]',wrap).forEach(inp=>inp.addEventListener('input',()=>{cart.get(+inp.dataset.note).note=inp.value;saveDraft();}));
  $$('[data-quick]',wrap).forEach(b=>b.onclick=()=>{
    const l=cart.get(+b.dataset.quick);
    l.note=l.note?l.note+', '+b.dataset.text:b.dataset.text;sync();
  });
  function sync(){renderSheet();renderMenu();renderCartBar();saveDraft();}
}
$('#cart-bar').addEventListener('click',()=>{renderSheet();$('#cart-sheet').hidden=false;});
$('#sheet-close').addEventListener('click',()=>{$('#cart-sheet').hidden=true;});
$('#cart-sheet').addEventListener('click',ev=>{if(ev.target.id==='cart-sheet')ev.target.hidden=true;});
$('#order-note').addEventListener('input',saveDraft);
$('#allergy-note').addEventListener('input',saveDraft);
$('#clear-cart').addEventListener('click',()=>{
  if(!confirm('Clear all items in this order?'))return;
  cart.clear();$('#order-note').value='';$('#allergy-note').value='';clearDraft();
  renderSheet();renderMenu();renderCartBar();$('#cart-sheet').hidden=true;
});
const draftClear=$('#draft-clear');
if(draftClear)draftClear.addEventListener('click',()=>{
  cart.clear();clearDraft();$('#draft-banner').hidden=true;renderMenu();renderCartBar();
});
$('#copy-order').addEventListener('click',async()=>{
  const lines=[`Bar Italia — Table ${tableInput.value||'?'} (${guests} guests)`];
  cart.forEach(l=>{const m=byId[l.id];lines.push(`${l.qty}× ${m.name}${m.variant?' ('+m.variant+')':''}${l.note?' — '+l.note:''} — ${money(m.price*l.qty)}`);});
  if($('#allergy-note').value)lines.push('ALLERGY: '+$('#allergy-note').value);
  if($('#order-note').value)lines.push('Note: '+$('#order-note').value);
  lines.push('Total: '+money(cartTotal()));
  try{await navigator.clipboard.writeText(lines.join('\n'));toast('Summary copied ✓');}
  catch(e){toast('Copy not allowed on this browser.');}
});
async function submitOrder(extra){
  const payload=Object.assign({
    table_no:tableInput.value.trim(),guest_count:guests,
    note:$('#order-note').value.trim(),allergy_note:$('#allergy-note').value.trim(),
    items:[...cart.values()].map(l=>({id:l.id,qty:l.qty,note:l.note.trim()})),
    add_to:addTo||0
  },extra||{});
  return post('place_order',payload);
}
$('#place-order').addEventListener('click',async()=>{
  if(!cart.size){toast('Add at least one item first.');return;}
  if(!addTo&&!tableInput.value.trim()){toast('Enter the Table Number first.');$('#cart-sheet').hidden=true;tableInput.focus();return;}
  const btn=$('#place-order');btn.disabled=true;btn.textContent='Saving…';
  let {status,body}=await submitOrder();
  if(status===409&&body.code==='open_order_exists'){
    const ex=body.existing;
    const add=confirm(`Table ${ex.table_no} already has an open order ${ex.order_code} (${money(ex.total)}, by ${ex.user_code}, ${ex.status}).\n\nOK = ADD these items to that order\nCancel = keep as a separate new order`);
    if(add){addTo=ex.id;({status,body}=await submitOrder({add_to:ex.id}));}
    else{({status,body}=await submitOrder({confirm_new:1}));}
  }
  if(body.ok){
    clearDraft();
    toast((body.added?'Items added to ':'Order placed: ')+body.order_code+' · '+money(body.total)+' ✓',4200);
    setTimeout(()=>{location.href='index.php?page=order&id='+body.order_id;},700);
  }else{
    toast(body.error||'Could not save. Check connection and try again.',4500);
    btn.disabled=false;btn.textContent=addTo?'Add to this order ✓':'Place order ✓';
  }
});
restoreDraft();
renderGuests();renderMenu();renderCartBar();
if('serviceWorker' in navigator){navigator.serviceWorker.register('sw.js').catch(()=>{});}
})();
