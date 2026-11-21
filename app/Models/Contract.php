<?php

namespace App\Models;

use App\Enums\ContractStatus;
use Database\Factories\ContractFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'number', 'tenant_id', 'room_id', 'parent_id', 'start_date', 'end_date', 'duration_months',
    'monthly_rent', 'deposit', 'due_day', 'status', 'ended_at', 'notes',
])]
class Contract extends Model
{
    /** @use HasFactory<ContractFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'ended_at' => 'date',
            'duration_months' => 'integer',
            'monthly_rent' => 'integer',
            'deposit' => 'integer',
            'due_day' => 'integer',
            'status' => ContractStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Tenant, $this>
     */
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    /**
     * @return BelongsTo<Room, $this>
     */
    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    /**
     * Kontrak sebelumnya bila kontrak ini hasil perpanjangan.
     *
     * @return BelongsTo<Contract, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Contract::class, 'parent_id');
    }

    /**
     * Kontrak lanjutan bila kontrak ini sudah diperpanjang.
     *
     * @return HasOne<Contract, $this>
     */
    public function renewal(): HasOne
    {
        return $this->hasOne(Contract::class, 'parent_id');
    }

    /**
     * @return HasMany<Invoice, $this>
     */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->orderBy('period_start');
    }

    /**
     * Booking asal kontrak ini, bila kontrak dibuat dari booking.
     *
     * @return HasOne<Booking, $this>
     */
    public function booking(): HasOne
    {
        return $this->hasOne(Booking::class);
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', ContractStatus::Aktif);
    }

    public function isActive(): bool
    {
        return $this->status === ContractStatus::Aktif;
    }

    /**
     * Kontrak aktif yang tanggal akhirnya sudah lewat dan perlu diperpanjang atau diakhiri.
     */
    public function isOverdueForRenewal(): bool
    {
        return $this->isActive() && $this->end_date->isPast() && ! $this->end_date->isToday();
    }

    public function daysUntilEnd(): int
    {
        return (int) today()->diffInDays($this->end_date, false);
    }
}
