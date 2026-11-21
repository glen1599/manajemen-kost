<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\UploadPaymentProofRequest;
use App\Models\Invoice;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Unggah bukti transfer lewat REST API (multipart/form-data).
 */
class PaymentProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Invoice $invoice */
        $invoice = $this->route('invoice');

        return (bool) $this->user()?->isPenyewa() && $this->user()->can('view', $invoice);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'bukti' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:'.UploadPaymentProofRequest::MAX_KILOBYTES],
            'jumlah' => ['required', 'integer', 'min:1', 'max:100000000'],
            'tanggal_bayar' => ['required', 'date', 'before_or_equal:today'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'bukti' => 'bukti transfer',
            'tanggal_bayar' => 'tanggal transfer',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bukti.mimes' => 'Bukti transfer harus berupa foto (JPG, PNG, WebP) atau PDF.',
            'bukti.max' => 'Ukuran bukti transfer maksimal 4 MB.',
        ];
    }
}
