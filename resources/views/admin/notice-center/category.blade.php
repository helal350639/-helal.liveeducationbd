@extends('dashboard')
@php
    $noticeTotal = $noticeTotal ?? 0;
    $noticeCounts = $noticeCounts ?? ['all' => $noticeTotal];
    $noticeStats = $noticeStats ?? ['total' => $noticeTotal, 'pending' => 0, 'unread' => 0, 'high' => 0];
@endphp
@section('title', $categoryTitle . ' Notices')
@section('content')
<style>
.lebd-nc-category-page{--ink:#172554;--muted:#64748b;--line:#dce6f3;box-sizing:border-box;width:100%;min-height:calc(100vh - 55px);padding:22px;background:linear-gradient(135deg,#f3f7ff 0%,#eaf1ff 100%);color:var(--ink)}
.lebd-nc-category-page *{box-sizing:border-box}
.lebd-nc-category-card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:18px 20px;box-shadow:0 4px 13px rgba(23,55,105,.07)}
.lebd-nc-category-toolbar{display:flex;justify-content:space-between;align-items:center;gap:14px;margin-bottom:15px}
.lebd-nc-category-toolbar h1{font-size:21px;line-height:1.3;font-weight:850;color:#101b75;margin:0}
.lebd-nc-category-controls{display:flex;gap:10px;align-items:center;flex-wrap:wrap;justify-content:flex-end}
.lebd-nc-category-controls input,.lebd-nc-category-controls select{height:44px;border:1px solid var(--line);border-radius:10px;padding:8px 12px;background:#fff;min-width:200px;color:#26334f}
.lebd-nc-read-buttons{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.lebd-nc-read-btn{height:44px;padding:0 14px;border:1px solid #cfdcf1;border-radius:12px;background:#fff;color:#1e2c56;font-weight:700;cursor:pointer;box-shadow:0 2px 6px rgba(15,23,42,.04);transition:all .18s ease}
.lebd-nc-read-btn:hover{border-color:#8fb3ff;transform:translateY(-1px)}
.lebd-nc-read-btn.active{background:linear-gradient(135deg,#1f6fe5 0%,#2958ff 100%);color:#fff;border-color:#2958ff;box-shadow:0 8px 18px rgba(41,88,255,.2)}
.lebd-nc-category-table-wrap{overflow-x:auto}
.lebd-nc-category-table{width:100%;border-collapse:collapse;font-size:13px}
.lebd-nc-category-table th{background:#edf3fc;color:#172554;padding:14px 11px;text-align:left;white-space:nowrap}
.lebd-nc-category-table td{padding:12px 11px;border-bottom:1px solid #edf1f7;vertical-align:middle}
.lebd-nc-category-table tbody tr:hover td{background:#f8fbff}
.lebd-nc-category-icon{width:46px;height:46px;border-radius:11px;background:#edf4ff;color:#0755d9;display:inline-flex;align-items:center;justify-content:center;font-size:20px}
.lebd-nc-category-name{font-weight:800;color:#101b43}.lebd-nc-category-desc{font-size:12px;color:#596780;margin-top:4px;max-width:650px}
.lebd-nc-category-pill{display:inline-block;border-radius:18px;padding:6px 11px;font-weight:750;font-size:12px;background:#e8f1ff;color:#0755d9;white-space:nowrap}
.lebd-nc-category-pill.pending{background:#fff0c2;color:#c45a00}.lebd-nc-category-pill.new{background:#dcecff;color:#0755d9}.lebd-nc-category-pill.approved{background:#d8f8e4;color:#087a37}.lebd-nc-category-pill.read{background:#d8f8e4;color:#087a37}.lebd-nc-category-pill.unread{background:#ffe4e8;color:#c02645}
.lebd-nc-category-view{display:inline-block;border:1px solid #0755e9;border-radius:8px;color:#0755e9;background:#fff;padding:8px 14px;font-weight:750;white-space:nowrap;text-decoration:none!important}
.lebd-nc-category-view:hover{background:#0755e9;color:#fff}
.lebd-nc-category-empty{padding:40px!important;text-align:center;color:#6b7890}
.lebd-nc-category-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;padding-top:15px;color:#4a5873}
.lebd-nc-category-pages{display:flex;gap:5px}.lebd-nc-category-pages button{border:1px solid var(--line);background:#fff;border-radius:7px;padding:7px 11px;color:#172554;cursor:pointer}.lebd-nc-category-pages button.active{background:#0755e9;color:#fff;border-color:#0755e9}
.lebd-nc-category-back{display:inline-flex;align-items:center;gap:7px;color:#0755d9;text-decoration:none;font-weight:700;margin-bottom:13px}
@media(max-width:700px){.lebd-nc-category-page{padding:12px 9px 22px}.lebd-nc-category-card{padding:12px}.lebd-nc-category-toolbar{align-items:flex-start;flex-direction:column}.lebd-nc-category-controls{width:100%;flex-direction:column}.lebd-nc-category-controls input,.lebd-nc-category-controls select,.lebd-nc-read-buttons{width:100%;min-width:0}.lebd-nc-read-buttons{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}.lebd-nc-read-btn{width:100%}.lebd-nc-category-table{min-width:850px}.lebd-nc-category-footer{align-items:flex-start;flex-direction:column}}
</style>
<div class="lebd-nc-category-page">
  <a class="lebd-nc-category-back" href="{{ route('admin.notice-center') }}"><i class="fa fa-arrow-left"></i> Back to Notice Center</a>
  <section class="lebd-nc-category-card">
    <div class="lebd-nc-category-toolbar">
      <h1>{{ $categoryTitle }}</h1>
      <div class="lebd-nc-category-controls">
        <input type="search" id="lebd-ncc-search" placeholder="Search notices..." autocomplete="off">
        <select id="lebd-ncc-period" aria-label="Filter by time">
          <option value="all">All Time</option><option value="today">Today</option><option value="7days">Last 7 Days</option><option value="30days">Last 30 Days</option>
        </select>
        <div class="lebd-nc-read-buttons" id="lebd-ncc-read-status" aria-label="Filter by read status">
          <button type="button" class="lebd-nc-read-btn active" data-read="all">All Read Status</button>
          <button type="button" class="lebd-nc-read-btn" data-read="unread">Unread Only</button>
          <button type="button" class="lebd-nc-read-btn" data-read="read">Read Only</button>
        </div>
      </div>
    </div>
    <div class="lebd-nc-category-table-wrap">
      <table class="lebd-nc-category-table">
        <thead><tr><th>#</th><th colspan="2">Notice</th><th>Category</th><th>Status</th><th>Read Status</th><th>Time</th><th>Action</th></tr></thead>
        <tbody id="lebd-ncc-rows"><tr><td colspan="8" class="lebd-nc-category-empty"><i class="fa fa-spinner fa-spin"></i> Loading notices...</td></tr></tbody>
      </table>
    </div>
    <div class="lebd-nc-category-footer"><span id="lebd-ncc-summary">Loading...</span><div class="lebd-nc-category-pages" id="lebd-ncc-pages"></div></div>
  </section>
</div>
<script>
(function(){
 const endpoint=@json(route('admin.notice-center.data'));
 const readEndpoint=@json(route('admin.notice-center.read'));
 const csrf=@json(csrf_token());
 const category=@json($category);
 const rows=document.getElementById('lebd-ncc-rows'),search=document.getElementById('lebd-ncc-search'),period=document.getElementById('lebd-ncc-period'),readStatusWrap=document.getElementById('lebd-ncc-read-status');
 const readButtons=Array.from(readStatusWrap.querySelectorAll('[data-read]'));
 let readStatus='all';
 const summary=document.getElementById('lebd-ncc-summary'),pages=document.getElementById('lebd-ncc-pages');
 const label=@json($categoryTitle);
 let page=1,timer=null,loading=false;
 const noticeFilter=@json($noticeFilter ?? 'all');
 const initialReadStatus=@json($readStatusFilter ?? 'all');
 readStatus=initialReadStatus;
 readButtons.forEach(btn=>btn.classList.toggle('active',btn.dataset.read===readStatus));
 const icons={wallet:'fa-money',users:'fa-users',withdraw:'fa-upload','credit-card':'fa-credit-card','shopping-cart':'fa-shopping-cart',bell:'fa-bell-o',headset:'fa-headphones','graduation-cap':'fa-graduation-cap','user-plus':'fa-user-plus','file-text':'fa-file-text-o',bullhorn:'fa-bullhorn'}; 
 const labels={balance:'Balance Approval',referral:'Referral',withdraw:'Withdraw',payment:'Payment',order:'Orders',complain:'Complain / অভিযোগ',support:'Help Line / Support',exam_alert:'Exam Alert',live_exam:'Live Exam',exam_result:'Exam Result',new_student:'New Student',question_paper:'Question & Paper',system_notice:'System Notice'};
 const esc=v=>String(v??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));
 function statusClass(s){s=String(s||'').toLowerCase();if(s.includes('pending'))return'pending';if(s==='new')return'new';if(s.includes('approv'))return'approved';return'';}
 async function load(){
  if(loading)return;loading=true;
  const params=new URLSearchParams({category,filter:noticeFilter,read_status:readStatus,search:search.value.trim(),period:period.value,page});
  try{
   const response=await fetch(endpoint+'?'+params.toString(),{credentials:'same-origin',cache:'no-store',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}});
   if(!response.ok)throw new Error('Notice list could not be loaded ('+response.status+').');
   const data=await response.json();
   if(!data.items.length)rows.innerHTML='<tr><td colspan="8" class="lebd-nc-category-empty">No '+esc(label)+' notices found.</td></tr>';
   else rows.innerHTML=data.items.map((item,i)=>'<tr><td>'+((data.page-1)*data.per_page+i+1)+'</td><td style="width:58px"><span class="lebd-nc-category-icon"><i class="fa '+(icons[item.icon]||icons.bell)+'"></i></span></td><td><div class="lebd-nc-category-name">'+esc(item.title)+'</div><div class="lebd-nc-category-desc">'+esc(item.description)+'</div></td><td><span class="lebd-nc-category-pill">'+esc(labels[item.category]||label)+'</span></td><td><span class="lebd-nc-category-pill '+statusClass(item.status)+'">'+esc(item.status)+'</span></td><td><span class="lebd-nc-category-pill '+(item.is_read?'read':'unread')+'"><i class="fa '+(item.is_read?'fa-check-circle':'fa-envelope')+'"></i> '+(item.is_read?'Read':'Unread')+'</span></td><td style="white-space:nowrap"><i class="fa fa-clock-o"></i> '+esc(item.time)+'</td><td><a class="lebd-nc-category-view" data-notice-key="'+esc(item.key)+'" href="'+esc(item.url)+'"><i class="fa fa-eye"></i> View</a></td></tr>').join('');
   summary.textContent='Showing '+(data.total?(data.page-1)*data.per_page+1:0)+' – '+Math.min(data.page*data.per_page,data.total)+' of '+data.total+' notices';
   pages.innerHTML='';const last=data.last_page||1;
   if(last>1){const add=(text,n,active)=>{const b=document.createElement('button');b.type='button';b.textContent=text;b.dataset.page=n;if(active)b.className='active';pages.appendChild(b);};if(data.page>1)add('‹',data.page-1,false);for(let n=Math.max(1,data.page-2);n<=Math.min(last,data.page+2);n++)add(String(n),n,n===data.page);if(data.page<last)add('›',data.page+1,false);}
  }catch(error){rows.innerHTML='<tr><td colspan="8" class="lebd-nc-category-empty">'+esc(error.message)+'</td></tr>';summary.textContent='';}
  finally{loading=false;}
 }
 pages.addEventListener('click',e=>{const b=e.target.closest('[data-page]');if(b){page=Number(b.dataset.page)||1;load();}});
 rows.addEventListener('click',async e=>{
  const link=e.target.closest('a.lebd-nc-category-view');if(!link)return;e.preventDefault();
  const key=link.dataset.noticeKey,targetUrl=link.href;if(!key){window.location.href=targetUrl;return;}
  link.style.opacity='.55';link.style.pointerEvents='none';
  try{const response=await fetch(readEndpoint,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf,'X-Requested-With':'XMLHttpRequest'},body:JSON.stringify({key})});if(!response.ok)throw new Error('Could not update notice read status.');window.location.href=targetUrl;}
  catch(err){link.style.opacity='1';link.style.pointerEvents='auto';alert(err.message);}
 });
 search.addEventListener('input',()=>{clearTimeout(timer);timer=setTimeout(()=>{page=1;load();},250);});
 period.addEventListener('change',()=>{page=1;load();});
 readStatusWrap.addEventListener('click',e=>{const btn=e.target.closest('[data-read]');if(!btn)return;readStatus=btn.dataset.read||'all';readButtons.forEach(item=>item.classList.toggle('active',item===btn));page=1;load();});
 load();setInterval(()=>{if(!document.hidden){page=1;load();}},30000);
})();
</script>
@endsection
