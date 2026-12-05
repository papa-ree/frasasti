<?php

namespace Bale\Frasasti\Commands;

use Bale\Frasasti\Database\Seeders\AduanCategorySeeder;
use Bale\Frasasti\FrasastiPermissions;
use Bale\Wara\Models\WaraClient;
use Bale\Wara\Models\WaraRoute;
use Bale\Wara\Models\WaraSession;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class InstallFrasastiCommand extends Command
{
    private const WARA_CLIENT_NAME = 'Frasasti (Package)';

    protected $signature = 'frasasti:install';

    protected $description = 'Install Frasasti: Seed aduan categories and permissions';

    public function handle(): int
    {
        $this->info('Starting Frasasti installation...');

        $this->call(AduanCategorySeeder::class);
        $this->info('Aduan categories seeded.');

        $this->seedPermissions();
        $this->ensureSamvadaClient();

        $this->info('Frasasti installation completed successfully!');

        return self::SUCCESS;
    }

    /**
     * Daftarkan client inbound Samvada. Route hanya dibuat bila device sudah
     * terhubung: menebak device membuat pesan masuk tersimpan di inbox yang
     * salah, lebih buruk daripada belum menerima pesan sama sekali.
     */
    protected function ensureSamvadaClient(): void
    {
        if (! Schema::hasTable('wara_clients') || ! Schema::hasTable('wara_routes')) {
            $this->warn('Tabel wara belum ada — jalankan php artisan wara:install.');

            return;
        }

        $client = WaraClient::query()->firstOrCreate(
            ['name' => self::WARA_CLIENT_NAME],
            [
                'type' => WaraClient::TYPE_SERVICE,
                'is_active' => true,
            ],
        );

        if (! Schema::hasTable('wara_sessions')) {
            return;
        }

        $device = WaraSession::query()
            ->where('is_logged_in', true)
            ->orderByDesc('last_seen_at')
            ->first();

        if ($device === null) {
            $this->warn('Device WhatsApp belum terhubung — mapping Samvada menunggu.');

            return;
        }

        $route = WaraRoute::query()
            ->where('client_id', $client->getKey())
            ->where('purpose', 'samvada')
            ->where('device_id', $device->device_id)
            ->first();

        if ($route === null) {
            $route = new WaraRoute;
            $route->forceFill([
                'client_id' => $client->getKey(),
                'purpose' => 'samvada',
                'device_id' => $device->device_id,
            ]);
        }

        $route->forceFill([
            'outbound_enabled' => true,
            'inbound_webhook_enabled' => true,
        ])->save();

        // Notifikasi outbound butuh route purpose sendiri; route Samvada tidak
        // boleh dipakai karena resolve device mencari pasangan client+purpose.
        $notificationRoute = WaraRoute::query()
            ->where('client_id', $client->getKey())
            ->where('purpose', (string) config('frasasti.notify.purpose', 'frasasti'))
            ->first() ?? new WaraRoute;

        $notificationRoute->forceFill([
            'client_id' => $client->getKey(),
            'purpose' => (string) config('frasasti.notify.purpose', 'frasasti'),
            'device_id' => $device->device_id,
            'outbound_enabled' => true,
            'inbound_webhook_enabled' => false,
        ])->save();
    }

    protected function seedPermissions(): void
    {
        $this->info('Seeding Frasasti permissions...');

        $permissions = FrasastiPermissions::ALL;

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(['name' => $permission], ['guard_name' => 'web']);
        }

        $this->info('Permissions seeded and updated.');

        $rootRole = Role::where('name', 'root')->first();
        if ($rootRole) {
            $this->info('Syncing Frasasti permissions to root role...');
            $rootRole->givePermissionTo($permissions);

            app(PermissionRegistrar::class)->forgetCachedPermissions();
            $this->info('Permissions synced and cache cleared for root role.');
        }
    }
}
