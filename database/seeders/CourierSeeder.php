<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Courier;

class CourierSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $couriers = [
            // name, email, phone, level
            ['Budi Agung', 'budi@example.com', '08123456789', 2],
            ['Andi Saputra', 'ansap@example.com', '08123456999', 3],
            ['Dewi Citra', 'dews@example.com', '08100456789', 1],
            ['Dimas Pratama', 'dimspat@example.com', '08123453789', 5],
            ['Budiono Hadi Agung', 'budiono@example.com', '08123450001', 3],
            ['Siti Rahmawati', 'siti@example.com', '08123450002', 2],
            ['Agung Wijaya', 'agung@example.com', '08123450003', 4],
            ['Budi Santoso', 'santoso@example.com', '08123450004', 1],
            ['Rina Marlina', 'rina@example.com', '08123450005', 5],
            ['Eko Prasetyo', 'eko@example.com', '08123450006', 4],
        ];

        foreach ($couriers as $i => [$name, $email, $phone, $level]) {
            Courier::firstOrNew(['email' => $email])
                ->forceFill([
                    'name' => $name,
                    'phone' => $phone,
                    'level' => $level,
                    'created_at' => now()->subDays(10 - $i),
                ])
                ->save();
        }
    }
}
