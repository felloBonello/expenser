<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExpenseJob extends Model
{
    /** @use HasFactory<\Database\Factories\ExpenseJobFactory> */
    use HasFactory;

    protected $fillable = [
        'name',
    ];

    /**
     * Get the receipts for this expense job.
     */
    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class);
    }
}
