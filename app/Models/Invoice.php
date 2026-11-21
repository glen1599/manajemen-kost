<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;

#[Fillable(['number', 'contract_id', 'period_start', 'period_end', 'due_date', 'notes'])]
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'belum_bayar',
        'subtotal' => 0,
        'late_fee' => 0,
        'total' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'due_date' => 'date',
            'subtotal' => 'integer',
            'late_fee' => 'integer',
            'total' => 'integer',
            'status' => InvoiceStatus::class,
            'paid_at' => 'datetime',
        ];
    }

    /**
     * Nomor tagihan dipakai di URL, misalnya /admin/tagihan/INV-202612-0003.
     */
    public function getRouteKeyName(): string
    {
        return 'number';
    }

    /**
     * @return BelongsTo<Contract, $this>
     */
    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    /**
     * @return HasOneThrough<Tenant, Contract, $this>
     */
    public function tenant(): HasOneThrough
    {
        return $this->hasOneThrough(Tenant::class, Contract::class, 'id', 'id', 'contract_id', 'tenant_id');
    }

    /**
     * @return HasMany<InvoiceItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('id');
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest();
    }

    /**
     * Pembayaran yang sudah diverifikasi (untuk kuitansi).
     *
     * @return HasOne<Payment, $this>
     */
    public function acceptedPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->where('status', PaymentStatus::Diterima)->latestOfMany();
    }

    #[Scope]
    protected function unpaid(Builder $query): void
    {
        $query->whereIn('status', InvoiceStatus::unpaid());
    }

    /**
     * Tunggakan: lewat jatuh tempo dan belum ada bukti bayar yang sedang diverifikasi.
     */
    #[Scope]
    protected function overdue(Builder $query): void
    {
        $query->whereIn('status', [InvoiceStatus::BelumBayar, InvoiceStatus::Terlambat])
            ->whereDate('due_date', '<', today());
    }

    public function isPaid(): bool
    {
        return $this->status === InvoiceStatus::Lunas;
    }

    /**
     * Penyewa masih bisa mengunggah bukti bayar.
     */
    public function acceptsPayment(): bool
    {
        return in_array($this->status, [InvoiceStatus::BelumBayar, InvoiceStatus::Terlambat], true);
    }

    /**
     * Nama periode, misalnya "Desember 2026".
     */
    public function periodLabel(): string
    {
        return $this->period_start->translatedFormat('F Y');
    }

    public function daysUntilDue(): int
    {
        return (int) today()->diffInDays($this->due_date, false);
    }
}
