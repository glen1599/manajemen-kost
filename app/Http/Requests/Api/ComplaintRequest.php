<?php

namespace App\Http\Requests\Api;

use App\Models\Complaint;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Pengajuan keluhan lewat REST API (multipart/form-data bila menyertakan foto).
 */
class ComplaintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('create', Complaint::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'min:5', 'max:120'],
            'penjelasan' => ['required', 'string', 'max:2000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }
}
