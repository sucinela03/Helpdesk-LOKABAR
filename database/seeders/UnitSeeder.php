<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            [
                'name' => 'Pembinaan',
                'code' => 'PEMBINAAN',
                'description' => 'Bidang Pembinaan',
            ],
            [
                'name' => 'Intelijen',
                'code' => 'INTELIJEN',
                'description' => 'Bidang Intelijen',
            ],
            [
                'name' => 'Tindak Pidana Umum',
                'code' => 'PIDUM',
                'description' => 'Bidang Tindak Pidana Umum',
            ],
            [
                'name' => 'Tindak Pidana Khusus',
                'code' => 'PIDSUS',
                'description' => 'Bidang Tindak Pidana Khusus',
            ],
            [
                'name' => 'Perdata dan Tata Usaha Negara (Datun)',
                'code' => 'DATUN',
                'description' => 'Bidang Perdata dan Tata Usaha Negara',
            ],
            [
                'name' => 'Pidana Militer',
                'code' => 'PIDMIL',
                'description' => 'Bidang Pidana Militer',
            ],
            [
                'name' => 'Pemulihan Aset',
                'code' => 'PEMULIHAN_ASET',
                'description' => 'Bidang Pemulihan Aset',
            ],
            [
                'name' => 'Pengawasan',
                'code' => 'PENGAWASAN',
                'description' => 'Bidang Pengawasan',
            ],
            [
                'name' => 'Bagian Tata Usaha',
                'code' => 'BAGIAN_TU',
                'description' => 'Tata Usaha dipimpin oleh Kepala Bagian Tata Usaha',
            ],
        ];

        foreach ($units as $unit) {
            Unit::updateOrCreate(
                ['code' => $unit['code']],
                [
                    'name' => $unit['name'],
                    'description' => $unit['description'],
                    'is_active' => true,
                ]
            );
        }
    }
}
