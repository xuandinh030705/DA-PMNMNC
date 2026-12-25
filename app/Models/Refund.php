<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Refund extends Model
{
    protected $fillable = ['ticket_id', 'amount', 'reason'];

    protected function casts(): array
    {
        return ['processed_at' => 'datetime', 'amount' => 'integer'];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'completed' => 'Đã hoàn tiền',
            'rejected' => 'Từ chối hoàn tiền',
            default => 'Chờ hoàn tiền',
        };
    }
}
