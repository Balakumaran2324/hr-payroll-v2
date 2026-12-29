<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function login(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required']);
        if (!Auth::attempt($data)) return back()->withErrors('Wrong email or password')->onlyInput('email');
        $r->session()->regenerate();
        return redirect()->intended('/');
    }

    public function logout(Request $r)
    {
        Auth::logout(); $r->session()->invalidate(); $r->session()->regenerateToken();
        return redirect('/login');
    }

    public function password(Request $r)
    {
        $data = $r->validate(['current' => 'required|current_password', 'password' => 'required|min:8|confirmed']);
        $r->user()->update(['password' => $data['password']]);
        $r->user()->forceFill(['api_token' => null])->save();
        return back()->with('ok', 'Password changed');
    }
}
