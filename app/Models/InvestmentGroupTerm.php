<?php

namespace App\Models;

use Database\Factories\InvestmentGroupTermFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvestmentGroupTerm extends Model
{
    /** @use HasFactory<InvestmentGroupTermFactory> */
    use HasFactory;

    protected $fillable = ['investment_group_id', 'termin', 'tanggal_jatuh_tempo'];

    protected function casts(): array
    {
        return ['tanggal_jatuh_tempo' => 'date', 'termin' => 'integer'];
    }

    public function investmentGroup(): BelongsTo
    {
        return $this->belongsTo(InvestmentGroup::class);
    }
}
