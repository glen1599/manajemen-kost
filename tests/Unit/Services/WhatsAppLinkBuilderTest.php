<?php

namespace Tests\Unit\Services;

use App\Services\WhatsAppLinkBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class WhatsAppLinkBuilderTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function nomor(): array
    {
        return [
            'awalan 0' => ['081234567890', '6281234567890'],
            'dengan tanda hubung' => ['0812-3456-7890', '6281234567890'],
            'sudah +62' => ['+62 812 3456 7890', '6281234567890'],
            'tanpa 0' => ['81234567890', '6281234567890'],
        ];
    }

    #[DataProvider('nomor')]
    public function test_menormalkan_nomor_indonesia(string $input, string $expected): void
    {
        $this->assertSame($expected, (new WhatsAppLinkBuilder)->normalizeNumber($input));
    }

    public function test_pesan_dikodekan_di_url(): void
    {
        $url = (new WhatsAppLinkBuilder)->link('0812', 'Halo, kamar 3 kosong?');

        $this->assertSame('https://wa.me/62812?text=Halo%2C%20kamar%203%20kosong%3F', $url);
    }
}
