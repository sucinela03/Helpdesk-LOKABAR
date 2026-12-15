<?php

namespace Database\Seeders;

use App\Models\Department;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            [
                'name' => 'Pembinaan',
                'slug' => 'pembinaan',
                'description' => 'Bidang Pembinaan.',
            ],
            [
                'name' => 'Intelijen',
                'slug' => 'intelijen',
                'description' => 'Bidang Intelijen.',
            ],
            [
                'name' => 'Tindak Pidana Umum',
                'slug' => 'tindak-pidana-umum',
                'description' => 'Bidang Tindak Pidana Umum.',
            ],
            [
                'name' => 'Tindak Pidana Khusus',
                'slug' => 'tindak-pidana-khusus',
                'description' => 'Bidang Tindak Pidana Khusus.',
            ],
            [
                'name' => 'Perdata dan Tata Usaha Negara (Datun)',
                'slug' => 'perdata-dan-tata-usaha-negara-datun',
                'description' => 'Bidang Perdata dan Tata Usaha Negara (Datun).',
            ],
            [
                'name' => 'Pidana Militer',
                'slug' => 'pidana-militer',
                'description' => 'Bidang Pidana Militer.',
            ],
            [
                'name' => 'Pemulihan Aset',
                'slug' => 'pemulihan-aset',
                'description' => 'Bidang Pemulihan Aset.',
            ],
            [
                'name' => 'Pengawasan',
                'slug' => 'pengawasan',
                'description' => 'Bidang Pengawasan.',
            ],
            [
                'name' => 'Bagian Tata Usaha',
                'slug' => 'bagian-tata-usaha',
                'description' => 'Bagian Tata Usaha.',
            ],
        ];

        foreach ($departments as $department) {
            Department::updateOrCreate(
                ['slug' => $department['slug']],
                $department
            );
        }
    }
}
