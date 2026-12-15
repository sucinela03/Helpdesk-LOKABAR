<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::table('roles')->insert([
            [
                'name' => 'Admin',
                'slug' => 'admin',
                'description' => 'Mengelola pengguna, kategori, tiket, laporan, dan pengaturan sistem.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Petugas',
                'slug' => 'petugas',
                'description' => 'Menangani dan menyelesaikan tiket helpdesk.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Pegawai',
                'slug' => 'pegawai',
                'description' => 'Membuat tiket dan memantau penyelesaian tiket.',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
}
