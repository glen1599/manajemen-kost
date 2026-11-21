<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\StoreBookingRequest as WebStoreBookingRequest;
use App\Models\Room;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Booking lewat REST API. Aturannya sama dengan formulir web, tetapi nama
 * kolomnya berbahasa Indonesia agar konsisten dengan respons API.
 */
class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('kode_kamar'))) {
            $this->merge(['kode_kamar' => strtoupper(trim($this->input('kode_kamar')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'kode_kamar' => ['required', 'string', Rule::exists('rooms', 'code')],
            'nama' => ['required', 'string', 'min:3', 'max:100'],
            'nomor_hp' => ['required', 'string', 'max:20', 'regex:/^(\+62|62|0)8[0-9\s-]{7,14}$/'],
            'email' => ['nullable', 'email', 'max:100'],
            'jenis_kelamin' => ['nullable', 'in:laki-laki,perempuan'],
            'pekerjaan' => ['nullable', 'string', 'max:60'],
            'rencana_masuk' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.today()->addMonths(6)->toDateString()],
            'durasi_bulan' => ['required', 'integer', Rule::in(WebStoreBookingRequest::DURATIONS)],
            'jadwal_survei' => ['nullable', 'date', 'after:now'],
            'pesan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Data dalam bentuk yang dipakai BookingService.
     *
     * @return array<string, mixed>
     */
    public function bookingData(): array
    {
        $data = $this->validated();

        return [
            'room_id' => Room::where('code', $data['kode_kamar'])->value('id'),
            'name' => $data['nama'],
            'phone' => $data['nomor_hp'],
            'email' => $data['email'] ?? null,
            'gender' => $data['jenis_kelamin'] ?? null,
            'occupation' => $data['pekerjaan'] ?? null,
            'planned_move_in' => $data['rencana_masuk'],
            'duration_months' => (int) $data['durasi_bulan'],
            'survey_at' => $data['jadwal_survei'] ?? null,
            'message' => $data['pesan'] ?? null,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'kode_kamar' => 'kode kamar',
            'nomor_hp' => 'nomor WhatsApp',
            'jenis_kelamin' => 'jenis kelamin',
            'rencana_masuk' => 'rencana tanggal masuk',
            'durasi_bulan' => 'durasi sewa',
            'jadwal_survei' => 'jadwal survei',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode_kamar.exists' => 'Kode kamar tidak ditemukan.',
            'nomor_hp.regex' => 'Nomor WhatsApp harus nomor Indonesia, misalnya 081234567890.',
            'rencana_masuk.after_or_equal' => 'Rencana tanggal masuk tidak boleh sebelum hari ini.',
        ];
    }
}
