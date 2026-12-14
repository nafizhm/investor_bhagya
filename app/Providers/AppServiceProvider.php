<?php

namespace App\Providers;

use App\Models\Project;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.app', function ($view): void {
            if (! auth()->check()) {
                return;
            }

            $projects = Project::query()->where('status', 'aktif')->orderBy('nama_proyek')->get();
            $active = $projects->firstWhere('id', (int) session('active_project_id'));
            if (! $active && $projects->isNotEmpty()) {
                $active = $projects->first();
                session(['active_project_id' => $active->id]);
            } elseif (! $active) {
                session()->forget('active_project_id');
            }

            $view->with('availableProjects', $projects)->with('activeProject', $active);
        });
    }
}
