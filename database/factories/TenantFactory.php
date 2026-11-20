<?php

namespace Database\Factories;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $gender = fake()->randomElement(['laki-laki', 'perempuan']);

        return [
            'full_name' => fake()->name($gender === 'laki-laki' ? 'male' : 'female'),
            'nik' => '6206'.fake()->numerify('############'),
            'gender' => $gender,
            'phone' => '08'.fake()->numerify('##########'),
            'email' => fake()->optional()->safeEmail(),
            'origin_address' => fake()->city(),
            'occupation' => fake()->randomElement(['Mahasiswa', 'Karyawan swasta', 'Guru honorer', 'Perawat', 'ASN']),
            'emergency_name' => fake()->name(),
            'emergency_phone' => '08'.fake()->numerify('##########'),
            'emergency_relation' => fake()->randomElement(['Orang tua', 'Kakak', 'Paman']),
        ];
    }
}
