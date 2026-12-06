<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Role;
use App\Models\RoleUser;
use Auth;
use Image;
use Toastr;
use File;
use Session;
use DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserCtrl extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $users = User::orderBy('id','desc')->get();
        return view('layouts.users.view',compact('users'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $roles = Role::all();
        return view('layouts.users.create', compact('roles'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $source = new SourceCtrl;
       $this->validate($request, [
            'user_role' => 'required',
            'name'      => 'required|max:255|unique:users',
            'contact'   => 'required|unique:users',
            'image'     => 'nullable|image|mimes:jpeg,jpg,png,gif|max:500'
        ]);

       if (Auth::user()->hasRole('Admin') && in_array((int) $request->user_role, [1, 2], true)) {
           abort(403, 'Admin cannot create a SuperAdmin or another Admin account.');
       }
       $role = Role::findOrFail($request->user_role);

       $user = new User;
       $user->name       = $request->name;
       $user->contact    = $request->contact;
       $user->email      = $request->email;
       $user->password   = bcrypt($request->password);
       $user->status     = $request->status ?? 'Inactive';
       $user->created_by = Auth::id();
       
       if($request->hasFile('image')) {
        $user->image = $source->uploadImage($request->image, 'users/');
        }

        $user->save();
        $user->roles()->attach($role);

        Session::flash('success', 'User Successfully Save');
        return redirect('/user');
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $user = User::find($id);
        $user_role = DB::table('role_user')->leftJoin('roles', 'roles.id', 'role_user.role_id')->where('role_user.user_id', $id)->first();
        return view('layouts.users.read', compact('user', 'user_role'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $user = User::findOrFail($id);
        $targetHasProtectedRole = DB::table('role_user')->where('user_id', $user->id)->whereIn('role_id', [1, 2])->exists();
        if (Auth::user()->hasRole('SuperAdmin')) {
            $roles = Role::all();
        } elseif (Auth::user()->hasRole('Admin') && !$targetHasProtectedRole) {
            // Admin can manage lower roles but cannot edit an Admin/SuperAdmin account or assign either role.
            $roles = Role::whereNotIn('id', [1, 2])->get();
        } else {
            Session::flash('error', 'Permission restricted!');
            return back();
        }
        $user_role = DB::table('role_user')->leftJoin('roles', 'roles.id', 'role_user.role_id')->where('role_user.user_id', $user->id)->first();
        return view('layouts.users.edit', compact('user', 'roles', 'user_role'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $this->validate($request, [
            'user_role' => 'max:9999',
            'name'      => 'required|max:255',
            'contact'   => 'required',
            'email'     => 'required',
            'status'    => 'max:30',
            'image'     => 'nullable|image|mimes:jpeg,jpg,png,gif|max:500',
            'password'  => 'nullable|string|min:12|confirmed',
            'current_password' => 'required_with:password|string'
        ]);

        if (Auth::user()->hasRole('Admin')) {
            $targetHasProtectedRole = DB::table('role_user')->where('user_id', $id)->whereIn('role_id', [1, 2])->exists();
            if ($targetHasProtectedRole || in_array((int) $request->input('user_role', 0), [1, 2], true)) {
                abort(403, 'Admin cannot edit Admin permissions or assign an Admin role.');
            }
        }

        // Password reset is exclusively controlled by SuperAdmin.
        // Allowed targets: SuperAdmin (including self), Admin, Editor and Sales.
        if ($request->filled('password')) {
            abort_unless(Auth::user()->hasRole('SuperAdmin'), 403,
                'শুধুমাত্র SuperAdmin password reset করতে পারবেন.');

            $target = User::findOrFail($id);
            $targetRoleNames = DB::table('role_user')
                ->join('roles', 'roles.id', '=', 'role_user.role_id')
                ->where('role_user.user_id', $target->id)
                ->pluck('roles.name')
                ->all();

            abort_unless(count(array_intersect($targetRoleNames, ['SuperAdmin', 'Admin', 'Editor', 'Sales'])) > 0,
                403, 'এই account-এর password reset অনুমোদিত নয়।');

            if (!Hash::check($request->input('current_password'), Auth::user()->password)) {
                return back()->withErrors([
                    'current_password' => 'SuperAdmin-এর বর্তমান password সঠিক নয়।'
                ])->withInput($request->except(['password', 'password_confirmation', 'current_password']));
            }
        }

        $existrole = DB::table('role_user')->where('user_id', $id)->first();

        $users = User::find($id);
        $users->name       = $request->input('name');
        $users->contact    = $request->input('contact');
        $users->email      = $request->input('email');
        $users->status     = $request->input('status') ?? 'Inactive';
        $users->updated_by = Auth::id();

        if ($request->filled('password')) {
            $users->password = Hash::make($request->input('password'));
            $users->remember_token = Str::random(60);
        }

        if($request->hasFile('image'))
        {
            $x_img_path = public_path($users->image);

            $user->image = $source->uploadImage($request->image, 'users/');

            if (File::exists($x_img_path)) {
                File::delete($x_img_path);
            }
        }
        $users->save();
        if ($existrole && $request->filled('user_role')) {
            $users->roles()->updateExistingPivot($existrole->role_id, ['role_id' => $request->user_role]);
        }

        Session::flash('success', $request->filled('password') ? 'User updated and password reset successfully.' : 'User Successfully Updated');
        return redirect('/user/'.$id);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $user = User::findOrFail($id);
        $targetHasProtectedRole = DB::table('role_user')->where('user_id', $user->id)->whereIn('role_id', [1, 2])->exists();
        $allowed = Auth::user()->hasRole('SuperAdmin') || (Auth::user()->hasRole('Admin') && !$targetHasProtectedRole);
        if (!$allowed) {
            return back()->with('error', 'Permission Denied');
        }
        if ($user->image && !preg_match('/^https?:\/\//i', $user->image)) {
            $imagePath = public_path(ltrim($user->image, '/'));
            if (File::exists($imagePath) && is_file($imagePath)) {
                File::delete($imagePath);
            }
        }
        $user->roles()->detach();
        $user->delete();
        Session::flash('success', 'User Successfully Removed');
        return redirect()->route('user.index');
    }

    // ----------------------- profile route ------------

    public function profile()
    {
        $user = Auth::user();
        return view('layouts.profile.read', compact('user'));
    }

    public function profileEdit()
    {
        $user = Auth::user();
        return view('layouts.profile.edit', compact('user'));
    }

    public function profileUpdate(Request $request)
    {
        $this->validate($request, [
            'name' => 'required',
            'contact' => 'nullable'
        ]);

        $users = User::find(Auth::id());
        $users->name       = $request->input('name');
        $users->contact    = $request->input('contact');
        $users->updated_by = Auth::id();

        if($request->hasFile('image'))
        {
            $x_img_path = public_path($users->image);

            if (File::exists($x_img_path)) {
                File::delete($x_img_path);
            }

            $image = $request->file('image');
            $img = $request->name.'_'.time() .'.'. $image->getClientOriginalExtension();
            $location =  public_path('/uploads/users/'.$img);
            Image::make($image)->save($location);
            $users->image = '/uploads/users/'.$img;
        }
        $users->save();

        Session::flash('success', 'Profile information updated');
        return redirect()->route('profile');
    }

    public function changePassword()
    {
        $profile = User::find(Auth::id());
        return view('layouts.change_password', compact('profile'));
    }

    public function updatePassword(Request $request)
    {
        $this->validate($request, [
            'current_password' => 'required|min:8|max:32',
            'password'         => 'required|min:8|max:32|confirmed'
            ]);

        $user = User::find(Auth::id());

        function passverify($curr, $dbpass){
            return password_verify($curr, $dbpass);
        }

        if(password_verify($request->current_password, $user->password) === false){
            Session::flash('error', 'Invalid password provided.');
            return redirect('/change_password');
        }else{
            $user = User::find(Auth::id());
            $user->password = bcrypt($request->password);
            $user->save();

            Session::flash('success', 'Password successfully updated.');
            return redirect('/change_password');
        }
    }
}
