<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesMoney;
use Illuminate\Foundation\Http\FormRequest;

class ExtendContractRequest extends FormRequest
{
    use NormalizesMoney;

    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeMoney(['monthly_rent']);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'duration_months' => ['required', 'integer', 'between:1,36'],
            'monthly_rent' => ['required', 'integer', 'min:0', 'max:100000000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'duration_months' => 'durasi perpanjangan',
            'monthly_rent' => 'harga sewa per bulan',
        ];
    }
}
