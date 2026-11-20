<?php

namespace App\Models;

use App\Enums\BookingStatus;
use Database\Factories\BookingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'room_id', 'name', 'phone', 'email', 'gender', 'occupation',
    'planned_move_in', 'duration_months', 'survey_at', 'message',
])]
class Booking extends Model
{
    /** @use HasFactory<BookingFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'baru',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'planned_move_in' => 'date',
            'survey_at' => 'datetime',
            'duration_months' => 'integer',
            'status' => BookingStatus::class,
            'dp_amount' => 'integer',
            'dp_deadline' => 'date',
            'dp_paid_at' => 'datetime',
            'handled_at' => 'datetime',
        ];
    }

    /**
     * Kode booking dipakai di URL dan untuk cek status.
     */
    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * @return BelongsTo<Contract, $this>
     */
    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    #[Scope]
    protected function withStatus(Builder $query, BookingStatus ...$statuses): void
    {
        $query->whereIn('status', $statuses);
    }

    public function isDownPaymentPaid(): bool
    {
        return $this->dp_paid_at !== null;
    }

    /**
     * Booking diterima tetapi batas pelunasan DP sudah lewat.
     */
    public function isDownPaymentOverdue(): bool
    {
        return $this->status === BookingStatus::Diterima
            && ! $this->isDownPaymentPaid()
            && $this->dp_deadline !== null
            && $this->dp_deadline->lt(today());
    }
}
