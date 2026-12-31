<?php

namespace App\Models;

use App\Enums\TicketStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Ticket extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'event_id',
        'owner_id',
        'status',
        'ownership_version',
        'signature',
        'issued_at',
        'claimed_at',
        'used_at',
        'scanned_by',
    ];

    protected static function booted(): void
    {
        static::creating(function (Ticket $ticket): void {
            $ticket->id ??= Str::lower((string) Str::ulid());
        });
    }

    protected function casts(): array
    {
        return [
            'event_id' => 'integer',
            'owner_id' => 'integer',
            'ownership_version' => 'integer',
            'status' => TicketStatus::class,
            'issued_at' => 'immutable_datetime',
            'claimed_at' => 'immutable_datetime',
            'used_at' => 'immutable_datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function scanner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'scanned_by');
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(TicketTransfer::class);
    }
}
