<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('roles')->get();
        $roles = Role::where("name","!=","super_admin")->get();
        return view('backend.pages.users.index', compact('users', 'roles'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'username' => 'nullable|string|max:255|unique:users',
            'phone' => 'nullable|string|max:20|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,name',
            'gender' => 'nullable|in:male,female,other',
            'dob' => 'nullable|date',
            'bio' => 'nullable|string',
            'language' => 'nullable|string|max:10',
            'timezone' => 'nullable|string|max:255',
            'status' => 'required|in:active,inactive,pending,banned',
        ]);


        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'username' => $request->username,
            'phone' => $request->phone,
            'password' => Hash::make($request->password),
            'gender' => $request->gender,
            'dob' => $request->dob,
            'bio' => $request->bio,
            'language' => $request->language ?? 'en',
            'timezone' => $request->timezone,
            'status' => $request->status,
        ]);



        if ($request->roles) {
            $user->syncRoles($request->roles);
        }

        return redirect()->route('backend.users.index')->with('success', 'User created successfully.');
    }

    public function show($id)
    {
        $user = User::with('roles')->findOrFail($id);
        return response()->json(['success' => true, 'user' => $user, 'roles' => $user->roles->pluck('name')->toArray()]);
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $id,
            'username' => 'nullable|string|max:255|unique:users,username,' . $id,
            'phone' => 'nullable|string|max:20|unique:users,phone,' . $id,
            'password' => 'nullable|string|min:8|confirmed',
            'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,name',
            'gender' => 'nullable|in:male,female,other',
            'dob' => 'nullable|date',
            'bio' => 'nullable|string',
            'language' => 'nullable|string|max:10',
            'timezone' => 'nullable|string|max:255',
            'status' => 'required|in:active,inactive,pending,banned',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator)->withInput();
        }

        $data = $request->only(['name', 'email', 'username', 'phone', 'gender', 'dob', 'bio', 'language', 'timezone', 'status']);
        if ($request->password) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        if ($request->roles) {
            $user->syncRoles($request->roles);
        } else {
            $user->syncRoles([]);
        }

        return redirect()->route('backend.users.index')->with('success', 'User updated successfully.');
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        if ($user->hasRole('super_admin')) {
            return redirect()->route('backend.users.index')->with('error', 'Cannot delete super admin user.');
        }
        $user->delete();
        return redirect()->route('backend.users.index')->with('success', 'User deleted successfully.');
    }
}
