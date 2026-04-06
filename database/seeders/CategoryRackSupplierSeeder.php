<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Rack;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class CategoryRackSupplierSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Analgésicos',
            'Antibióticos',
            'Antiinflamatorios',
            'Antihistamínicos',
            'Vitaminas y Suplementos',
            'Antidiabéticos',
            'Antihipertensivos',
            'Gastroenterología',
            'Dermatología',
            'Cuidado Personal',
        ];

        foreach ($categories as $name) {
            Category::firstOrCreate(['name' => $name]);
        }

        $racks = [
            'Estante A - Medicamentos Generales',
            'Estante B - Antibióticos',
            'Estante C - Vitaminas',
            'Estante D - Refrigerados',
            'Estante E - Cuidado Personal',
            'Estante F - Productos OTC',
        ];

        foreach ($racks as $name) {
            Rack::firstOrCreate(['name' => $name]);
        }

        $suppliers = [
            [
                'name'       => 'Carlos Mendoza',
                'mobile'     => '+57 300 111 2233',
                'address'    => 'Calle 45 # 12-34, Bogotá',
                'store_name' => 'Distribuidora Farma Colombia',
            ],
            [
                'name'       => 'María López',
                'mobile'     => '+57 310 444 5566',
                'address'    => 'Av. El Dorado # 68-40, Bogotá',
                'store_name' => 'MedSupply Ltda.',
            ],
            [
                'name'       => 'Andrés Torres',
                'mobile'     => '+57 315 777 8899',
                'address'    => 'Carrera 7 # 32-10, Medellín',
                'store_name' => 'Laboratorios Biofarma',
            ],
            [
                'name'       => 'Patricia Silva',
                'mobile'     => '+57 320 222 3344',
                'address'    => 'Calle 80 # 25-15, Cali',
                'store_name' => 'ProSalud Distribuciones',
            ],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::firstOrCreate(['store_name' => $supplier['store_name']], $supplier);
        }
    }
}
