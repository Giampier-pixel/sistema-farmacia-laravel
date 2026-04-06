<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Rack;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $admin    = User::first();
        $supplier = Supplier::first();

        $catAnalgésicos      = Category::where('name', 'Analgésicos')->first();
        $catAntibióticos     = Category::where('name', 'Antibióticos')->first();
        $catAntiinflamatorio = Category::where('name', 'Antiinflamatorios')->first();
        $catVitaminas        = Category::where('name', 'Vitaminas y Suplementos')->first();
        $catGastro           = Category::where('name', 'Gastroenterología')->first();
        $catAntihipert       = Category::where('name', 'Antihipertensivos')->first();
        $catDerm             = Category::where('name', 'Dermatología')->first();

        $rackA = Rack::where('name', 'like', 'Estante A%')->first();
        $rackB = Rack::where('name', 'like', 'Estante B%')->first();
        $rackC = Rack::where('name', 'like', 'Estante C%')->first();
        $rackE = Rack::where('name', 'like', 'Estante E%')->first();
        $rackF = Rack::where('name', 'like', 'Estante F%')->first();

        $products = [
            // Analgésicos
            [
                'name'           => 'Acetaminofén 500mg x 10 tab',
                'batch_no'       => 'ACT-2025-001',
                'packet'         => 'Caja x 10 tabletas',
                'quantity_piece' => '10',
                'mrp'            => '8500',
                'price'          => '7000',
                'price_one_piece'=> '700',
                'onlyprice'      => '700',
                'discount'       => '5',
                'tax'            => '0',
                'qty'            => 120,
                'invoice_no'     => 'INV-001',
                'category_id'    => $catAnalgésicos?->id,
                'rack_id'        => $rackA?->id,
                'supplier_id'    => $supplier?->id,
                'user_id'        => $admin?->id,
            ],
            [
                'name'           => 'Ibuprofeno 400mg x 10 tab',
                'batch_no'       => 'IBU-2025-002',
                'packet'         => 'Caja x 10 tabletas',
                'quantity_piece' => '10',
                'mrp'            => '12000',
                'price'          => '10000',
                'price_one_piece'=> '1000',
                'onlyprice'      => '1000',
                'discount'       => '0',
                'tax'            => '0',
                'qty'            => 85,
                'invoice_no'     => 'INV-002',
                'category_id'    => $catAntiinflamatorio?->id,
                'rack_id'        => $rackA?->id,
                'supplier_id'    => $supplier?->id,
                'user_id'        => $admin?->id,
            ],
            [
                'name'           => 'Aspirina 100mg x 20 tab',
                'batch_no'       => 'ASP-2025-003',
                'packet'         => 'Caja x 20 tabletas',
                'quantity_piece' => '20',
                'mrp'            => '15000',
                'price'          => '13000',
                'price_one_piece'=> '650',
                'onlyprice'      => '650',
                'discount'       => '5',
                'tax'            => '0',
                'qty'            => 60,
                'invoice_no'     => 'INV-003',
                'category_id'    => $catAnalgésicos?->id,
                'rack_id'        => $rackA?->id,
                'supplier_id'    => $supplier?->id,
                'user_id'        => $admin?->id,
            ],
            // Antibióticos
            [
                'name'           => 'Amoxicilina 500mg x 21 cap',
                'batch_no'       => 'AMX-2025-010',
                'packet'         => 'Caja x 21 cápsulas',
                'quantity_piece' => '21',
                'mrp'            => '35000',
                'price'          => '30000',
                'price_one_piece'=> '1430',
                'onlyprice'      => '1430',
                'discount'       => '0',
                'tax'            => '5',
                'qty'            => 45,
                'invoice_no'     => 'INV-010',
                'category_id'    => $catAntibióticos?->id,
                'rack_id'        => $rackB?->id,
                'supplier_id'    => $supplier?->id,
                'user_id'        => $admin?->id,
            ],
            [
                'name'           => 'Azitromicina 500mg x 3 tab',
                'batch_no'       => 'AZI-2025-011',
                'packet'         => 'Caja x 3 tabletas',
                'quantity_piece' => '3',
                'mrp'            => '28000',
                'price'          => '24000',
                'price_one_piece'=> '8000',
                'onlyprice'      => '8000',
                'discount'       => '0',
                'tax'            => '5',
                'qty'            => 30,
                'invoice_no'     => 'INV-011',
                'category_id'    => $catAntibióticos?->id,
                'rack_id'        => $rackB?->id,
                'supplier_id'    => $supplier?->id,
                'user_id'        => $admin?->id,
            ],
            // Vitaminas
            [
                'name'           => 'Vitamina C 1000mg x 30 tab',
                'batch_no'       => 'VTC-2025-020',
                'packet'         => 'Frasco x 30 tabletas',
                'quantity_piece' => '30',
                'mrp'            => '45000',
                'price'          => '38000',
                'price_one_piece'=> '1267',
                'onlyprice'      => '1267',
                'discount'       => '10',
                'tax'            => '0',
                'qty'            => 70,
                'invoice_no'     => 'INV-020',
                'category_id'    => $catVitaminas?->id,
                'rack_id'        => $rackC?->id,
                'supplier_id'    => $supplier?->id,
                'user_id'        => $admin?->id,
            ],
            [
                'name'           => 'Complejo B x 60 tabletas',
                'batch_no'       => 'CPB-2025-021',
                'packet'         => 'Frasco x 60 tabletas',
                'quantity_piece' => '60',
                'mrp'            => '32000',
                'price'          => '27000',
                'price_one_piece'=> '450',
                'onlyprice'      => '450',
                'discount'       => '5',
                'tax'            => '0',
                'qty'            => 50,
                'invoice_no'     => 'INV-021',
                'category_id'    => $catVitaminas?->id,
                'rack_id'        => $rackC?->id,
                'supplier_id'    => $supplier?->id,
                'user_id'        => $admin?->id,
            ],
            [
                'name'           => 'Omega 3 1000mg x 60 cap',
                'batch_no'       => 'OMG-2025-022',
                'packet'         => 'Frasco x 60 cápsulas',
                'quantity_piece' => '60',
                'mrp'            => '55000',
                'price'          => '47000',
                'price_one_piece'=> '783',
                'onlyprice'      => '783',
                'discount'       => '5',
                'tax'            => '0',
                'qty'            => 40,
                'invoice_no'     => 'INV-022',
                'category_id'    => $catVitaminas?->id,
                'rack_id'        => $rackC?->id,
                'supplier_id'    => $supplier?->id,
                'user_id'        => $admin?->id,
            ],
            // Gastro
            [
                'name'           => 'Omeprazol 20mg x 14 cap',
                'batch_no'       => 'OMP-2025-030',
                'packet'         => 'Caja x 14 cápsulas',
                'quantity_piece' => '14',
                'mrp'            => '22000',
                'price'          => '18000',
                'price_one_piece'=> '1286',
                'onlyprice'      => '1286',
                'discount'       => '0',
                'tax'            => '0',
                'qty'            => 65,
                'invoice_no'     => 'INV-030',
                'category_id'    => $catGastro?->id,
                'rack_id'        => $rackF?->id,
                'supplier_id'    => $supplier?->id,
                'user_id'        => $admin?->id,
            ],
            [
                'name'           => 'Metoclopramida 10mg x 20 tab',
                'batch_no'       => 'MTC-2025-031',
                'packet'         => 'Caja x 20 tabletas',
                'quantity_piece' => '20',
                'mrp'            => '18000',
                'price'          => '15000',
                'price_one_piece'=> '750',
                'onlyprice'      => '750',
                'discount'       => '0',
                'tax'            => '0',
                'qty'            => 40,
                'invoice_no'     => 'INV-031',
                'category_id'    => $catGastro?->id,
                'rack_id'        => $rackF?->id,
                'supplier_id'    => $supplier?->id,
                'user_id'        => $admin?->id,
            ],
            // Antihipertensivos
            [
                'name'           => 'Losartán 50mg x 30 tab',
                'batch_no'       => 'LST-2025-040',
                'packet'         => 'Caja x 30 tabletas',
                'quantity_piece' => '30',
                'mrp'            => '28000',
                'price'          => '23000',
                'price_one_piece'=> '767',
                'onlyprice'      => '767',
                'discount'       => '0',
                'tax'            => '0',
                'qty'            => 55,
                'invoice_no'     => 'INV-040',
                'category_id'    => $catAntihipert?->id,
                'rack_id'        => $rackA?->id,
                'supplier_id'    => $supplier?->id,
                'user_id'        => $admin?->id,
            ],
            [
                'name'           => 'Enalapril 10mg x 30 tab',
                'batch_no'       => 'ENL-2025-041',
                'packet'         => 'Caja x 30 tabletas',
                'quantity_piece' => '30',
                'mrp'            => '25000',
                'price'          => '20000',
                'price_one_piece'=> '667',
                'onlyprice'      => '667',
                'discount'       => '0',
                'tax'            => '0',
                'qty'            => 48,
                'invoice_no'     => 'INV-041',
                'category_id'    => $catAntihipert?->id,
                'rack_id'        => $rackA?->id,
                'supplier_id'    => $supplier?->id,
                'user_id'        => $admin?->id,
            ],
            // Dermatología
            [
                'name'           => 'Crema Hidratante Eucerín 250ml',
                'batch_no'       => 'EUC-2025-050',
                'packet'         => 'Frasco 250ml',
                'quantity_piece' => '1',
                'mrp'            => '65000',
                'price'          => '58000',
                'price_one_piece'=> '58000',
                'onlyprice'      => '58000',
                'discount'       => '5',
                'tax'            => '0',
                'qty'            => 25,
                'invoice_no'     => 'INV-050',
                'category_id'    => $catDerm?->id,
                'rack_id'        => $rackE?->id,
                'supplier_id'    => $supplier?->id,
                'user_id'        => $admin?->id,
            ],
            [
                'name'           => 'Protector Solar SPF50 120ml',
                'batch_no'       => 'SPF-2025-051',
                'packet'         => 'Frasco 120ml',
                'quantity_piece' => '1',
                'mrp'            => '48000',
                'price'          => '42000',
                'price_one_piece'=> '42000',
                'onlyprice'      => '42000',
                'discount'       => '5',
                'tax'            => '0',
                'qty'            => 30,
                'invoice_no'     => 'INV-051',
                'category_id'    => $catDerm?->id,
                'rack_id'        => $rackE?->id,
                'supplier_id'    => $supplier?->id,
                'user_id'        => $admin?->id,
            ],
        ];

        foreach ($products as $data) {
            Product::firstOrCreate(['batch_no' => $data['batch_no']], $data);
        }
    }
}
