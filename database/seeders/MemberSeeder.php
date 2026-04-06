<?php

namespace Database\Seeders;

use App\Models\Member;
use Illuminate\Database\Seeder;

class MemberSeeder extends Seeder
{
    public function run(): void
    {
        $members = [
            [
                'member_id' => 'MBR-001',
                'name'      => 'Juan Pérez García',
                'mobile'    => '3001234567',
                'email'     => 'juan.perez@email.com',
                'address'   => 'Calle 23 # 45-67, Bogotá',
                'status'    => 'Active',
                'reg_status'=> 'Live',
            ],
            [
                'member_id' => 'MBR-002',
                'name'      => 'Ana María Rodríguez',
                'mobile'    => '3109876543',
                'email'     => 'ana.rodriguez@email.com',
                'address'   => 'Carrera 15 # 80-20, Bogotá',
                'status'    => 'Active',
                'reg_status'=> 'Live',
            ],
            [
                'member_id' => 'MBR-003',
                'name'      => 'Luis Fernando Castro',
                'mobile'    => '3155556677',
                'email'     => 'luis.castro@email.com',
                'address'   => 'Av. 68 # 12-34, Bogotá',
                'status'    => 'Active',
                'reg_status'=> 'Live',
            ],
            [
                'member_id' => 'MBR-004',
                'name'      => 'Carmen Elena Vargas',
                'mobile'    => '3204445566',
                'email'     => 'carmen.vargas@email.com',
                'address'   => 'Calle 127 # 9-30, Bogotá',
                'status'    => 'Active',
                'reg_status'=> 'Live',
            ],
            [
                'member_id' => 'MBR-005',
                'name'      => 'Roberto Herrera Nieto',
                'mobile'    => '3112223344',
                'email'     => 'roberto.herrera@email.com',
                'address'   => 'Transversal 40 # 55-10, Bogotá',
                'status'    => 'Pending',
                'reg_status'=> 'Live',
            ],
        ];

        foreach ($members as $data) {
            Member::firstOrCreate(['member_id' => $data['member_id']], $data);
        }
    }
}
