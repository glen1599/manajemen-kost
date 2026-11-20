<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Formulir booking publik (tanpa login). Dipakai juga oleh REST API.
 */
class StoreBookingRequest extends FormRequest
{
    /** @var list<int> */
    public const DURATIONS = [1, 3, 6, 12];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'room_id' => ['required', 'integer', Rule::exists('rooms', 'id')],
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^(\+62|62|0)8[0-9\s-]{7,14}$/'],
            'email' => ['nullable', 'email', 'max:100'],
            'gender' => ['nullable', 'in:laki-laki,perempuan'],
            'occupation' => ['nullable', 'string', 'max:60'],
            'planned_move_in' => ['required', 'date', 'after_or_equal:today', 'before_or_equal:'.today()->addMonths(6)->toDateString()],
            'duration_months' => ['required', 'integer', Rule::in(self::DURATIONS)],
            'survey_at' => ['nullable', 'date', 'after:now'],
            'message' => ['nullable', 'string', 'max:1000'],
            'agreement' => [$this->expectsJson() ? 'nullable' : 'accepted'],
            // Kolom jebakan untuk bot: manusia tidak melihat dan tidak mengisinya.
            'website' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function bookingData(): array
    {
        return $this->safe()->except(['agreement', 'website']);
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'room_id' => 'kamar',
            'name' => 'nama',
            'phone' => 'nomor WhatsApp',
            'gender' => 'jenis kelamin',
            'occupation' => 'pekerjaan',
            'planned_move_in' => 'rencana tanggal masuk',
            'duration_months' => 'durasi sewa',
            'survey_at' => 'jadwal survei',
            'message' => 'pesan',
            'agreement' => 'persetujuan',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Nomor WhatsApp harus nomor Indonesia, misalnya 081234567890.',
            'planned_move_in.after_or_equal' => 'Rencana tanggal masuk tidak boleh sebelum hari ini.',
            'planned_move_in.before_or_equal' => 'Rencana tanggal masuk paling lambat 6 bulan dari sekarang.',
            'survey_at.after' => 'Jadwal survei harus setelah waktu sekarang.',
            'agreement.accepted' => 'Centang persetujuan agar pemilik bisa menghubungi Anda.',
        ];
    }
}
