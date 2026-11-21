<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\NormalizesMoney;
use Illuminate\Foundation\Http\FormRequest;

class SettingsRequest extends FormRequest
{
    use NormalizesMoney;

    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeMoney(['denda_nominal', 'denda_maks']);
        $this->merge(['denda_aktif' => $this->boolean('denda_aktif')]);

        // Pemilik sering menempel seluruh kode <iframe> dari Google Maps; ambil URL-nya saja.
        $embed = (string) $this->input('maps_embed');

        if (preg_match('/src="([^"]+)"/', $embed, $match)) {
            $this->merge(['maps_embed' => html_entity_decode($match[1])]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $phone = 'regex:/^(\+62|62|0)8[0-9\s-]{7,14}$/';

        return [
            'nama' => ['required', 'string', 'max:60'],
            'tagline' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'alamat' => ['required', 'string', 'max:255'],
            'whatsapp' => ['required', 'string', 'max:20', $phone],
            'tipe' => ['required', 'in:putra,putri,campur'],
            // Hanya peta Google: kode "Sematkan peta" (/maps/embed) atau tautan ?output=embed.
            'maps_embed' => ['nullable', 'url:https', 'max:2000', 'regex:#^https://(www\.google\.com/maps/embed|(maps|www)\.google\.com/maps\?.*output=embed)#'],
            'maps_link' => ['nullable', 'url:https', 'max:500'],
            'aturan' => ['nullable', 'string', 'max:3000'],
            'jam_survei' => ['nullable', 'string', 'max:120'],
            'bank_nama' => ['nullable', 'string', 'max:40'],
            'bank_nomor' => ['nullable', 'string', 'max:30'],
            'bank_atas_nama' => ['nullable', 'string', 'max:60'],
            'tagihan_hari_sebelum' => ['required', 'integer', 'between:0,28'],
            'denda_aktif' => ['boolean'],
            'denda_tipe' => ['required', 'in:tetap,harian'],
            'denda_nominal' => ['required', 'integer', 'min:0', 'max:10000000'],
            'denda_toleransi' => ['required', 'integer', 'between:0,30'],
            'denda_maks' => ['nullable', 'integer', 'min:0', 'max:100000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nama' => 'nama kost',
            'tagline' => 'kalimat pembuka',
            'whatsapp' => 'nomor WhatsApp',
            'tipe' => 'jenis kost',
            'maps_embed' => 'URL embed peta',
            'maps_link' => 'tautan Google Maps',
            'jam_survei' => 'jam survei',
            'bank_nama' => 'nama bank',
            'bank_nomor' => 'nomor rekening',
            'bank_atas_nama' => 'atas nama rekening',
            'tagihan_hari_sebelum' => 'jarak pembuatan tagihan',
            'denda_tipe' => 'jenis denda',
            'denda_nominal' => 'nominal denda',
            'denda_toleransi' => 'masa toleransi',
            'denda_maks' => 'denda maksimal',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'whatsapp.regex' => 'Nomor WhatsApp harus nomor Indonesia, misalnya 081234567890.',
            'maps_embed.regex' => 'Tempel kode atau URL dari menu Bagikan → Sematkan peta di Google Maps.',
        ];
    }
}
