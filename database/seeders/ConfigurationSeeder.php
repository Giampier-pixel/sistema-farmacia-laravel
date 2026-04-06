<?php

namespace Database\Seeders;

use App\Models\Configuration;
use Illuminate\Database\Seeder;

class ConfigurationSeeder extends Seeder
{
    public function run(): void
    {
        Configuration::firstOrCreate(['id' => 1], [
            'name'               => 'Farmacia San Rafael',
            'organization_name'  => 'Farmacia San Rafael S.A.',
            'email'              => 'contacto@farmaciasanrafael.com',
            'contact'            => '+1 (555) 123-4567',
            'email_contact'      => 'soporte@farmaciasanrafael.com',
            'timezone'           => 'America/Bogota',
            'percentage'         => 10,
            'sms_notification'   => false,
            'email_notification' => false,
        ]);
    }
}
