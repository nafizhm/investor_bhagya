<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Withdrawal extends Model
{
    protected $fillable = ['investor_id', 'project_id', 'kode', 'jenis_transaksi', 'jenis_penarikan', 'tanggal_penarikan', 'nominal_uang', 'keterangan', 'investment_group_id'];

    public function investmentGroup(): BelongsTo
    {
        return $this->belongsTo(InvestmentGroup::class);
    }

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
