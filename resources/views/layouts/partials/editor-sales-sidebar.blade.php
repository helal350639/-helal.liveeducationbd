{{-- Shared restricted navigation for Editor and Sales roles. Access is also enforced server-side. --}}
<li class="{{ request()->routeIs('home', 'admin.exam.activity', 'admin.dashboard.old', 'admin.recent.activity*') ? 'active' : '' }}">
  <a href="{{ route('home') }}"><i class="fa fa-dashboard"></i> <span>Dashboard</span></a>
</li>
@if(\Illuminate\Support\Facades\Route::has('admin.live-chat.index'))
<li class="{{ request()->routeIs('admin.live-chat.*') ? 'active' : '' }}">
  <a href="{{ route('admin.live-chat.index') }}"><i class="fa fa-comments-o"></i> <span>Live Chat</span></a>
</li>
@endif
<li class="treeview {{ request()->routeIs('course.*', 'batch.*', 'department.*', 'semester.*', 'subject.*', 'chapter.*') ? 'active menu-open' : '' }}">
  <a href="#"><i class="fa fa-folder"></i> <span>Categories</span><span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a>
  <ul class="treeview-menu">
    @foreach([['course.index','Courses'],['batch.index','Batches'],['department.index','Departments'],['semester.index','Semesters'],['subject.index','Subjects'],['chapter.index','Chapters']] as $item)
      @if(\Illuminate\Support\Facades\Route::has($item[0]))<li><a href="{{ route($item[0]) }}"><i class="fa fa-circle-o"></i> {{ $item[1] }}</a></li>@endif
    @endforeach
  </ul>
</li>
<li class="treeview {{ request()->routeIs('filter.*', 'sub-filter.*') ? 'active menu-open' : '' }}">
  <a href="#"><i class="fa fa-sliders"></i> <span>Filters</span><span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a>
  <ul class="treeview-menu">
    @if(\Illuminate\Support\Facades\Route::has('filter.index'))<li><a href="{{ route('filter.index') }}"><i class="fa fa-filter"></i> View Filters</a></li>@endif
    @if(\Illuminate\Support\Facades\Route::has('sub-filter.index'))<li><a href="{{ route('sub-filter.index') }}"><i class="fa fa-sliders"></i> View Sub-Filters</a></li>@endif
  </ul>
</li>
@if(\Illuminate\Support\Facades\Route::has('admin.exam-mcq.index'))
<li class="treeview {{ request()->routeIs('admin.exam-mcq.*', 'question.*') ? 'active menu-open' : '' }}">
  <a href="{{ route('admin.exam-mcq.index', ['kind' => 'department']) }}"><i class="fa fa-list-alt"></i> <span>MCQ for Exam</span><span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a>
  <ul class="treeview-menu">
    @if(\Illuminate\Support\Facades\Route::has('question.index'))<li><a href="{{ route('question.index') }}"><i class="fa fa-list"></i> Question Bank</a></li>@endif
    @if(Auth::user()->hasRole('Sales') && \Illuminate\Support\Facades\Route::has('question.create'))<li><a href="{{ route('question.create') }}"><i class="fa fa-plus"></i> Add Question</a></li>@endif
  </ul>
</li>
@endif
<li class="treeview {{ request()->routeIs('email.*') ? 'active menu-open' : '' }}">
  <a href="#"><i class="fa fa-at"></i> <span>Emails</span><span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a>
  <ul class="treeview-menu">@if(\Illuminate\Support\Facades\Route::has('email.index'))<li><a href="{{ route('email.index') }}"><i class="fa fa-list"></i> View Batch Email</a></li>@endif</ul>
</li>
<li class="treeview {{ request()->routeIs('sms.*') ? 'active menu-open' : '' }}">
  <a href="#"><i class="fa fa-envelope"></i> <span>SMS</span><span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a>
  <ul class="treeview-menu">
    @if(\Illuminate\Support\Facades\Route::has('sms.index'))<li><a href="{{ route('sms.index') }}"><i class="fa fa-list"></i> View Batch SMS</a></li>@endif
    @if(\Illuminate\Support\Facades\Route::has('sms.single.index'))<li><a href="{{ route('sms.single.index') }}"><i class="fa fa-user"></i> Single SMS</a></li>@endif
    @if(\Illuminate\Support\Facades\Route::has('sms.batch-name.index'))<li><a href="{{ route('sms.batch-name.index') }}"><i class="fa fa-paper-plane"></i> Create Batch Name</a></li>@endif
  </ul>
