<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Project::query()->latest()->get(['id', 'nama_proyek', 'nama_perusahaan', 'lokasi', 'status', 'created_at']));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nama_proyek' => ['required', 'string', 'max:255'],
            'nama_perusahaan' => ['nullable', 'string', 'max:255'],
            'lokasi' => ['required', 'string', 'max:500'],
            'status' => ['required', Rule::in(['aktif', 'non_aktif'])],
        ]);

        $project = Project::create($data);

        return response()->json(['message' => 'Proyek berhasil ditambahkan.', 'project' => $project], 201);
    }

    public function update(Request $request, Project $project): JsonResponse
    {
        $data = $request->validate([
            'nama_proyek' => ['required', 'string', 'max:255'],
            'nama_perusahaan' => ['nullable', 'string', 'max:255'],
            'lokasi' => ['required', 'string', 'max:500'],
            'status' => ['required', Rule::in(['aktif', 'non_aktif'])],
        ]);

        $project->update($data);

        return response()->json(['message' => 'Proyek berhasil diperbarui.']);
    }

    public function destroy(Project $project): JsonResponse
    {
        $project->delete();

        return response()->json(['message' => 'Proyek berhasil dihapus.']);
    }
}
