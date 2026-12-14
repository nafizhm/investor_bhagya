<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Investor;
use Illuminate\View\View;

class InvestorPortalAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        return Auth::guard('investor')->check()
            ? redirect()->route('investor-portal.dashboard')
            : view('investor-portal.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);
        $credentials['status'] = 'aktif';

        $accountReady = Investor::query()->where('username', $credentials['username'])->where('status', 'aktif')->whereNotNull('password')->exists();
        if (! $accountReady || ! Auth::guard('investor')->attempt($credentials)) {
            return back()->withErrors(['username' => 'Nomor telepon atau password salah, atau akun tidak aktif.'])
                ->withInput($request->only('username'));
        }

        $request->session()->regenerate();
        return redirect()->intended(route('investor-portal.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('investor')->logout();
        $request->session()->regenerateToken();
        return redirect()->route('investor-portal.login');
    }
}
