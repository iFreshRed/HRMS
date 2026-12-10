<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['department_id', 'recorded_by', 'transaction_date', 'type', 'category', 'payee', 'amount', 'reference', 'notes', 'status'])]
class FinanceTransaction extends Model
{
    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
