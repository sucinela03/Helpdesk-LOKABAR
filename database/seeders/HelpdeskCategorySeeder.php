<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class HelpdeskCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Gangguan Jaringan Internet / Wi-Fi Kantor',
            'Perbaikan Hardware (Komputer/Laptop/Printer Dinas)',
            'Kendala Aplikasi Kejaksaan (Simkari, Case Management System, dll.)',
            'Reset Password / Pembuatan Email Resmi Kejaksaan',
            'Permohonan Lisensi Software / Akses Folder Bersama',
        ];

        foreach ($categories as $name) {
            Category::updateOrCreate(
                [
                    'name' => $name,
                ],
                [
                    'department_id' => null,
                    'is_active' => true,
                ]
            );
        }
    }
}
