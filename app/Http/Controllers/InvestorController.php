<?php

namespace App\Http\Controllers;

use App\Models\Investor;
use App\Models\Project;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InvestorController extends Controller
{
    public function index(): JsonResponse
    {
        $investors = Investor::query()->with('project:id,nama_proyek')->latest()->get();

        return response()->json($investors->map(fn (Investor $investor) => [
            'id' => $investor->id,
            'nama' => $investor->nama,
            'jenis' => $investor->jenis,
            'persentase' => $investor->persentase,
            'no_telp' => $investor->no_telp,
            'username' => $investor->username,
            'alamat' => $investor->alamat,
            'project_id' => $investor->project_id,
            'nama_proyek' => $investor->project?->nama_proyek,
            'status' => $investor->status,
            'created_at' => $investor->created_at,
        ]));
    }

    public function projects(): JsonResponse
    {
        return response()->json(Project::query()->orderBy('nama_proyek')->get(['id', 'nama_proyek']));
    }

    public function store(Request $request): JsonResponse
    {
        $investor = Investor::create($this->validatedData($request));

        return response()->json(['message' => 'Pemodal berhasil ditambahkan.', 'investor' => $investor], 201);
    }

    public function update(Request $request, Investor $investor): JsonResponse
    {
        $investor->update($this->validatedData($request, $investor));

        return response()->json(['message' => 'Pemodal berhasil diperbarui.']);
    }

    public function destroy(Investor $investor): JsonResponse
    {
        $investor->delete();

        return response()->json(['message' => 'Pemodal berhasil dihapus.']);
    }

    private function validatedData(Request $request, ?Investor $investor = null): array
    {
        $request->merge(['username' => trim((string) $request->input('no_telp'))]);
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'jenis' => ['required', Rule::in(['modal', 'investor'])],
            'persentase' => ['nullable', 'numeric', 'min:0', 'max:100', 'required_if:jenis,modal'],
            'no_telp' => ['required', 'string', 'max:40'],
            'username' => ['required', 'string', 'max:255', Rule::unique('investors', 'username')->ignore($investor?->id)],
            'password' => [$investor ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'project_id' => ['nullable', 'integer', Rule::exists('projects', 'id')],
            'status' => ['required', Rule::in(['aktif', 'non_aktif'])],
        ]);

        if ($data['jenis'] !== 'modal') {
            $data['persentase'] = null;
        }
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        return $data;
    }
}
