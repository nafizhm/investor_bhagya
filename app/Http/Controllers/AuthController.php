<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        return Auth::check()
            ? redirect()->route('dashboard')
            : view('auth.login', ['projects' => Project::query()->where('status', 'aktif')->orderBy('nama_proyek')->get()]);
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
            'project_id' => ['required', 'integer', 'exists:projects,id'],
        ]);

        $project = Project::query()->whereKey($credentials['project_id'])->where('status', 'aktif')->first();
        if (! $project) {
            return back()->withErrors(['project_id' => 'Pilih proyek yang aktif.'])->withInput($request->only('username', 'project_id'));
        }
        unset($credentials['project_id']);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['username' => 'Username atau password salah.'])->withInput($request->only('username', 'project_id'));
        }

        $request->session()->regenerate();
        $request->session()->put('active_project_id', $project->id);
        return redirect()->intended(route('dashboard'));
    }

    public function switchProject(Request $request): RedirectResponse
    {
        $data = $request->validate(['project_id' => ['required', 'integer', 'exists:projects,id']]);
        $project = Project::query()->whereKey($data['project_id'])->where('status', 'aktif')->first();
        if (! $project) {
            return back()->withErrors(['project_id' => 'Proyek yang dipilih tidak aktif.']);
        }

        $request->session()->put('active_project_id', $project->id);
        return back()->with('success', 'Proyek aktif diubah ke ' . $project->nama_proyek . '.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->forget('active_project_id');
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
