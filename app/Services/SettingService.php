<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Profil dan pengaturan kost. Nilai disimpan di tabel `settings`,
 * di-cache, dan jatuh ke nilai bawaan di config/kost.php bila belum diisi.
 */
class SettingService
{
    private const CACHE_KEY = 'kost.settings';

    /** @var array<string, string|null>|null */
    private ?array $loaded = null;

    public function get(string $key, ?string $default = null): ?string
    {
        $value = $this->all()[$key] ?? null;

        return ($value === null || $value === '') ? $default : $value;
    }

    public function bool(string $key): bool
    {
        return filter_var($this->get($key), FILTER_VALIDATE_BOOL);
    }

    public function int(string $key, int $default = 0): int
    {
        return (int) ($this->get($key) ?? $default);
    }

    /**
     * Teks multi-baris menjadi daftar, misalnya aturan kost.
     *
     * @return list<string>
     */
    public function lines(string $key): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $this->get($key)))));
    }

    /**
     * @return array<string, string|null>
     */
    public function all(): array
    {
        return $this->loaded ??= array_merge(
            config('kost.defaults', []),
            $this->stored(),
        );
    }

    /**
     * @param  array<string, string|int|bool|null>  $values
     */
    public function update(array $values): void
    {
        DB::transaction(function () use ($values) {
            foreach ($values as $key => $value) {
                Setting::updateOrCreate(
                    ['key' => $key],
                    ['value' => is_bool($value) ? ($value ? '1' : '0') : ($value === null ? null : (string) $value)],
                );
            }
        });

        Cache::forget(self::CACHE_KEY);
        $this->loaded = null;
    }

    /**
     * @return array<string, string|null>
     */
    private function stored(): array
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, fn () => Schema::hasTable('settings')
                ? Setting::query()->pluck('value', 'key')->all()
                : []);
        } catch (Throwable) {
            // Database belum siap (misalnya saat instalasi): pakai nilai bawaan.
            return [];
        }
    }
}
