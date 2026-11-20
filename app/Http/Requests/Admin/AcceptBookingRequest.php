<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesMoney;
use Illuminate\Foundation\Http\FormRequest;

class AcceptBookingRequest extends FormRequest
{
    use NormalizesMoney;

    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeMoney(['dp_amount']);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'dp_amount' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'dp_deadline' => ['nullable', 'required_with:dp_amount', 'date', 'after_or_equal:today'],
            'admin_note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'dp_amount' => 'uang muka (DP)',
            'dp_deadline' => 'batas pelunasan',
            'admin_note' => 'catatan',
        ];
    }
}
