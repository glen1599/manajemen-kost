<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class TenantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('nik'))) {
            $this->merge(['nik' => preg_replace('/\s+/', '', $this->input('nik'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $phone = ['regex:/^(\+62|62|0)8[0-9\s-]{7,14}$/'];

        return [
            'full_name' => ['required', 'string', 'max:100'],
            'nik' => ['nullable', 'digits:16'],
            'gender' => ['nullable', 'in:laki-laki,perempuan'],
            'phone' => ['required', 'string', 'max:20', ...$phone],
            'email' => ['nullable', 'email', 'max:100'],
            'origin_address' => ['nullable', 'string', 'max:500'],
            'occupation' => ['nullable', 'string', 'max:60'],
            'emergency_name' => ['nullable', 'string', 'max:100'],
            'emergency_phone' => ['nullable', 'string', 'max:20', ...$phone],
            'emergency_relation' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'ktp' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ];
    }

    /**
     * Data untuk disimpan ke model (tanpa berkas).
     *
     * @return array<string, mixed>
     */
    public function tenantData(): array
    {
        return $this->safe()->except('ktp');
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'full_name' => 'nama lengkap',
            'nik' => 'NIK',
            'gender' => 'jenis kelamin',
            'phone' => 'nomor HP',
            'origin_address' => 'alamat asal',
            'occupation' => 'pekerjaan',
            'emergency_name' => 'nama kontak darurat',
            'emergency_phone' => 'nomor kontak darurat',
            'emergency_relation' => 'hubungan',
            'notes' => 'catatan',
            'ktp' => 'scan KTP',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Nomor HP harus nomor Indonesia, misalnya 081234567890.',
            'emergency_phone.regex' => 'Nomor kontak darurat harus nomor Indonesia, misalnya 081234567890.',
        ];
    }
}
