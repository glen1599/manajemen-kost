<?php

namespace App\Http\Requests\Concerns;

/**
 * Mengubah input rupiah seperti "Rp850.000" atau "850.000" menjadi 850000
 * sebelum divalidasi.
 */
trait NormalizesMoney
{
    /**
     * @param  list<string>  $fields
     */
    protected function normalizeMoney(array $fields): void
    {
        $normalized = [];

        foreach ($fields as $field) {
            $value = $this->input($field);

            if (is_string($value) && $value !== '') {
                $digits = preg_replace('/\D+/', '', $value);
                $normalized[$field] = $digits === '' ? $value : (int) $digits;
            }
        }

        $this->merge($normalized);
    }
}
