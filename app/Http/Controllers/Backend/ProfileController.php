<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    //

     public function index()
    {
        $user = Auth::user();
        return view('backend.pages.profile.index', compact('user'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name' => 'nullable|string',
            'email' => ['nullable', Rule::unique('users')->ignore($user->id)],
            'username' => ['nullable', Rule::unique('users')->ignore($user->id)],
            'phone' => ['nullable', Rule::unique('users')->ignore($user->id)],
            'gender' => 'nullable|in:male,female,other',
            'dob' => 'nullable|date',
            'bio' => 'nullable|string',
            'avatar' => 'nullable|image|mimes:jpg,png,jpeg|max:5120', // 5MB
        ]);

        // Only allow specific fields to be updated
        $user->phone = $validated['phone'] ?? $user->phone;
        $user->gender = $validated['gender'] ?? $user->gender;
        $user->dob = $validated['dob'] ?? $user->dob;
        $user->bio = $validated['bio'] ?? $user->bio;
        $user->name = $validated['name'] ?? $user->name;
        $user->username = $validated['username'] ?? $user->username;
        $user->email = $validated['email'] ?? $user->email;

        if ($request->hasFile('avatar')) {
            $filename = time().'_'.$request->avatar->getClientOriginalName();
            $request->avatar->move(public_path('uploads/avatars'), $filename);
            $user->avatar = 'uploads/avatars/'.$filename;
        }

        $user->save();

        return back()->with('success', 'Profile updated successfully.');
    }

    public function updatePassword(Request $request)
    {


        $request->validate([
            'current_password' => 'required',
            'new_password' => 'required|min:4|confirmed',
        ]);

        $user = Auth::user();

        if (!Hash::check($request->current_password, $user->password)) {

            return back()->withErrors(['current_password' => 'Current password does not match.']);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return back()->with('success', 'Password updated successfully.');
    }
}
