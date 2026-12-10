<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'period_start', 'period_end', 'basic_pay', 'deductions', 'phic', 'hdmf', 'net_pay', 'status', 'paid_at', 'recorded_by'])]
class PayrollRecord extends Model
{
    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'paid_at' => 'datetime',
            'basic_pay' => 'decimal:2',
            'deductions' => 'decimal:2',
            'phic' => 'decimal:2',
            'hdmf' => 'decimal:2',
            'net_pay' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
