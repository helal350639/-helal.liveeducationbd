@extends('dashboard')
@section('title', 'Edit User Account')
@section('content')

    <!-- Content Header (Page header) -->
    <section class="content-header">
      <h1>User Account</h1>
      <ol class="breadcrumb">
        <li><a href="#"><i class="fa fa-dashboard"></i> Home</a></li>
        <li class="active">Edit User Account</li>
      </ol>
    </section>

    <!-- Main content -->
    <section class="content">
      <div class="row">
        <!-- left column -->
        <div class="col-md-6">
          <!-- general form elements -->
          <div class="box box-primary">
            <div class="box-header with-border">
              <h3 class="box-title">Edit User Account <b>[{{$user_role->description}}]</b></h3>
            </div>
            <div class="col-md-12 text-right toolbar-icon" style="position:relative; z-index:30; display:block; min-height:42px; padding-bottom:8px;">
              <a href="{{route('user.show',$user->id)}}" class="label label-info" title="User Details"><i class="fa fa-file-text"></i></a>
              <a href="{{route('user.index')}}" title="View {{Session::get('_types')}} users" class="label label-success"><i class="fa fa-list"></i></a>
              {{-- <a href="{{route('user.delete',$user->id)}}" class="label label-danger" title="Delete this account"><i class="fa fa-trash"></i></a> --}}
            </div>
            <!-- /.box-header -->
            <!-- form start -->
            <form action="{{route('user.update', $user)}}" method="POST" enctype="multipart/form-data">
              @csrf
              @method('PUT')
              <div class="box-body">
                @if($errors->any())
                  <div class="alert alert-danger">
                    <ul style="margin-bottom:0;">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                  </div>
                @endif
                @if(Auth::user()->hasRole('SuperAdmin') && in_array($user_role->name, ['SuperAdmin', 'Admin', 'Editor', 'Sales']))
                  <div class="box box-warning" style="position:relative; z-index:1; clear:both; margin-top:12px;">
                    <div class="box-header with-border">
                      <h3 class="box-title"><i class="fa fa-shield"></i> Password Reset</h3>
                    </div>
                    <div class="box-body">
                      <p>SuperAdmin নিজের এবং Admin, Editor ও Sales account-এর password reset করতে পারবেন। Password ফাঁকা রাখলে পরিবর্তন হবে না।</p>
                      <div class="form-group">
                        <label for="current_password">SuperAdmin-এর বর্তমান Password</label>
                        <div class="input-group">
                          <input type="password" name="current_password" id="current_password" class="form-control js-password-toggle" autocomplete="current-password">
                          <span class="input-group-btn"><button type="button" class="btn btn-default" aria-label="Show/Hide password" title="Show/Hide password" onclick="var p=document.getElementById('current_password');var i=this.querySelector('i');p.type=(p.type==='password'?'text':'password');i.classList.toggle('fa-eye');i.classList.toggle('fa-eye-slash');"><i class="fa fa-eye"></i></button></span>
                        </div>
                      </div>
                      <div class="form-group">
                        <label for="password">নতুন Password (কমপক্ষে ১২ অক্ষর)</label>
                        <div class="input-group">
                          <input type="password" name="password" id="password" class="form-control js-password-toggle" minlength="12" autocomplete="new-password">
                          <span class="input-group-btn"><button type="button" class="btn btn-default" aria-label="Show/Hide password" title="Show/Hide password" onclick="var p=document.getElementById('password');var i=this.querySelector('i');p.type=(p.type==='password'?'text':'password');i.classList.toggle('fa-eye');i.classList.toggle('fa-eye-slash');"><i class="fa fa-eye"></i></button></span>
                        </div>
                      </div>
                      <div class="form-group">
                        <label for="password_confirmation">নতুন Password নিশ্চিত করুন</label>
                        <div class="input-group">
                          <input type="password" name="password_confirmation" id="password_confirmation" class="form-control js-password-toggle" minlength="12" autocomplete="new-password">
                          <span class="input-group-btn"><button type="button" class="btn btn-default" aria-label="Show/Hide password" title="Show/Hide password" onclick="var p=document.getElementById('password_confirmation');var i=this.querySelector('i');p.type=(p.type==='password'?'text':'password');i.classList.toggle('fa-eye');i.classList.toggle('fa-eye-slash');"><i class="fa fa-eye"></i></button></span>
                        </div>
                      </div>
                    </div>
                  </div>
                @endif
                <div class="form-group">
                  <label for="">User Permissions</label>
                    <select name="user_role" class="form-control">
                        <option value="">Select Permission</option>
                        @foreach($roles as $role)
                        <option value="{{$role->id}}" {{$user_role && $role->id == $user_role->role_id ? 'selected' : ''}}>{{$role->name.' ['.$role->description.']'}}</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-group">
                    <label for="">Name</label>
                    <input type="text" name="name" class="form-control" required value="{{$user->name}}" />
                </div><div class="form-group">
                    <label for="">Email Address</label>
                    <input type="email" name="email" class="form-control" required value="{{$user->email}}" />
                </div>
                <div class="form-group">
                    <label for="" >Contact</label>
                    <input type="text" name="contact" class="form-control" required value="{{$user->contact}}" />
                </div>
                <div class="form-group">
                  <label for="image">Profile Image</label>
                  <input class="form-control" type="file" id="image" name="image" />
                </div>
                <div class="checkbox"><b>Status: &nbsp; </b>
                  <label><input type="checkbox" name="status" value="Active" {{$user->status == 'Active'? 'checked': ''}}> Active</label>
                </div>
                
                <p class="text-center"><img src="{{$user->image}}" alt=""  style="max-width:150px" /></p>

              </div> <!-- /.box-body -->

              <div class="box-footer">
                <button type="submit" class="btn btn-primary pull-right"><i class="fa fa-save"></i> Save</button>
              </div>
            </form>
          </div> <!-- /.box -->

        </div> <!--/.col (left) -->
      </div> <!-- /.row -->
    </section> <!-- /.content -->
@endsection
