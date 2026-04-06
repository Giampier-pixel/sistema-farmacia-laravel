<?php

namespace App\Console\Commands;

use App\Models\Configuration;
use App\Models\Medicine;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class MigrateOldData extends Command
{
    protected $signature   = 'migrate:old-data
                                {--fresh : Truncate target tables before migrating}
                                {--only= : Only run a specific step (medicines|users|config)}';

    protected $description = 'Migrate data from legacy CakePHP MySQL database to the new Laravel PostgreSQL database';

    private const CHUNK_SIZE = 500;

    public function handle(): int
    {
        $only = $this->option('only');

        if ($this->option('fresh')) {
            if (!$this->confirm('--fresh will truncate medicines, users (except id=1), and configurations. Continue?')) {
                return self::FAILURE;
            }
            $this->truncateTables();
        }

        // Verify legacy connection
        try {
            DB::connection('mysql_legacy')->getPdo();
            $this->info('Connected to legacy MySQL database.');
        } catch (\Exception $e) {
            $this->error('Cannot connect to legacy database: ' . $e->getMessage());
            return self::FAILURE;
        }

        if (!$only || $only === 'medicines') {
            $this->migrateMedicines();
        }

        if (!$only || $only === 'users') {
            $this->migrateUsers();
        }

        if (!$only || $only === 'config') {
            $this->migrateConfiguration();
        }

        $this->info('Migration complete.');
        return self::SUCCESS;
    }

    // ── Truncate ──────────────────────────────────────────────────────────────

    private function truncateTables(): void
    {
        $this->warn('Truncating target tables...');
        DB::statement('TRUNCATE TABLE medicines RESTART IDENTITY CASCADE');
        DB::table('users')->where('id', '>', 1)->delete();
        DB::table('configurations')->where('id', '>', 1)->delete();
        $this->info('Tables truncated.');
    }

    // ── Medicines ─────────────────────────────────────────────────────────────

    private function migrateMedicines(): void
    {
        $this->info('Migrating medicines...');

        $total     = DB::connection('mysql_legacy')->table('medicines')->count();
        $migrated  = 0;
        $skipped   = 0;

        $bar = $this->output->createProgressBar($total);
        $bar->start();

        DB::connection('mysql_legacy')
            ->table('medicines')
            ->orderBy('id')
            ->chunk(self::CHUNK_SIZE, function ($rows) use (&$migrated, &$skipped, $bar) {
                $inserts = [];

                foreach ($rows as $row) {
                    $name = trim($row->name ?? '');
                    if ($name === '') {
                        $skipped++;
                        $bar->advance();
                        continue;
                    }

                    $inserts[] = [
                        'id'         => $row->id,
                        'name'       => $name,
                        'created_at' => $row->created ?? now(),
                        'updated_at' => $row->modified ?? now(),
                    ];

                    $bar->advance();
                }

                if (!empty($inserts)) {
                    // upsert to handle re-runs gracefully
                    DB::table('medicines')->upsert(
                        $inserts,
                        ['id'],
                        ['name', 'updated_at']
                    );
                    $migrated += count($inserts);
                }
            });

        $bar->finish();
        $this->newLine();
        $this->info("Medicines: {$migrated} migrated, {$skipped} skipped (empty name).");

        // Reset PostgreSQL sequence to avoid PK collisions on future inserts
        $maxId = DB::table('medicines')->max('id') ?? 0;
        DB::statement("SELECT setval('medicines_id_seq', {$maxId}, true)");
        $this->info("Sequence medicines_id_seq reset to {$maxId}.");
    }

    // ── Users ─────────────────────────────────────────────────────────────────

    private function migrateUsers(): void
    {
        $this->info('Migrating users...');

        $legacyUsers = DB::connection('mysql_legacy')->table('users')->get();

        if ($legacyUsers->isEmpty()) {
            $this->warn('No users found in legacy database.');
            return;
        }

        // Ensure Spatie roles exist
        $adminRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $staffRole = \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'staff',       'guard_name' => 'web']);

        $migrated = 0;
        $skipped  = 0;

        foreach ($legacyUsers as $old) {
            $email    = trim($old->email ?? '');
            $name     = trim($old->name ?? $old->username ?? 'Sin nombre');
            $username = trim($old->username ?? 'user');

            if ($email === '') {
                // Assign placeholder email so unique constraint doesn't fail
                $email = strtolower($username) . '@farmacia.local';
            }

            $existing = User::where('email', $email)->orWhere('username', $username)->first();

            if ($existing) {
                $this->line("  Skipping existing user: {$email}");
                $skipped++;
                continue;
            }

            // Map CakePHP ugroup_id → Spatie role
            // ugroup_id = 1 → super_admin, otherwise → staff
            $spatieRole = ($old->ugroup_id ?? 2) == 1 ? $adminRole : $staffRole;

            $user = User::create([
                'name'            => $name,
                'username'        => $username,
                'email'           => $email,
                'mobile'          => $old->mobile ?? null,
                'password'        => Hash::make('farmacia2024'),
                'legacy_password' => $old->password,
                'status'          => ($old->status ?? 'Active') === 'Active' ? 'Active' : 'Suspend',
                'created_at'      => $old->created ?? now(),
                'updated_at'      => $old->modified ?? now(),
            ]);

            $user->assignRole($spatieRole);

            $migrated++;
            $this->line("  Migrated: {$email} (role: {$spatieRole->name}) — temp password: farmacia2024");
        }

        $this->info("Users: {$migrated} created, {$skipped} skipped.");
        $this->warn('IMPORTANT: All migrated users have a temporary password "farmacia2024". They must change it on first login.');
    }

    // ── Configuration ─────────────────────────────────────────────────────────

    private function migrateConfiguration(): void
    {
        $this->info('Migrating configuration...');

        $old = DB::connection('mysql_legacy')->table('configurations')->first();

        if (!$old) {
            $this->warn('No configuration found in legacy database.');
            return;
        }

        $config = Configuration::current();

        $config->update([
            'name'                 => $old->name ?? $config->name,
            'organization_name'    => $old->organization_name ?? $old->name ?? $config->organization_name,
            'email'                => $old->email ?? $config->email,
            'contact'              => $old->contact ?? $config->contact,
            'email_contact'        => $old->email_contact ?? $old->email ?? $config->email_contact,
            'percentage'           => $old->percentage ?? $config->percentage,
            'timezone'             => $old->timezone ?? 'America/Lima',
            'email_notification'   => (bool) ($old->email_notification ?? false),
            'sms_notification'     => (bool) ($old->sms_notification ?? false),
            'updated_at'           => now(),
        ]);

        $this->info('Configuration migrated.');
    }
}
