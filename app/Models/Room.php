<?php

namespace App\Models;

use App\Enums\BookingStatus;
use App\Enums\ContractStatus;
use App\Enums\RoomStatus;
use Database\Factories\RoomFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['code', 'name', 'floor', 'size', 'monthly_price', 'description'])]
class Room extends Model
{
    /** @use HasFactory<RoomFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'tersedia',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'floor' => 'integer',
            'monthly_price' => 'integer',
            'status' => RoomStatus::class,
        ];
    }

    /**
     * Kode kamar dipakai di URL, misalnya /admin/kamar/K01.
     */
    public function getRouteKeyName(): string
    {
        return 'code';
    }

    /**
     * @return HasMany<RoomPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(RoomPhoto::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasOne<RoomPhoto, $this>
     */
    public function coverPhoto(): HasOne
    {
        return $this->hasOne(RoomPhoto::class)->ofMany(['sort_order' => 'min', 'id' => 'min']);
    }

    /**
     * @return BelongsToMany<Facility, $this>
     */
    public function facilities(): BelongsToMany
    {
        return $this->belongsToMany(Facility::class)->orderBy('sort_order');
    }

    /**
     * Semua kontrak di kamar ini, terbaru dulu (riwayat penghuni).
     *
     * @return HasMany<Contract, $this>
     */
    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class)->latest('start_date');
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Booking yang sudah diterima pemilik dan sedang menahan kamar ini.
     *
     * @return HasOne<Booking, $this>
     */
    public function acceptedBooking(): HasOne
    {
        return $this->hasOne(Booking::class)->where('status', BookingStatus::Diterima)->latestOfMany();
    }

    /**
     * @return HasOne<Contract, $this>
     */
    public function activeContract(): HasOne
    {
        return $this->hasOne(Contract::class)->where('status', ContractStatus::Aktif);
    }

    #[Scope]
    protected function available(Builder $query): void
    {
        $query->where('status', RoomStatus::Tersedia);
    }

    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('code');
    }

    public function isAvailable(): bool
    {
        return $this->status === RoomStatus::Tersedia;
    }

    /**
     * Nomor pintu tanpa awalan, misalnya "K03" menjadi "3".
     */
    public function doorNumber(): string
    {
        return ltrim(preg_replace('/\D+/', '', $this->code) ?: $this->code, '0') ?: $this->code;
    }
}
