<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class Investor extends Authenticatable
{
    protected $fillable = ['nama', 'jenis', 'persentase', 'no_telp', 'username', 'password', 'alamat', 'project_id', 'status'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function receipts()
    {
        return $this->hasMany(Receipt::class);
    }

    public function withdrawals()
    {
        return $this->hasMany(Withdrawal::class);
    }

    public function scopeForActiveProject($query)
    {
        $projectId = session('active_project_id');
        return $projectId ? $query->where('project_id', $projectId) : $query->whereRaw('1 = 0');
    }
}
