<?php

namespace App\Http\Controllers\It;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isItStaff()) {
            return redirect()->route('it.dashboard');
        }

        return view('it.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $identifier = $request->input('login')
            ?? $request->input('username')
            ?? $request->input('email');

        $request->merge(['login' => $identifier]);

        $validated = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'กรุณากรอกชื่อผู้ใช้หรืออีเมล',
            'password.required' => 'กรุณากรอกรหัสผ่าน',
        ]);

        $field = filter_var($validated['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $remember = $request->boolean('remember');

        if (Auth::attempt([$field => $validated['login'], 'password' => $validated['password']], $remember)) {
            $request->session()->regenerate();

            if (! Auth::user()->isItStaff()) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()
                    ->withErrors(['login' => 'บัญชีนี้ไม่มีสิทธิ์เข้าใช้งานระบบจัดการ IT'])
                    ->onlyInput('login');
            }

            return redirect()->intended(route('it.dashboard'));
        }

        return back()
            ->withErrors(['login' => 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง'])
            ->onlyInput('login');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('it.login')->with('status', 'ออกจากระบบเรียบร้อยแล้ว');
    }
}
