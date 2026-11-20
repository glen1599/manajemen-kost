<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesMoney;
use App\Models\Invoice;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Penyewa mengunggah bukti transfer (web dan REST API).
 */
class UploadPaymentProofRequest extends FormRequest
{
    use NormalizesMoney;

    public const MAX_KILOBYTES = 4096;

    public function authorize(): bool
    {
        /** @var Invoice $invoice */
        $invoice = $this->route('invoice');

        // Hanya pemilik tagihan. Status tagihan (lunas/menunggu) dicek PaymentService
        // agar penyewa mendapat pesan yang jelas, bukan sekadar "akses ditolak".
        return (bool) $this->user()?->isPenyewa() && $this->user()->can('view', $invoice);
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
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:'.self::MAX_KILOBYTES],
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
            'proof' => 'bukti transfer',
            'amount' => 'jumlah transfer',
            'paid_on' => 'tanggal transfer',
            'note' => 'catatan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'proof.mimes' => 'Bukti transfer harus berupa foto (JPG, PNG, WebP) atau PDF.',
            'proof.max' => 'Ukuran bukti transfer maksimal 4 MB.',
        ];
    }
}
