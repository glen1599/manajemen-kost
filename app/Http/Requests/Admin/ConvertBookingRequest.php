<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesMoney;
use App\Services\ContractService;
use Illuminate\Foundation\Http\FormRequest;

class ConvertBookingRequest extends FormRequest
{
    use NormalizesMoney;

    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeMoney(['monthly_rent', 'deposit']);

        if (is_string($this->input('nik'))) {
            $this->merge(['nik' => preg_replace('/\s+/', '', $this->input('nik'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nik' => ['nullable', 'digits:16'],
            'start_date' => ['required', 'date'],
            'duration_months' => ['required', 'integer', 'between:1,36'],
            'monthly_rent' => ['required', 'integer', 'min:0', 'max:100000000'],
            'deposit' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'due_day' => ['nullable', 'integer', 'between:1,'.ContractService::MAX_DUE_DAY],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nik' => 'NIK',
            'start_date' => 'tanggal mulai',
            'duration_months' => 'durasi',
            'monthly_rent' => 'sewa per bulan',
            'deposit' => 'deposit',
            'due_day' => 'tanggal jatuh tempo',
        ];
    }
}
