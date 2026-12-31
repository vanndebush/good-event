<?php

namespace App\Models;

use App\Enums\TransferStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class TicketTransfer extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'ticket_id',
        'sender_id',
        'recipient_id',
        'code_hash',
        'status',
        'failed_attempts',
        'expires_at',
        'resolved_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (TicketTransfer $transfer): void {
            $transfer->id ??= Str::lower((string) Str::ulid());
        });
    }

    protected function casts(): array
    {
        return [
            'sender_id' => 'integer',
            'recipient_id' => 'integer',
            'failed_attempts' => 'integer',
            'status' => TransferStatus::class,
            'expires_at' => 'immutable_datetime',
            'resolved_at' => 'immutable_datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_id');
    }
}
