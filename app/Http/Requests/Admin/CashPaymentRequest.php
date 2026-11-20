<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesMoney;
use Illuminate\Foundation\Http\FormRequest;

class CashPaymentRequest extends FormRequest
{
    use NormalizesMoney;

    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeMoney(['amount']);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'amount' => 'jumlah diterima',
            'paid_on' => 'tanggal bayar',
            'note' => 'catatan',
        ];
    }
}
