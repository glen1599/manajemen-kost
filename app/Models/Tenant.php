<?php

namespace App\Models;

use App\Enums\ContractStatus;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'full_name', 'nik', 'gender', 'phone', 'email', 'origin_address', 'occupation',
    'emergency_name', 'emergency_phone', 'emergency_relation', 'notes',
])]
#[Hidden(['nik', 'ktp_path'])]
class Tenant extends Model
{
    /** @use HasFactory<TenantFactory> */
    use HasFactory;

    /**
     * NIK dienkripsi di database karena termasuk data pribadi.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nik' => 'encrypted',
        ];
    }

    /**
     * Akun login portal penyewa (opsional).
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<Contract, $this>
     */
    public function contracts(): HasMany
    {
        return $this->hasMany(Contract::class)->latest('start_date');
    }

    /**
     * @return HasOne<Contract, $this>
     */
    public function activeContract(): HasOne
    {
        return $this->hasOne(Contract::class)->where('status', ContractStatus::Aktif);
    }

    /**
     * @return HasMany<Complaint, $this>
     */
    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class)->latest();
    }

    #[Scope]
    protected function withoutActiveContract(Builder $query): void
    {
        $query->whereDoesntHave('contracts', fn (Builder $contracts) => $contracts->where('status', ContractStatus::Aktif));
    }

    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $query->when($term, fn (Builder $query) => $query->where(function (Builder $query) use ($term) {
            $query->where('full_name', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%");
        }));
    }

    public function hasKtp(): bool
    {
        return $this->ktp_path !== null;
    }

    /**
     * NIK yang disamarkan untuk tampilan, misalnya 6206••••••••0012.
     */
    public function maskedNik(): ?string
    {
        if (! $this->nik) {
            return null;
        }

        return substr($this->nik, 0, 4).str_repeat('•', max(strlen($this->nik) - 8, 0)).substr($this->nik, -4);
    }
}
