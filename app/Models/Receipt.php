<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Receipt extends Model
{
    protected $fillable = ['tanggal_transaksi', 'investor_id', 'project_id', 'kode', 'jenis_transaksi', 'nominal_uang', 'bunga', 'tanggal_jatuh_tempo', 'tanggal_jatuh_tempo_2', 'tanggal_jatuh_tempo_3', 'tanggal_jatuh_tempo_4', 'keterangan'];

    protected function casts(): array
    {
        return ['tanggal_transaksi' => 'date', 'tanggal_jatuh_tempo' => 'date', 'tanggal_jatuh_tempo_2' => 'date', 'tanggal_jatuh_tempo_3' => 'date', 'tanggal_jatuh_tempo_4' => 'date', 'nominal_uang' => 'decimal:2', 'bunga' => 'decimal:2'];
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
