<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesMoney;
use App\Services\ContractService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContractRequest extends FormRequest
{
    use NormalizesMoney;

    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeMoney(['monthly_rent', 'deposit']);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tenant_id' => ['required', 'integer', Rule::exists('tenants', 'id')],
            'room_id' => ['required', 'integer', Rule::exists('rooms', 'id')],
            'start_date' => ['required', 'date'],
            'duration_months' => ['required', 'integer', 'between:1,36'],
            'monthly_rent' => ['required', 'integer', 'min:0', 'max:100000000'],
            'deposit' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'due_day' => ['nullable', 'integer', 'between:1,'.ContractService::MAX_DUE_DAY],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'tenant_id' => 'penyewa',
            'room_id' => 'kamar',
            'start_date' => 'tanggal mulai',
            'duration_months' => 'durasi',
            'monthly_rent' => 'harga sewa per bulan',
            'deposit' => 'deposit',
            'due_day' => 'tanggal jatuh tempo',
            'notes' => 'catatan',
        ];
    }
}
