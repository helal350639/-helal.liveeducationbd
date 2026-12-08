@extends('dashboard')
@section('title', 'Admin Notice Center')
@section('content')
<style>
.lebd-nc-page{--blue:#0b50e8;--navy:#101b75;--ink:#172554;--muted:#64748b;--line:#dce6f3;box-sizing:border-box;width:100%;min-height:calc(100vh - 55px);padding:20px;background:linear-gradient(135deg,#f5f7ff 0%,#edf2ff 48%,#f2f4ff 100%);color:var(--ink);position:relative;isolation:isolate;overflow:hidden}
.lebd-nc-page:before{content:"";position:absolute;z-index:-1;pointer-events:none;inset:0 0 auto;height:180px;background:radial-gradient(ellipse at 72% 0%,rgba(172,119,255,.22),transparent 42%),radial-gradient(ellipse at 45% 0%,rgba(104,155,255,.16),transparent 48%)}
.lebd-nc-page *{box-sizing:border-box}
.lebd-nc-head{margin:2px 0 17px}.lebd-nc-head h1{font-size:28px;line-height:1.2;font-weight:850;color:var(--navy);margin:0 0 5px}.lebd-nc-head h1 i{margin-right:9px}.lebd-nc-head p{margin:0 0 0 39px;color:#53627c;font-size:13px}
.lebd-nc-dashboard-layout{display:grid;grid-template-columns:minmax(0,1fr) 286px;gap:17px;align-items:start}.lebd-nc-main-column{min-width:0}.lebd-nc-side-column{display:flex;flex-direction:column;gap:14px;position:sticky;top:14px}
.lebd-nc-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px;margin:0 0 18px}.lebd-nc-stat{display:flex;align-items:center;gap:11px;min-height:82px;padding:11px 13px;background:linear-gradient(145deg,#fff,#f7f9ff);border:1px solid #dce6f6;border-radius:15px;box-shadow:0 5px 13px rgba(35,66,135,.09),inset 0 1px 0 rgba(255,255,255,.95)}.lebd-nc-stat-icon{width:49px;height:49px;flex:0 0 49px;display:flex;align-items:center;justify-content:center;border-radius:12px;background:linear-gradient(145deg,#eaf5ff,#d9ebff);color:#1260d9;font-size:24px;box-shadow:inset 0 2px 4px rgba(255,255,255,.9),0 3px 7px rgba(31,95,190,.12)}.lebd-nc-stat.pending .lebd-nc-stat-icon{background:linear-gradient(145deg,#fff0f2,#ffdfe6);color:#d21f37}.lebd-nc-stat.unread .lebd-nc-stat-icon{background:linear-gradient(145deg,#f5edff,#e8d9ff);color:#6425c7}.lebd-nc-stat.high .lebd-nc-stat-icon{background:linear-gradient(145deg,#fff1f0,#ffdfdc);color:#d21f37}.lebd-nc-stat-label{font-size:12px;color:#26334f;font-weight:750;white-space:nowrap}.lebd-nc-stat-value{font-size:25px;line-height:1.12;color:var(--navy);font-weight:900;margin-top:3px;font-variant-numeric:tabular-nums}.lebd-nc-stat.pending .lebd-nc-stat-value,.lebd-nc-stat.high .lebd-nc-stat-value{color:#b91c2c}
.lebd-nc-section-title{display:flex;align-items:center;gap:12px;font-size:18px;font-weight:900;color:var(--navy);margin:3px 0 11px}.lebd-nc-section-title:after{content:"";height:2px;flex:1;background:linear-gradient(90deg,#7c3aed 0%,#c4b5fd 55%,rgba(196,181,253,0) 100%);border-radius:3px}
.lebd-nc-finance-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px;margin-bottom:19px}.lebd-nc-module-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:4px}
.lebd-nc-category,.lebd-nc-module{position:relative;text-decoration:none!important;appearance:none;width:100%;min-width:0;min-height:118px;padding:13px 10px 11px;border:1px solid rgba(211,222,242,.95);border-radius:17px;background:linear-gradient(145deg,#fff 0%,#f8fbff 100%);color:var(--ink);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;box-shadow:0 7px 13px rgba(42,67,128,.10),inset 0 2px 3px rgba(255,255,255,.98),inset 0 -2px 3px rgba(98,125,180,.035);font-weight:850;cursor:pointer;transition:transform .16s,box-shadow .16s,border-color .16s;text-align:center;overflow:hidden}.lebd-nc-category:hover,.lebd-nc-module:hover{transform:translateY(-2px);box-shadow:0 10px 18px rgba(42,67,128,.16),inset 0 2px 3px rgba(255,255,255,.95);border-color:#a9c3f5}.lebd-nc-category i,.lebd-nc-module i{font-size:27px;line-height:1.1;text-shadow:0 2px 3px rgba(0,0,0,.08)}.lebd-nc-button-label{display:block!important;visibility:visible!important;opacity:1!important;color:#172554!important;font-size:14px;line-height:1.25;font-weight:850;text-align:center;white-space:normal}.lebd-nc-category .count,.lebd-nc-module .count{min-width:39px;padding:4px 10px;text-align:center;border-radius:22px;background:rgba(232,240,255,.95);color:#14265c;font-size:12px;font-weight:900;font-variant-numeric:tabular-nums;box-shadow:inset 0 1px 2px rgba(255,255,255,.95),0 2px 4px rgba(33,57,105,.08)}
.lebd-nc-category.active,.lebd-nc-module.active{background:linear-gradient(145deg,#1464f5 0%,#0643d0 100%);border-color:#0750e8;color:#fff;box-shadow:0 9px 17px rgba(11,79,232,.28),inset 0 2px 3px rgba(255,255,255,.25),inset 0 -3px 5px rgba(0,22,105,.18)}.lebd-nc-category.active .count,.lebd-nc-module.active .count{background:#fff;color:#0b4fe8}.lebd-nc-category.active .lebd-nc-button-label,.lebd-nc-module.active .lebd-nc-button-label{color:#fff!important}
/* Pastel 3D button finishes: retain the approved module colour identity. */
.lebd-nc-category[data-category="all"]{background:linear-gradient(145deg,#29a9ff,#0750df);border-color:#1784f2;box-shadow:0 8px 16px rgba(15,93,224,.25),inset 0 2px 3px rgba(255,255,255,.35),inset 0 -4px 6px rgba(0,35,130,.17)}.lebd-nc-category[data-category="all"] .lebd-nc-button-label{color:#fff!important}.lebd-nc-category[data-category="all"] .count{background:#fff;color:#0848cb}
.lebd-nc-category[data-category="balance"]{background:linear-gradient(145deg,#fff 0%,#eaf5ff 100%);box-shadow:0 7px 13px rgba(39,105,200,.15),inset 0 -3px 4px rgba(70,137,225,.10)}.lebd-nc-category[data-category="balance"] i{color:#159ee9}
.lebd-nc-category[data-category="referral"]{background:linear-gradient(145deg,#fff 0%,#e2fff5 100%);box-shadow:0 7px 13px rgba(21,153,117,.15),inset 0 -3px 4px rgba(37,181,143,.12)}.lebd-nc-category[data-category="referral"] i{color:#159447}
.lebd-nc-category[data-category="withdraw"]{background:linear-gradient(145deg,#fff 0%,#fff0e2 100%);box-shadow:0 7px 13px rgba(222,126,49,.15),inset 0 -3px 4px rgba(240,157,81,.12)}.lebd-nc-category[data-category="withdraw"] i{color:#e85b12}
.lebd-nc-category[data-category="payment"]{background:linear-gradient(145deg,#fff 0%,#f0eaff 100%);box-shadow:0 7px 13px rgba(126,74,214,.15),inset 0 -3px 4px rgba(154,113,231,.12)}.lebd-nc-category[data-category="payment"] i{color:#6334bd}
.lebd-nc-category[data-category="order"]{background:linear-gradient(145deg,#fff 0%,#fff0e4 100%);box-shadow:0 7px 13px rgba(226,126,45,.16),inset 0 -3px 4px rgba(236,155,78,.12)}.lebd-nc-category[data-category="order"] i{color:#e66b0a}
.lebd-nc-module[data-category="complain"]{background:linear-gradient(145deg,#fff 0%,#e9f3ff 100%);box-shadow:0 7px 13px rgba(49,105,207,.15),inset 0 -3px 4px rgba(88,143,231,.11)}.lebd-nc-module[data-category="complain"] i{color:#2563eb}
.lebd-nc-module[data-category="support"]{background:linear-gradient(145deg,#fff 0%,#e1fff6 100%);box-shadow:0 7px 13px rgba(17,155,135,.15),inset 0 -3px 4px rgba(48,183,159,.12)}.lebd-nc-module[data-category="support"] i{color:#0d9b8d}
.lebd-nc-module[data-category="exam_alert"]{background:linear-gradient(145deg,#fff 0%,#ffe9f1 100%);box-shadow:0 7px 13px rgba(223,83,137,.16),inset 0 -3px 4px rgba(234,115,161,.12)}.lebd-nc-module[data-category="exam_alert"] i{color:#e51f63}
.lebd-nc-module[data-category="live_exam"]{background:linear-gradient(145deg,#fff 0%,#f0eaff 100%);box-shadow:0 7px 13px rgba(136,85,213,.16),inset 0 -3px 4px rgba(161,119,224,.12)}.lebd-nc-module[data-category="live_exam"] i{color:#db2777}
.lebd-nc-module[data-category="exam_result"]{background:linear-gradient(145deg,#fff 0%,#eaf3ff 100%);box-shadow:0 7px 13px rgba(53,112,216,.15),inset 0 -3px 4px rgba(93,147,230,.12)}.lebd-nc-module[data-category="exam_result"] i{color:#16a6a2}
.lebd-nc-module[data-category="new_student"]{background:linear-gradient(145deg,#fff 0%,#e2fff5 100%);box-shadow:0 7px 13px rgba(21,153,117,.15),inset 0 -3px 4px rgba(37,181,143,.12)}.lebd-nc-module[data-category="new_student"] i{color:#1598bd}
.lebd-nc-module[data-category="question_paper"]{background:linear-gradient(145deg,#fff 0%,#eaf3ff 100%);box-shadow:0 7px 13px rgba(53,112,216,.15),inset 0 -3px 4px rgba(93,147,230,.12)}.lebd-nc-module[data-category="question_paper"] i{color:#2563eb}
.lebd-nc-module[data-category="system_notice"]{background:linear-gradient(145deg,#fff 0%,#ffeaf1 100%);box-shadow:0 7px 13px rgba(223,83,137,.16),inset 0 -3px 4px rgba(234,115,161,.12)}.lebd-nc-module[data-category="system_notice"] i{color:#db2777}
.lebd-nc-category.active i,.lebd-nc-module.active i{color:#fff!important}
.lebd-nc-new-badge{position:absolute;top:9px;right:9px;display:inline-flex;align-items:center;gap:4px;padding:4px 8px;border-radius:20px;background:linear-gradient(145deg,#fff,#f7eaff);color:#9d00b8;font-size:10px;line-height:1;font-weight:900;box-shadow:0 3px 7px rgba(105,55,150,.18),inset 0 1px 2px #fff;white-space:nowrap}.lebd-nc-new-badge i{font-size:10px;color:#ef4444!important;text-shadow:none}.lebd-nc-new-badge[hidden]{display:none!important}.lebd-nc-category.active .lebd-nc-new-badge,.lebd-nc-module.active .lebd-nc-new-badge{background:#fff;color:#0646cf}
.lebd-nc-side-card{background:linear-gradient(145deg,#fff,#f8faff);border:1px solid var(--line);border-radius:16px;padding:13px 12px;box-shadow:0 6px 15px rgba(35,66,135,.10),inset 0 1px 0 #fff}.lebd-nc-side-title{display:flex;align-items:center;gap:9px;font-size:17px;font-weight:900;color:var(--navy);padding:2px 5px 12px;border-bottom:1px solid #e4ebf5;margin:0 0 8px}.lebd-nc-side-title i{font-size:19px}.lebd-nc-side-link{display:flex;align-items:center;gap:9px;width:100%;padding:7px 9px;border-radius:9px;color:#172554!important;text-decoration:none!important;font-size:12px;font-weight:750;line-height:1.25;transition:background .15s}.lebd-nc-side-link:hover,.lebd-nc-side-link.active{background:#e5efff}.lebd-nc-side-link .side-icon{width:20px;text-align:center;font-size:15px;flex:0 0 20px}.lebd-nc-side-link .side-count{margin-left:auto;min-width:29px;text-align:center;border-radius:16px;padding:3px 7px;background:#eaf0fc;color:#172554;font-size:11px;font-weight:900}.lebd-nc-side-divider{height:1px;background:#e7edf6;margin:7px 2px}.lebd-nc-quick-link{display:flex;align-items:center;gap:9px;padding:9px 10px;margin-top:7px;border-radius:10px;text-decoration:none!important;color:#14234d!important;font-size:12px;font-weight:850;box-shadow:inset 0 1px 0 rgba(255,255,255,.9),0 3px 7px rgba(38,67,120,.07);transition:transform .15s,box-shadow .15s}.lebd-nc-quick-link:hover{transform:translateY(-1px);box-shadow:0 5px 10px rgba(38,67,120,.12)}.lebd-nc-quick-link i{font-size:17px;width:20px;text-align:center}.lebd-nc-quick-link .fa-chevron-right{margin-left:auto;font-size:12px}.lebd-nc-quick-link.balance{background:linear-gradient(100deg,#e2faed,#d7f5e5);color:#087a43!important}.lebd-nc-quick-link.withdraw{background:linear-gradient(100deg,#f0eaff,#e8ddff);color:#5324b7!important}.lebd-nc-quick-link.support{background:linear-gradient(100deg,#e3f3ff,#d9edff);color:#0755c7!important}.lebd-nc-quick-link.announcement{background:linear-gradient(100deg,#e3f1ff,#d6eaff);color:#0755c7!important}
@media(max-width:1200px){.lebd-nc-dashboard-layout{grid-template-columns:minmax(0,1fr) 260px;gap:12px}.lebd-nc-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.lebd-nc-finance-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.lebd-nc-module-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:760px){.lebd-nc-dashboard-layout{grid-template-columns:1fr}.lebd-nc-side-column{position:static;display:grid;grid-template-columns:1fr}.lebd-nc-page{padding:12px 9px 22px}.lebd-nc-head h1{font-size:23px}.lebd-nc-head p{margin-left:0}.lebd-nc-stats{gap:8px}.lebd-nc-stat{min-height:73px;padding:8px}.lebd-nc-stat-icon{width:38px;height:38px;flex-basis:38px;font-size:18px}.lebd-nc-stat-value{font-size:20px}.lebd-nc-finance-grid,.lebd-nc-module-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}.lebd-nc-category,.lebd-nc-module{min-height:105px;padding:10px 5px}.lebd-nc-category i,.lebd-nc-module i{font-size:23px}.lebd-nc-button-label{font-size:12px}.lebd-nc-new-badge{top:6px;right:5px;font-size:9px;padding:3px 6px}}
@media(max-width:390px){.lebd-nc-stats{grid-template-columns:repeat(2,minmax(0,1fr))}.lebd-nc-finance-grid,.lebd-nc-module-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
</style>
<div class="lebd-nc-page">
  <header class="lebd-nc-head">
    <h1><i class="fa fa-bell-o"></i> Admin Notice Center</h1>
    <p>All important notices and action-required items for admins.</p>
  </header>

  <div class="lebd-nc-dashboard-layout">
   <main class="lebd-nc-main-column">
    <section class="lebd-nc-stats" aria-label="Notice summary">
      <div class="lebd-nc-stat total"><div class="lebd-nc-stat-icon"><i class="fa fa-clone"></i></div><div><div class="lebd-nc-stat-label">Total Notices</div><div class="lebd-nc-stat-value" id="lebd-nc-stat-total">{{ $noticeStats['total'] ?? $noticeTotal }}</div></div></div>
      <div class="lebd-nc-stat pending"><div class="lebd-nc-stat-icon"><i class="fa fa-clipboard-check"></i></div><div><div class="lebd-nc-stat-label">Pending Actions</div><div class="lebd-nc-stat-value" id="lebd-nc-stat-pending">{{ $noticeStats['pending'] ?? 0 }}</div></div></div>
      <div class="lebd-nc-stat unread"><div class="lebd-nc-stat-icon"><i class="fa fa-envelope-o"></i></div><div><div class="lebd-nc-stat-label">Unread</div><div class="lebd-nc-stat-value" id="lebd-nc-stat-unread">{{ $noticeStats['unread'] ?? $noticeTotal }}</div></div></div>
      <div class="lebd-nc-stat high"><div class="lebd-nc-stat-icon"><i class="fa fa-exclamation-triangle"></i></div><div><div class="lebd-nc-stat-label">High Priority</div><div class="lebd-nc-stat-value" id="lebd-nc-stat-high">{{ $noticeStats['high'] ?? 0 }}</div></div></div>
    </section>

    <h2 class="lebd-nc-section-title">Balance &amp; Transaction Notices</h2>
    <section class="lebd-nc-finance-grid" aria-label="Balance and transaction notice categories">
      @php
        $financeMeta = [
          'all'=>['All Notices','fa-clone'],
          'balance'=>['Cost/income add Approval','fa-money'],
          'referral'=>['Referral Income Details','fa-users'],
          'withdraw'=>['Referral Withdraw Request','fa-upload'],
          'payment'=>['Payment','fa-credit-card'],
          'order'=>['all Pakage Orders','fa-shopping-cart']
        ];
      @endphp
      @foreach($financeMeta as $key=>$meta)
        <a class="lebd-nc-category {{ $key === 'all' ? 'active' : '' }}" data-category="{{ $key }}" href="{{ route('admin.notice-center.category', $key) }}">
          <i class="fa {{ $meta[1] }}"></i><span class="lebd-nc-button-label">{{ $meta[0] }}</span>
          <span class="count" data-count="{{ $key }}">{{ $noticeCounts[$key] ?? 0 }}</span>
          <span class="lebd-nc-new-badge" data-new-badge="{{ $key }}" @if(($todayCounts[$key] ?? 0) < 1) hidden @endif><i class="fa fa-bell"></i> New Notice <b data-new-count="{{ $key }}">{{ $todayCounts[$key] ?? 0 }}</b></span>
        </a>
      @endforeach
    </section>

    <h2 class="lebd-nc-section-title">Other Admin Module Notices</h2>
    <section class="lebd-nc-module-grid" aria-label="Other admin module notice shortcuts">
      @php
        $moduleMeta = [
          'complain'=>['Complain / অভিযোগ','fa-commenting-o'],
          'support'=>['Help Line / Support','fa-headphones'],
          'exam_alert'=>['Exam Alert','fa-bell'],
          'live_exam'=>['Live Exam','fa-video-camera'],
          'exam_result'=>['Exam Result','fa-bar-chart'],
          'new_student'=>['New Student','fa-user-plus'],
          'question_paper'=>['Question & Paper','fa-file-text-o'],
          'system_notice'=>['System Notice','fa-bullhorn']
        ];
      @endphp
      @foreach($moduleMeta as $key=>$meta)
        <a class="lebd-nc-module" data-category="{{ $key }}" href="{{ route('admin.notice-center.category', $key) }}">
          <i class="fa {{ $meta[1] }}"></i><span class="lebd-nc-button-label">{{ $meta[0] }}</span>
          <span class="count" data-count="{{ $key }}">{{ $noticeCounts[$key] ?? 0 }}</span>
          <span class="lebd-nc-new-badge" data-new-badge="{{ $key }}" @if(($todayCounts[$key] ?? 0) < 1) hidden @endif><i class="fa fa-bell"></i> New Notice <b data-new-count="{{ $key }}">{{ $todayCounts[$key] ?? 0 }}</b></span>
        </a>
      @endforeach
    </section>
   </main>

   <aside class="lebd-nc-side-column" aria-label="Notice filters and quick actions">
    <section class="lebd-nc-side-card">
      <h2 class="lebd-nc-side-title"><i class="fa fa-filter"></i> Notice Filters</h2>
      <a class="lebd-nc-side-link active" href="{{ route('admin.notice-center.category', 'all') }}"><i class="side-icon fa fa-clone"></i><span>All Notices</span><span class="side-count" data-side-count="all">{{ $noticeCounts['all'] ?? $noticeTotal }}</span></a>
      <a class="lebd-nc-side-link" href="{{ route('admin.notice-center.category', 'all') }}?filter=pending"><i class="side-icon fa fa-check-circle-o"></i><span>Pending Actions</span><span class="side-count" data-side-count="pending">{{ $noticeStats['pending'] ?? 0 }}</span></a>
      <a class="lebd-nc-side-link" href="{{ route('admin.notice-center.category', 'all') }}?filter=unread"><i class="side-icon fa fa-envelope-o"></i><span>Unread Notices</span><span class="side-count" data-side-count="unread">{{ $noticeStats['unread'] ?? 0 }}</span></a>
      <a class="lebd-nc-side-link" href="{{ route('admin.notice-center.category', 'all') }}?filter=high"><i class="side-icon fa fa-exclamation-triangle"></i><span>High Priority</span><span class="side-count" data-side-count="high">{{ $noticeStats['high'] ?? 0 }}</span></a>
      <div class="lebd-nc-side-divider"></div>
      <a class="lebd-nc-side-link" href="{{ route('admin.notice-center.category', 'balance') }}"><i class="side-icon fa fa-money"></i><span>Balance &amp; Income</span><span class="side-count" data-side-count="balance">{{ $noticeCounts['balance'] ?? 0 }}</span></a>
      <a class="lebd-nc-side-link" href="{{ route('admin.notice-center.category', 'withdraw') }}"><i class="side-icon fa fa-upload"></i><span>Withdrawals</span><span class="side-count" data-side-count="withdraw">{{ $noticeCounts['withdraw'] ?? 0 }}</span></a>
      <a class="lebd-nc-side-link" href="{{ route('admin.notice-center.category', 'payment') }}"><i class="side-icon fa fa-credit-card"></i><span>Payments</span><span class="side-count" data-side-count="payment">{{ $noticeCounts['payment'] ?? 0 }}</span></a>
      <a class="lebd-nc-side-link" href="{{ route('admin.notice-center.category', 'referral') }}"><i class="side-icon fa fa-users"></i><span>Referrals</span><span class="side-count" data-side-count="referral">{{ $noticeCounts['referral'] ?? 0 }}</span></a>
      <a class="lebd-nc-side-link" href="{{ route('admin.notice-center.category', 'support') }}"><i class="side-icon fa fa-headphones"></i><span>Support</span><span class="side-count" data-side-count="support">{{ $noticeCounts['support'] ?? 0 }}</span></a>
      <a class="lebd-nc-side-link" href="{{ route('admin.notice-center.category', 'exam_alert') }}"><i class="side-icon fa fa-graduation-cap"></i><span>Exams</span><span class="side-count" data-side-count="exams">{{ ($noticeCounts['exam_alert'] ?? 0) + ($noticeCounts['live_exam'] ?? 0) + ($noticeCounts['exam_result'] ?? 0) }}</span></a>
      <a class="lebd-nc-side-link" href="{{ route('admin.notice-center.category', 'order') }}"><i class="side-icon fa fa-shopping-cart"></i><span>Orders</span><span class="side-count" data-side-count="order">{{ $noticeCounts['order'] ?? 0 }}</span></a>
      <a class="lebd-nc-side-link" href="{{ route('admin.notice-center.category', 'system_notice') }}"><i class="side-icon fa fa-exclamation-triangle"></i><span>System Alerts</span><span class="side-count" data-side-count="system_notice">{{ $noticeCounts['system_notice'] ?? 0 }}</span></a>
    </section>
    <section class="lebd-nc-side-card">
      <h2 class="lebd-nc-side-title"><i class="fa fa-bolt"></i> Quick Actions</h2>
      <a class="lebd-nc-quick-link balance" href="{{ route('admin.balance.approvals.index') }}"><i class="fa fa-money"></i><span>Approve Balance Requests</span><i class="fa fa-chevron-right"></i></a>
      <a class="lebd-nc-quick-link withdraw" href="{{ route('admin.withdraw.index') }}"><i class="fa fa-upload"></i><span>Review Withdraw Requests</span><i class="fa fa-chevron-right"></i></a>
      <a class="lebd-nc-quick-link support" href="{{ route('complain.index') }}"><i class="fa fa-headphones"></i><span>Open Support Tickets</span><i class="fa fa-chevron-right"></i></a>
      <a class="lebd-nc-quick-link announcement" href="{{ route('notice.create') }}"><i class="fa fa-bullhorn"></i><span>Create System Announcement</span><i class="fa fa-chevron-right"></i></a>
    </section>
   </aside>
  </div>
</div>
<script>
(function(){
 const endpoint=@json(route('admin.notice-center.data'));
 async function refreshCounts(){
   try{
     const params=new URLSearchParams({category:'all',filter:'all',search:'',period:'all',page:1});
     const response=await fetch(endpoint+'?'+params.toString(),{credentials:'same-origin',cache:'no-store',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}});
     if(!response.ok)return;
     const data=await response.json();
     Object.keys(data.counts||{}).forEach(k=>document.querySelectorAll('[data-count="'+k+'"]').forEach(el=>el.textContent=data.counts[k]));
     Object.keys(data.today_counts||{}).forEach(k=>{
       document.querySelectorAll('[data-new-badge="'+k+'"]').forEach(el=>{
         const count=Number(data.today_counts[k]||0);el.hidden=count<1;
         const number=el.querySelector('[data-new-count="'+k+'"]');if(number)number.textContent=count;
       });
     });
     document.getElementById('lebd-nc-stat-total').textContent=data.filter_counts?.all??data.counts?.all??0;
     document.getElementById('lebd-nc-stat-pending').textContent=data.filter_counts?.pending??0;
     document.getElementById('lebd-nc-stat-unread').textContent=data.filter_counts?.unread??0;
     document.getElementById('lebd-nc-stat-high').textContent=data.filter_counts?.high??0;
     const sideCounts={all:data.filter_counts?.all??data.counts?.all??0,pending:data.filter_counts?.pending??0,unread:data.filter_counts?.unread??0,high:data.filter_counts?.high??0,balance:data.counts?.balance??0,withdraw:data.counts?.withdraw??0,payment:data.counts?.payment??0,referral:data.counts?.referral??0,support:(data.counts?.support??0)+(data.counts?.complain??0),exams:(data.counts?.exam_alert??0)+(data.counts?.live_exam??0)+(data.counts?.exam_result??0),order:data.counts?.order??0,system_notice:data.counts?.system_notice??0};
     Object.keys(sideCounts).forEach(k=>{const el=document.querySelector('[data-side-count="'+k+'"]');if(el)el.textContent=sideCounts[k];});
   }catch(error){}
 }
 refreshCounts();setInterval(()=>{if(!document.hidden)refreshCounts();},30000);
})();
</script>
@endsection
