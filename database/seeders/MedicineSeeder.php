<?php

namespace Database\Seeders;

use App\Models\Medicine;
use Illuminate\Database\Seeder;

class MedicineSeeder extends Seeder
{
    public function run(): void
    {
        $medicines = [
            'Acetaminofén',
            'Ibuprofeno',
            'Amoxicilina',
            'Azitromicina',
            'Ciprofloxacino',
            'Metronidazol',
            'Omeprazol',
            'Losartán',
            'Enalapril',
            'Metformina',
            'Glibenclamida',
            'Atorvastatina',
            'Diclofenaco',
            'Tramadol',
            'Loratadina',
            'Cetirizina',
            'Salbutamol',
            'Budesonida',
            'Hidrocortisona crema',
            'Clotrimazol crema',
        ];

        foreach ($medicines as $name) {
            Medicine::firstOrCreate(['name' => $name]);
        }
    }
}
