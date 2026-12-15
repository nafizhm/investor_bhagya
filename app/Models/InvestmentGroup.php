<?php

namespace App\Models;

use Database\Factories\InvestmentGroupFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InvestmentGroup extends Model
{
    /** @use HasFactory<InvestmentGroupFactory> */
    use HasFactory;

    protected $fillable = ['investor_id', 'project_id', 'kode', 'tanggal_mulai', 'bunga'];

    protected function casts(): array
    {
        return ['tanggal_mulai' => 'date', 'bunga' => 'decimal:2'];
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class);
    }

    public function terms(): HasMany
    {
        return $this->hasMany(InvestmentGroupTerm::class)->orderBy('termin');
    }

    public function investor(): BelongsTo
    {
        return $this->belongsTo(Investor::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