</li>
<li class="treeview {{ request()->routeIs('paper.*') ? 'active menu-open' : '' }}">
  <a href="#"><i class="fa fa-file-o"></i> <span>Question Papers</span><span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a>
  <ul class="treeview-menu">
    @if(\Illuminate\Support\Facades\Route::has('paper.index'))<li><a href="{{ route('paper.index') }}"><i class="fa fa-list"></i> View Question Papers</a></li>@endif
    @if(Auth::user()->hasRole('Sales') && \Illuminate\Support\Facades\Route::has('paper.create'))<li><a href="{{ route('paper.create') }}"><i class="fa fa-plus"></i> Create Question Paper</a></li>@endif
  </ul>
</li>
@if(\Illuminate\Support\Facades\Route::has('student.index'))
<li class="{{ request()->routeIs('student.*') ? 'active' : '' }}"><a href="{{ route('student.index') }}"><i class="fa fa-users"></i> <span>Students</span></a></li>
@endif
@if(\Illuminate\Support\Facades\Route::has('teacher.index'))
<li class="{{ request()->routeIs('teacher.*') ? 'active' : '' }}"><a href="{{ route('teacher.index') }}"><i class="fa fa-user"></i> <span>Teachers</span></a></li>
@endif
@if(\Illuminate\Support\Facades\Route::has('admin.daily-exam.index'))
<li class="{{ request()->routeIs('admin.daily-exam.*') ? 'active' : '' }}"><a href="{{ route('admin.daily-exam.index') }}"><i class="fa fa-file-text"></i> <span>Daily Exam</span></a></li>
@endif
@if(\Illuminate\Support\Facades\Route::has('admin.daily-update.index'))
<li class="treeview {{ request()->routeIs('admin.daily-update.*') ? 'active menu-open' : '' }}">
  <a href="{{ route('admin.daily-update.index') }}"><i class="fa fa-newspaper-o"></i> <span>Daily Update</span><span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span></a>
  <ul class="treeview-menu">
    @if(\Illuminate\Support\Facades\Route::has('admin.daily-update.all'))<li><a href="{{ route('admin.daily-update.all') }}"><i class="fa fa-list"></i> All Updates</a></li>@endif
    @if(Auth::user()->hasRole('Sales') && \Illuminate\Support\Facades\Route::has('admin.daily-update.create'))<li><a href="{{ route('admin.daily-update.create') }}"><i class="fa fa-plus"></i> Add Update</a></li>@endif
  </ul>
</li>
@endif
@if(\Illuminate\Support\Facades\Route::has('complain.index'))
<li class="{{ request()->routeIs('complain.*') ? 'active' : '' }}"><a href="{{ route('complain.index') }}"><i class="fa fa-commenting"></i> <span>Complains</span></a></li>
@endif
@if(\Illuminate\Support\Facades\Route::has('admin.student-advice.index'))
<li class="{{ request()->routeIs('admin.student-advice.*') ? 'active' : '' }}"><a href="{{ route('admin.student-advice.index') }}"><i class="fa fa-graduation-cap"></i> <span>Student Advice</span></a></li>
@endif
@if(Auth::user()->hasRole('Editor') && \Illuminate\Support\Facades\Route::has('admin.approvals.index'))
<li class="{{ request()->routeIs('admin.approvals.*') ? 'active' : '' }}"><a href="{{ route('admin.approvals.index') }}"><i class="fa fa-check-square-o"></i> <span>Sales Approval Queue</span></a></li>
@endif
<li><a href="{{ route('profile') }}"><i class="fa fa-user"></i> <span>Profile</span></a></li>
<li><a href="/change_password"><i class="fa fa-lock"></i> <span>Change Password</span></a></li>
