<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Idempotent: safe to run repeatedly. Only creates roles, permissions,
     * the superadmin account, destination categories, site info, legal
     * content, and default settings. No demo data.
     */
    public function run(): void
    {
        // 1. Roles & Permissions
        $this->call(RolePermissionSeeder::class);

        // 2. Superadmin (idempotent) — admin panel authenticates against the
        //    admins table, so the superadmin must be an Admin record.
        //    Credential diambil dari env (SUPERADMIN_EMAIL / SUPERADMIN_PASSWORD).
        Admin::firstOrCreate(
            ['email' => env('SUPERADMIN_EMAIL', 'superadmin@gmail.com')],
            [
                'name' => 'Superadmin',
                'username' => 'superadmin',
                'password' => Hash::make(env('SUPERADMIN_PASSWORD', 'Password123')),
                'role' => 'super_admin',
                'is_active' => true,
            ]
        );

        // 3. Destination categories
        $this->call(DestinationCategorySeeder::class);

        // 4. Site info & legal content
        $this->call(SiteInfoSeeder::class);
        $this->call(LegalContentSeeder::class);

        // 5. Default settings
        $defaults = [
            'site_name' => 'TNLL',
            'site_description' => 'TNLL - Explore Nature',
            'site_email' => 'info@tnll.com',
            'site_phone' => '+62 812 3456 7890',
            'service_fee' => 2500,
            'service_fee_type' => 'fixed',
        ];

        foreach ($defaults as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                [
                    'value' => $value,
                    'type' => is_numeric($value) ? 'number' : 'text',
                    'is_public' => true,
                ]
            );
        }
    }
}
