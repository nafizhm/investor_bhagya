<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Withdrawal extends Model
{
    protected $fillable = ['investor_id', 'project_id', 'kode', 'jenis_transaksi', 'jenis_penarikan', 'tanggal_penarikan', 'nominal_uang', 'keterangan'];

    protected function casts(): array
    {
        return ['tanggal_penarikan' => 'date', 'nominal_uang' => 'decimal:2'];
    }

    public function investor()
    {
        return $this->belongsTo(Investor::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
