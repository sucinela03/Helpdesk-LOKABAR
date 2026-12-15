<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        DB::table('categories')->insert([
            [
                'name' => 'Hardware',
                'parent_id' => null,
                'description' => 'Masalah perangkat keras komputer dan perangkat pendukung.',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Jaringan',
                'parent_id' => null,
                'description' => 'Masalah jaringan, internet, WiFi, dan koneksi.',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Software',
                'parent_id' => null,
                'description' => 'Masalah aplikasi, sistem operasi, dan perangkat lunak.',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Akun & Akses',
                'parent_id' => null,
                'description' => 'Masalah akun, password, hak akses, dan autentikasi.',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Perangkat',
                'parent_id' => null,
                'description' => 'Masalah perangkat pendukung lainnya.',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Lainnya',
                'parent_id' => null,
                'description' => 'Masalah yang tidak termasuk kategori lainnya.',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
