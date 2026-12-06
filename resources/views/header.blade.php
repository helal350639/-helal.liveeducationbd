<?php

use \App\Http\Controllers\SourceCtrl;
$source = New SourceCtrl;

$user = [];
if(Auth::guard('student')->user())
{
  $user = Auth::guard('student')->user();
}

function active($name)
{
  $uri = explode('/', $_SERVER['REQUEST_URI']);
  if(isset($uri[2]) && $uri[2] == $name || $_SERVER['REQUEST_URI'] == $name)
  {
    return 'active';
  }
}
?>
<!-- top bar  -->
<style>
  body{background: url(/img/bg.jpg) no-repeat right bottom;}
  .main-header{color: #000!important;margin-bottom:50px}
  .navbar-static-top{ background: #fff; position: fixed;top:0; left:0; right:0}
  .header_logo{width: 190px; padding-left: 50px;margin-top: -7px;margin-bottom: -10px}
  .header_a{float:none;}
  .header_menu{float: right;}
  .header_menu a{color: #000!important}
  .item{margin:9px; color:#eee!important;font-size:18px}
  .alert{margin: 10px auto;float: none;}
  .main-header .navbar-brand{color:#444; font-size: 16px}
  .navbar-toggle{color:#444}
  .active{background:#ddd}
  /* LEBD premium student profile dropdown */
  .lebd-profile-menu .lebd-profile-toggle{display:flex!important;align-items:center;gap:8px}
  .lebd-profile-menu .lebd-profile-caret{font-size:14px;color:#17365d}
  .lebd-profile-dropdown{width:350px!important;max-width:calc(100vw - 24px);padding:0!important;margin-top:8px!important;border:1px solid #d9e2ef!important;border-radius:18px!important;overflow:hidden;box-shadow:0 16px 42px rgba(8,29,58,.22)!important;background:#fff}
  .lebd-profile-dropdown .lebd-profile-card-head{position:relative;display:block!important;height:auto!important;padding:0 20px 17px!important;text-align:center;overflow:hidden;background:#fff}
  .lebd-profile-cover{position:absolute;top:0;left:0;right:0;height:112px;background:linear-gradient(135deg,#071d3b 0%,#123f75 72%,#dba92f 72%,#f5cf67 100%)}
  .lebd-profile-avatar{position:relative;z-index:1;width:112px!important;height:112px!important;object-fit:cover;border-radius:50%;border:5px solid #e8bd4d;box-shadow:0 5px 16px rgba(0,0,0,.22);margin:35px auto 8px!important;display:block}
  .lebd-profile-name{position:relative;color:#102b4c;font-size:23px;font-weight:700;line-height:1.3;margin-top:2px}
  .lebd-profile-reg{display:inline-block;margin:8px auto 10px;padding:7px 18px;border-radius:22px;background:linear-gradient(180deg,#ffdf7c,#e5ad31);color:#14243a;font-size:14px;font-weight:700;box-shadow:0 3px 8px rgba(0,0,0,.14)}
  .lebd-profile-contact{border-bottom:1px solid #d9e0e9;padding:0 4px 12px;text-align:left;color:#17365d;font-size:13px}
  .lebd-profile-contact div{display:flex;align-items:center;gap:10px;padding:5px 0;overflow-wrap:anywhere}
  .lebd-profile-contact i{display:inline-flex;align-items:center;justify-content:center;flex:0 0 30px;width:30px;height:30px;border-radius:9px;background:#102f53;color:#f5c64f;font-size:14px}
  .lebd-profile-links{display:block!important;padding:8px 14px 5px!important}
  .lebd-profile-links a{display:flex!important;align-items:center;gap:12px;padding:8px 5px!important;color:#102b4c!important;font-size:15px;font-weight:600;border-radius:10px;white-space:normal}
  .lebd-profile-links a:hover{background:#f1f5fa!important;color:#0c4a83!important}
  .lebd-profile-links a>.fa-angle-right{margin-left:auto;color:#b18a32}
  .lebd-menu-icon{display:inline-flex;align-items:center;justify-content:center;flex:0 0 38px;width:38px;height:38px;border-radius:11px;background:linear-gradient(145deg,#092342,#174b7b);color:#f4c44e;font-size:17px;box-shadow:0 3px 7px rgba(7,29,57,.16)}
  .lebd-profile-logout{display:block!important;padding:8px 18px 16px!important;border-top:1px solid #edf0f4}
  .lebd-profile-logout form{margin:0}
  .lebd-profile-logout button{width:100%;padding:10px 12px;border:0;border-radius:10px;background:#102f53;color:#fff;font-weight:700;text-align:center}
  .lebd-profile-logout button:hover{background:#c43c3c}
  .lebd-profile-logout button i{margin-right:7px;color:#f5c64f}
  @media(max-width:767px){.lebd-profile-dropdown{position:absolute!important;right:0!important;left:auto!important;width:320px!important}.lebd-profile-menu .dropdown-toggle{display:flex!important;align-items:center}}
</style>

<header class="main-header">
  <nav class="navbar navbar-static-top">
    <div class="container">
      <div class="navbar-header">
        <a href="{{route('homepage')}}" class="navbar-brand">
          <img src="/img/logo.png" alt="" style="max-width: 60px; display:inline; padding-right: 10px"/>
          <b class="brand-name">{{config('app.name')}}</b>
        </a>
        <button type="button" class="navbar-toggle collapsed" data-toggle="collapse" data-target="#navbar-collapse">
          <i class="fa fa-bars"></i>
        </button>
      </div>

      <!-- Collect the nav links, forms, and other content for toggling -->
      <div class="collapse navbar-collapse pull-left" id="navbar-collapse">
        <ul class="nav navbar-nav">
          <li class="{{active('home').active('/')}}"><a href="{{route('homepage')}}">হোম <span class="sr-only">(current)</span></a></li>
          <li class="{{active('course')}}"><a href="{{route('home.course')}}">চলমান কোর্স সমূহ</a></li>
          <li class="{{active('my-course')}}"><a href="{{route('students.my-course')}}">আমার কোর্স সমূহ</a></li>
          <li class="{{active('my-syllabus')}}"><a href="{{route('students.my-syllabus')}}">আমার সিলেবাস সমূহ</a></li>
          <li class="{{ request()->is('lebd-student-exams*') ? 'active' : '' }}"><a href="{{ route('student.exam-section.department') }}">পরীক্ষা</a></li>
          <li class="{{active('complain')}}"><a href="{{route('students.complain')}}">অভিযোগ দিন</a></li>
          @if(empty($user))
          <li><a href="/signup">সাইন আপ</a></li>
          <li><a href="/students/login">লগইন</a></li>
          @endif
        </ul>
        {{-- <form class="navbar-form navbar-left" role="search">
          <div class="form-group">
            <input type="text" class="form-control" id="navbar-search-input" placeholder="Search">
          </div>
        </form> --}}
      </div>
      <!-- /.navbar-collapse -->
      <!-- Navbar Right Menu -->
      <div class=" navbar-custom-menu">
        <ul class="nav navbar-nav">
          
          @if(!empty($user))
          <!-- Messages: style can be found in dropdown.less-->
          {{-- <li class="dropdown messages-menu">
            <!-- Menu toggle button -->
            <a href="#" class="dropdown-toggle" data-toggle="dropdown">
              <i class="fa fa-envelope-o"></i>
              <span class="label label-success">4</span>
            </a>
            <ul class="dropdown-menu">
              <li class="header">You have 4 messages</li>
              <li>
                <!-- inner menu: contains the messages -->
                <ul class="menu">
                  <li><!-- start message -->
                    <a href="#">
                      <div class="pull-left">
                        <!-- User Image -->
                        <img src="../../dist/img/user2-160x160.jpg" class="img-circle" alt="User Image">
                      </div>
                      <!-- Message title and timestamp -->
                      <h4>
                        Support Team
                        <small><i class="fa fa-clock-o"></i> 5 mins</small>
                      </h4>
                      <!-- The message -->
                      <p>Why not buy a new awesome theme?</p>
                    </a>
                  </li>
                  <!-- end message -->
                </ul>
                <!-- /.menu -->
              </li>
              <li class="footer"><a href="#">See All Messages</a></li>
            </ul>
          </li> --}}
          <!-- /.messages-menu -->


          <!-- Notifications Menu -->
          <li class="dropdown notifications-menu">
            <!-- Menu toggle button -->
            <a href="#" class="dropdown-toggle" data-toggle="dropdown">
              <i class="fa fa-bell-o"></i>
              <span class="label label-warning"></span>
            </a>
            {{-- <ul class="dropdown-menu">
              <li class="header">You have 10 notifications</li>
              <li>
                <!-- Inner Menu: contains the notifications -->
                <ul class="menu">
                  <li><!-- start notification -->
                    <a href="#">
                      <i class="fa fa-users text-aqua"></i> 5 new members joined today
                    </a>
                  </li>
                  <!-- end notification -->
                </ul>
              </li>
              <li class="footer"><a href="#">View all</a></li>
            </ul> --}}
          </li>
          <!-- Premium LEBD Student Profile Menu -->
          <li class="dropdown user user-menu lebd-profile-menu">
            <a href="#" class="dropdown-toggle lebd-profile-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
              <img src="{{$user->image ? :'/img/avatar.png' }}" class="user-image" alt="User Image">
              <span class="hidden-xs">{{$user->name}}</span>
              <i class="fa fa-angle-down lebd-profile-caret"></i>
            </a>
            <ul class="dropdown-menu lebd-profile-dropdown">
              <li class="lebd-profile-card-head">
                <div class="lebd-profile-cover"></div>
                <img src="{{$user->image ? :'/img/avatar.png' }}" class="lebd-profile-avatar" alt="Profile picture">
                <div class="lebd-profile-name">{{$user->name}}</div>
                <div class="lebd-profile-reg"><i class="fa fa-user"></i> Reg. ID: {{$source->numset($user->id, 6)}}</div>
                <div class="lebd-profile-contact">
                  <div><i class="fa fa-envelope"></i><span>{{$user->email}}</span></div>
                  <div><i class="fa fa-phone"></i><span>{{$user->contact}}</span></div>
                </div>
              </li>
              <li class="lebd-profile-links">
                <a href="{{route('students.dashboard')}}"><span class="lebd-menu-icon"><i class="fa fa-tachometer"></i></span><span>ড্যাশবোর্ড</span><i class="fa fa-angle-right"></i></a>
                <a href="{{route('students.my-syllabus')}}"><span class="lebd-menu-icon"><i class="fa fa-book"></i></span><span>শিক্ষণ সহায় / আমার সিলেবাস</span><i class="fa fa-angle-right"></i></a>
                <a href="{{route('students.my-course')}}"><span class="lebd-menu-icon"><i class="fa fa-layer-group"></i></span><span>আমার কোর্স সমূহ</span><i class="fa fa-angle-right"></i></a>
                <a href="{{route('students.profile')}}"><span class="lebd-menu-icon"><i class="fa fa-user-circle"></i></span><span>প্রোফাইল</span><i class="fa fa-angle-right"></i></a>
              </li>
              <li class="lebd-profile-logout">
                <form action="{{route('students.logout')}}" method="post">
                  @csrf
                  <button type="submit" onclick="return confirm('Are you sure you want to logout?')"><i class="fa fa-sign-out"></i> লগআউট</button>
                </form>
              </li>
            </ul>
          </li>
          @endif
        </ul>
      </div> <!-- /.navbar-custom-menu -->
      <div class="clearfix"></div>
    </div> <!-- /.container-fluid -->
  </nav>
</header>

  @include('partials.messages')