<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Receipt extends Model
{
    protected $fillable = ['tanggal_transaksi', 'investor_id', 'project_id', 'kode', 'jenis_transaksi', 'nominal_uang', 'bunga', 'tanggal_jatuh_tempo', 'tanggal_jatuh_tempo_2', 'tanggal_jatuh_tempo_3', 'tanggal_jatuh_tempo_4', 'keterangan', 'investment_group_id'];

    public function investmentGroup(): BelongsTo
    {
        return $this->belongsTo(InvestmentGroup::class);
    }

    public function applyGroupTerms(): void
    {
        if (! $this->investmentGroup) {
            return;
        }
        $this->kode = $this->investmentGroup->kode;
        $this->bunga = $this->investmentGroup->bunga;
        foreach (range(1, 4) as $term) {
            $field = $term === 1 ? 'tanggal_jatuh_tempo' : 'tanggal_jatuh_tempo_'.$term;
            $this->{$field} = $this->investmentGroup->terms->firstWhere('termin', $term)?->tanggal_jatuh_tempo;
        }
    }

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
