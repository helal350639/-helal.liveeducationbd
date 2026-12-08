<style>
#lebd-admin-notice-panel{display:none;position:fixed;z-index:99990;top:76px;left:50%;transform:translateX(-50%);width:min(1260px,calc(100vw - 34px));max-height:calc(100vh - 96px);overflow:auto;background:#fff;border:1px solid #dbe5f2;border-radius:18px;box-shadow:0 18px 55px rgba(15,35,90,.28);color:#101b43}
#lebd-admin-notice-panel.is-open{display:block}
#lebd-admin-notice-panel .lebd-nc-head{padding:18px 22px 12px;border-bottom:1px solid #e6edf7}
#lebd-admin-notice-panel .lebd-nc-title{font-size:24px;font-weight:800;color:#101b75;margin:0 0 3px}
#lebd-admin-notice-panel .lebd-nc-subtitle{margin:0;color:#53627c;font-size:13px}
#lebd-admin-notice-panel .lebd-nc-categories{display:grid;grid-template-columns:repeat(9,minmax(0,1fr));gap:10px;padding:14px 18px;background:#f7faff;border-bottom:1px solid #e7edf6}
#lebd-admin-notice-panel .lebd-nc-category{border:1px solid #dce6f5;background:#fff;border-radius:12px;min-height:86px;padding:9px 5px;color:#172554;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;box-shadow:0 2px 5px rgba(20,50,100,.07);font-weight:700}
#lebd-admin-notice-panel .lebd-nc-category i{font-size:22px}
#lebd-admin-notice-panel .lebd-nc-category .count{font-size:12px;line-height:18px;min-width:25px;padding:0 7px;border-radius:20px;background:#eaf0fb;color:#172554}
#lebd-admin-notice-panel .lebd-nc-category.active{background:#0b4fe8;color:#fff;border-color:#0b4fe8}
#lebd-admin-notice-panel .lebd-nc-category.active .count{background:#fff;color:#0b4fe8}
#lebd-admin-notice-panel .lebd-nc-category[data-category="balance"] i{color:#009b9c}
#lebd-admin-notice-panel .lebd-nc-category[data-category="referral"] i{color:#13843c}
#lebd-admin-notice-panel .lebd-nc-category[data-category="withdraw"] i{color:#e11d48}
#lebd-admin-notice-panel .lebd-nc-category[data-category="payment"] i{color:#5530a8}
#lebd-admin-notice-panel .lebd-nc-category[data-category="order"] i{color:#ea580c}
#lebd-admin-notice-panel .lebd-nc-category[data-category="exam"] i{color:#a21caf}
#lebd-admin-notice-panel .lebd-nc-category[data-category="support"] i{color:#1d4ed8}
#lebd-admin-notice-panel .lebd-nc-category[data-category="general"] i{color:#dc2626}
#lebd-admin-notice-panel .lebd-nc-list{padding:14px 18px 18px}
#lebd-admin-notice-panel .lebd-nc-toolbar{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-bottom:12px}
#lebd-admin-notice-panel .lebd-nc-list-title{font-size:19px;font-weight:800;color:#101b75;margin:0}
#lebd-admin-notice-panel .lebd-nc-filters{display:flex;gap:9px}
#lebd-admin-notice-panel .lebd-nc-filters input,#lebd-admin-notice-panel .lebd-nc-filters select{height:38px;border:1px solid #dce5f2;border-radius:9px;padding:7px 10px;background:#fff;min-width:170px}
#lebd-admin-notice-panel .lebd-nc-table-wrap{overflow-x:auto}
#lebd-admin-notice-panel table{width:100%;border-collapse:collapse;font-size:13px}
#lebd-admin-notice-panel thead th{background:#edf3fc;color:#172554;padding:11px 9px;text-align:left;white-space:nowrap}
#lebd-admin-notice-panel tbody td{padding:9px;border-bottom:1px solid #edf1f7;vertical-align:middle}
#lebd-admin-notice-panel .notice-icon{width:42px;height:42px;border-radius:9px;background:#edf4ff;color:#0755d9;display:inline-flex;align-items:center;justify-content:center;font-size:19px}
#lebd-admin-notice-panel .notice-name{font-weight:800;color:#101b43}
#lebd-admin-notice-panel .notice-desc{font-size:12px;color:#596780;margin-top:2px;max-width:480px}
#lebd-admin-notice-panel .notice-pill{display:inline-block;border-radius:18px;padding:4px 10px;font-weight:700;font-size:12px;background:#e8f1ff;color:#0755d9;white-space:nowrap}
#lebd-admin-notice-panel .notice-pill.pending{background:#fff0c2;color:#c45a00}
#lebd-admin-notice-panel .notice-pill.new{background:#dcecff;color:#0755d9}
#lebd-admin-notice-panel .notice-pill.approved{background:#d8f8e4;color:#087a37}
#lebd-admin-notice-panel .notice-pill.system{background:#eee5ff;color:#5520bd}
#lebd-admin-notice-panel .notice-view{border:1px solid #0755e9;border-radius:8px;color:#0755e9;background:#fff;padding:6px 13px;font-weight:700;white-space:nowrap}
#lebd-admin-notice-panel .notice-view:hover{background:#0755e9;color:#fff}
#lebd-admin-notice-panel .lebd-nc-footer{display:flex;align-items:center;justify-content:space-between;padding-top:14px;color:#4a5873}
#lebd-admin-notice-panel .lebd-nc-pages{display:flex;gap:5px}
#lebd-admin-notice-panel .lebd-nc-pages button{border:1px solid #dce5f2;background:#fff;border-radius:7px;padding:6px 10px;color:#172554}
#lebd-admin-notice-panel .lebd-nc-pages button.active{background:#0755e9;color:#fff;border-color:#0755e9}
#lebd-admin-notice-panel .lebd-nc-empty{padding:30px;text-align:center;color:#6b7890}
#lebd-admin-notice-backdrop{display:none;position:fixed;inset:0;z-index:99989;background:rgba(10,22,55,.18)}
#lebd-admin-notice-backdrop.is-open{display:block}
@media(max-width:900px){#lebd-admin-notice-panel .lebd-nc-categories{grid-template-columns:repeat(5,minmax(0,1fr))}#lebd-admin-notice-panel .lebd-nc-toolbar{align-items:flex-start;flex-direction:column}#lebd-admin-notice-panel .lebd-nc-filters{width:100%}#lebd-admin-notice-panel .lebd-nc-filters input{flex:1;min-width:0}}
@media(max-width:560px){#lebd-admin-notice-panel{top:58px;width:calc(100vw - 12px);max-height:calc(100vh - 68px);border-radius:12px}#lebd-admin-notice-panel .lebd-nc-categories{grid-template-columns:repeat(3,minmax(0,1fr));gap:7px;padding:10px}#lebd-admin-notice-panel .lebd-nc-category{min-height:72px;font-size:12px}#lebd-admin-notice-panel .lebd-nc-list{padding:10px}#lebd-admin-notice-panel .lebd-nc-filters{flex-direction:column;width:100%}#lebd-admin-notice-panel .lebd-nc-filters input,#lebd-admin-notice-panel .lebd-nc-filters select{width:100%}#lebd-admin-notice-panel .lebd-nc-footer{align-items:flex-start;flex-direction:column;gap:10px}}
</style>
<div id="lebd-admin-notice-backdrop"></div>
<section id="lebd-admin-notice-panel" aria-hidden="true" aria-label="Admin Notice Center">
  <div class="lebd-nc-head">
    <h2 class="lebd-nc-title"><i class="fa fa-bell-o"></i> Admin Notice Center</h2>
    <p class="lebd-nc-subtitle">All admin notices — Balance, Referral, Withdraw, Payment, Order, Exam, Support &amp; General.</p>
  </div>
  <div class="lebd-nc-categories">
    <button type="button" class="lebd-nc-category active" data-category="all"><i class="fa fa-clone"></i><span>All Notices</span><span class="count" data-count="all">0</span></button>
    <button type="button" class="lebd-nc-category" data-category="balance"><i class="fa fa-money"></i><span>Balance</span><span class="count" data-count="balance">0</span></button>
    <button type="button" class="lebd-nc-category" data-category="referral"><i class="fa fa-users"></i><span>Referral</span><span class="count" data-count="referral">0</span></button>
    <button type="button" class="lebd-nc-category" data-category="withdraw"><i class="fa fa-upload"></i><span>Withdraw</span><span class="count" data-count="withdraw">0</span></button>
    <button type="button" class="lebd-nc-category" data-category="payment"><i class="fa fa-credit-card"></i><span>Payment</span><span class="count" data-count="payment">0</span></button>
    <button type="button" class="lebd-nc-category" data-category="order"><i class="fa fa-shopping-cart"></i><span>Order</span><span class="count" data-count="order">0</span></button>
    <button type="button" class="lebd-nc-category" data-category="exam"><i class="fa fa-graduation-cap"></i><span>Exam</span><span class="count" data-count="exam">0</span></button>
    <button type="button" class="lebd-nc-category" data-category="support"><i class="fa fa-headphones"></i><span>Support</span><span class="count" data-count="support">0</span></button>
    <button type="button" class="lebd-nc-category" data-category="general"><i class="fa fa-bullhorn"></i><span>General</span><span class="count" data-count="general">0</span></button>
  </div>
  <div class="lebd-nc-list">
    <div class="lebd-nc-toolbar">
      <h3 class="lebd-nc-list-title" id="lebd-nc-list-title">All Notices</h3>
      <div class="lebd-nc-filters">
        <input type="search" id="lebd-nc-search" placeholder="Search notices..." autocomplete="off">
        <select id="lebd-nc-period" aria-label="Filter by time"><option value="all">All Time</option><option value="today">Today</option><option value="7days">Last 7 Days</option><option value="30days">Last 30 Days</option></select>
      </div>
    </div>
    <div class="lebd-nc-table-wrap"><table>
      <thead><tr><th>#</th><th colspan="2">Notice</th><th>Category</th><th>Status</th><th>Time</th><th>Action</th></tr></thead>
      <tbody id="lebd-nc-rows"><tr><td colspan="7" class="lebd-nc-empty">Open the bell to load notices.</td></tr></tbody>
    </table></div>
    <div class="lebd-nc-footer"><span id="lebd-nc-summary">Notices</span><div class="lebd-nc-pages" id="lebd-nc-pages"></div></div>
  </div>
</section>
<script>
(function(){
 const toggle=document.getElementById('lebd-admin-notice-toggle'),panel=document.getElementById('lebd-admin-notice-panel'),backdrop=document.getElementById('lebd-admin-notice-backdrop');
 if(!toggle||!panel||!backdrop)return;
 const endpoint=@json(route('admin.notice-center.data')),rows=document.getElementById('lebd-nc-rows'),search=document.getElementById('lebd-nc-search'),period=document.getElementById('lebd-nc-period'),title=document.getElementById('lebd-nc-list-title'),summary=document.getElementById('lebd-nc-summary'),pages=document.getElementById('lebd-nc-pages');
 let category='all',page=1,timer=null,loading=false;
 const labels={all:'All Notices',balance:'Balance',referral:'Referral',withdraw:'Withdraw',payment:'Payment',order:'Order',exam:'Exam',support:'Support',general:'General'};
 const icons={wallet:'fa-money',users:'fa-users',withdraw:'fa-upload','credit-card':'fa-credit-card','shopping-cart':'fa-shopping-cart','graduation-cap':'fa-graduation-cap',headset:'fa-headphones',bullhorn:'fa-bullhorn',bell:'fa-bell-o'};
 const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
 function openPanel(){panel.classList.add('is-open');backdrop.classList.add('is-open');panel.setAttribute('aria-hidden','false');toggle.setAttribute('aria-expanded','true');load();}
 function closePanel(){panel.classList.remove('is-open');backdrop.classList.remove('is-open');panel.setAttribute('aria-hidden','true');toggle.setAttribute('aria-expanded','false');}
 toggle.addEventListener('click',e=>{e.preventDefault();panel.classList.contains('is-open')?closePanel():openPanel();});
 backdrop.addEventListener('click',closePanel);document.addEventListener('keydown',e=>{if(e.key==='Escape')closePanel();});
 panel.addEventListener('click',e=>{
  const cat=e.target.closest('[data-category]');if(cat){category=cat.dataset.category;page=1;panel.querySelectorAll('.lebd-nc-category').forEach(x=>x.classList.toggle('active',x===cat));title.textContent=labels[category];load();return;}
  const pg=e.target.closest('[data-page]');if(pg){page=Number(pg.dataset.page)||1;load();}
 });
 search.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(()=>{page=1;load();},250);});period.addEventListener('change',()=>{page=1;load();});
 function statusClass(s){s=String(s||'').toLowerCase();if(s.includes('pending'))return'pending';if(s==='new')return'new';if(s.includes('approv'))return'approved';if(s==='system')return'system';return'';}
 async function load(){
  if(loading)return;loading=true;rows.innerHTML='<tr><td colspan="7" class="lebd-nc-empty"><i class="fa fa-spinner fa-spin"></i> Loading notices...</td></tr>';
  const params=new URLSearchParams({category,search:search.value.trim(),period:period.value,page});
  try{
   const response=await fetch(endpoint+'?'+params.toString(),{credentials:'same-origin',cache:'no-store',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}});
   if(!response.ok)throw new Error('Notice list could not be loaded ('+response.status+').');
   const data=await response.json();
   Object.keys(data.counts||{}).forEach(k=>{const el=panel.querySelector('[data-count="'+k+'"]');if(el)el.textContent=data.counts[k];});
   if(!data.items.length)rows.innerHTML='<tr><td colspan="7" class="lebd-nc-empty">No notices found for this filter.</td></tr>';
   else rows.innerHTML=data.items.map((item,i)=>'<tr><td>'+((data.page-1)*data.per_page+i+1)+'</td><td style="width:48px"><span class="notice-icon"><i class="fa '+(icons[item.icon]||icons.bell)+'"></i></span></td><td><div class="notice-name">'+esc(item.title)+'</div><div class="notice-desc">'+esc(item.description)+'</div></td><td><span class="notice-pill">'+esc(labels[item.category]||item.category)+'</span></td><td><span class="notice-pill '+statusClass(item.status)+'">'+esc(item.status)+'</span></td><td style="white-space:nowrap"><i class="fa fa-clock-o"></i> '+esc(item.time)+'</td><td><a class="notice-view" href="'+esc(item.url)+'"><i class="fa fa-eye"></i> View</a></td></tr>').join('');
   summary.textContent='Showing '+(data.total?(data.page-1)*data.per_page+1:0)+' – '+Math.min(data.page*data.per_page,data.total)+' of '+data.total+' notices';
   pages.innerHTML='';const last=data.last_page||1;
   if(last>1){const add=(label,n,active)=>{const b=document.createElement('button');b.type='button';b.textContent=label;b.dataset.page=n;if(active)b.className='active';pages.appendChild(b);};if(data.page>1)add('‹',data.page-1,false);for(let n=Math.max(1,data.page-2);n<=Math.min(last,data.page+2);n++)add(String(n),n,n===data.page);if(data.page<last)add('›',data.page+1,false);}
  }catch(error){rows.innerHTML='<tr><td colspan="7" class="lebd-nc-empty">'+esc(error.message)+'</td></tr>';summary.textContent='';}
  finally{loading=false;}
 }
})();
</script>
