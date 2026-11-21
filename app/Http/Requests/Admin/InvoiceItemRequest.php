<?php

namespace App\Http\Requests\Admin;

use App\Enums\InvoiceItemType;
use App\Http\Requests\Concerns\NormalizesMoney;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InvoiceItemRequest extends FormRequest
{
    use NormalizesMoney;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can('update', $this->route('invoice'));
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
            'type' => ['required', Rule::enum(InvoiceItemType::class)->only(InvoiceItemType::extras())],
            'description' => ['required', 'string', 'max:120'],
            'amount' => ['required', 'integer', 'min:1', 'max:100000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'type' => 'jenis biaya',
            'description' => 'keterangan',
            'amount' => 'jumlah',
        ];
    }
}
