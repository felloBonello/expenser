<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Receipt extends Model
{
    /** @use HasFactory<\Database\Factories\ReceiptFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'expense_job_id',
        'image_path',
        'parsed_data',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'parsed_data' => 'array',
        ];
    }

    /**
     * Get the expense job that owns this receipt.
     */
    public function expenseJob(): BelongsTo
    {
        return $this->belongsTo(ExpenseJob::class);
    }
}
