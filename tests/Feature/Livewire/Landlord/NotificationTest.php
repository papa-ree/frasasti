<?php

use App\Models\User;
use Bale\Frasasti\FrasastiServiceProvider;
use Bale\Frasasti\Livewire\Pages\Landlord\Notification\Index as NotificationIndex;
use Bale\Frasasti\Models\Aduan;
use Bale\Frasasti\Models\NotificationDestination;
use Bale\Frasasti\Notifications\NewAduanNotification;
use Bale\Wara\Models\WaraClient;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\Concerns\RefreshTestDatabaseSafely;

uses(RefreshTestDatabaseSafely::class);

beforeEach(function () {
    $this->app->register(FrasastiServiceProvider::class);

    $this->user = User::factory()->create();
    $role = Role::create(['name' => 'admin']);
    $this->user->assignRole($role);
    $this->actingAs($this->user);
});

function grantNotificationPermissions(User $user): void
{
    Permission::create(['name' => 'frasasti.notification.read']);
    Permission::create(['name' => 'frasasti.notification.update']);
    $user->givePermissionTo(['frasasti.notification.read', 'frasasti.notification.update']);
}

it('menolak akses tanpa permission baca', function () {
    Livewire::test(NotificationIndex::class)->assertStatus(403);
});

it('menampilkan halaman dengan permission baca', function () {
    Permission::create(['name' => 'frasasti.notification.read']);
    $this->user->givePermissionTo('frasasti.notification.read');

    Livewire::test(NotificationIndex::class)->assertStatus(200);
});

it('menambah nomor telepon yang dinormalisasi', function () {
    grantNotificationPermissions($this->user);

    Livewire::test(NotificationIndex::class)
        ->set('type', NotificationDestination::TYPE_PHONE)
        ->set('value', '0812 3456 7890')
        ->call('add')
        ->assertHasNoErrors();

    expect(NotificationDestination::query()->sole()->value)->toBe('6281234567890');
});

it('menolak JID grup yang tidak berakhiran @g.us', function () {
    grantNotificationPermissions($this->user);

    Livewire::test(NotificationIndex::class)
        ->set('type', NotificationDestination::TYPE_GROUP)
        ->set('value', '1203630')
        ->call('add')
        ->assertHasErrors(['value']);

    expect(NotificationDestination::query()->count())->toBe(0);
});

it('menghapus tujuan lewat event', function () {
    grantNotificationPermissions($this->user);

    $destination = NotificationDestination::query()->create([
        'type' => NotificationDestination::TYPE_PHONE,
        'value' => '6281234567890',
        'is_active' => true,
    ]);

    Livewire::test(NotificationIndex::class)
        ->call('deleteNotificationDestination', $destination->id);

    expect(NotificationDestination::query()->count())->toBe(0);
});

it('mengirim pesan uji ke tujuan', function () {
    Notification::fake();
    grantNotificationPermissions($this->user);

    WaraClient::query()->create([
        'type' => WaraClient::TYPE_SERVICE,
        'name' => (string) config('frasasti.notify.client_name'),
        'is_active' => true,
    ]);

    Aduan::factory()->create();

    $destination = NotificationDestination::query()->create([
        'type' => NotificationDestination::TYPE_PHONE,
        'value' => '081234567890',
        'is_active' => true,
    ]);

    Livewire::test(NotificationIndex::class)
        ->call('testMessage', $destination->id);

    Notification::assertSentOnDemand(
        NewAduanNotification::class,
        fn (NewAduanNotification $notification, array $channels, $notifiable) => $notifiable->routes['wara'] === '6281234567890',
    );
});
