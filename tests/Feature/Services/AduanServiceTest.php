<?php

use App\Models\User;
use Bale\Frasasti\Models\Aduan;
use Bale\Frasasti\Models\AduanCategory;
use Bale\Frasasti\Models\NotificationDestination;
use Bale\Frasasti\Notifications\NewAduanNotification;
use Bale\Frasasti\Notifications\NewAduanWebPush;
use Bale\Frasasti\Services\AduanService;
use Bale\Samvada\Models\Conversation;
use Bale\Wara\Models\WaraClient;
use Illuminate\Support\Facades\Notification;
use Spatie\Permission\Models\Permission;
use Tests\Concerns\RefreshTestDatabaseSafely;

uses(RefreshTestDatabaseSafely::class);

beforeEach(function () {
    config()->set('samvada.index_key', 'kunci-index-test-samvada');

    $this->service = app(AduanService::class);
    $this->category = AduanCategory::factory()->create();
});

it('sanitize menormalkan spasi berlebih pada nama lengkap', function () {
    $result = $this->service->sanitize(['nama_lengkap' => '  Budi   Santoso  ']);

    expect($result['nama_lengkap'])->toBe('Budi Santoso');
});

it('sanitize mempertahankan line break namun membuang baris kosong pada deskripsi', function () {
    $result = $this->service->sanitize(['deskripsi' => "Baris pertama\n\n  Baris kedua  "]);

    expect($result['deskripsi'])->toBe("Baris pertama\nBaris kedua");
});

it('sanitize mengembalikan NIP sebagai integer', function () {
    $result = $this->service->sanitize(['nip' => ' 12345678 123456 7 890 ']);

    expect($result['nip'])->toBe(123456781234567890);
});

it('normalizePhone mengubah awalan 0 menjadi 62', function () {
    $result = $this->service->sanitize(['wa_number' => '0812 3456 7890']);

    expect($result['wa_number'])->toBe('6281234567890');
});

it('normalizePhone mempertahankan nomor yang sudah berawalan 62', function () {
    $result = $this->service->sanitize(['wa_number' => '6281234567890']);

    expect($result['wa_number'])->toBe('6281234567890');
});

it('sanitize membuang karakter non-nomor dari nomor WhatsApp', function () {
    $result = $this->service->sanitize(['wa_number' => '0812-abc-3456']);

    expect($result['wa_number'])->toBe('628123456');
});

it('store membuat aduan berstatus pending dengan ref_code berformat UUID', function () {
    $aduan = $this->service->store([
        'nama_lengkap' => 'Budi Santoso',
        'nip' => '123456781234567890',
        'wa_number' => '081234567890',
        'aduan_category_id' => $this->category->id,
        'deskripsi' => 'Keluhan layanan TIK',
    ]);

    expect($aduan)->toBeInstanceOf(Aduan::class)
        ->and((string) $aduan->ref_code)->toMatch('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i')
        ->and($aduan->status)->toBe('pending')
        ->and($aduan->nama_lengkap)->toBe('Budi Santoso')
        ->and($aduan->wa_number)->toBe('6281234567890')
        ->and($aduan->aduan_category_id)->toBe($this->category->id)
        ->and($aduan->ip_address)->not->toBeNull();
});

it('store mengirim pesan inbox berisi nama dan deskripsi keluhan', function () {
    $aduan = $this->service->store([
        'nama_lengkap' => 'Budi Santoso',
        'nip' => '123456781234567890',
        'wa_number' => '081234567890',
        'aduan_category_id' => $this->category->id,
        'deskripsi' => 'Keluhan layanan TIK',
    ]);

    $conversation = Conversation::query()->sole();
    $message = $conversation->messages()->sole();

    expect($message->body)
        ->toContain('Aduan '.$aduan->ref_code.' diterima.')
        ->toContain('Nama: Budi Santoso')
        ->toContain('Deskripsi: Keluhan layanan TIK')
        ->and($conversation->unread_count)->toBe(1);
});

it('store menyimpan NIP dalam bentuk terenkripsi dan dapat dibaca kembali', function () {
    $aduan = $this->service->store([
        'nama_lengkap' => 'Budi Santoso',
        'nip' => '123456781234567890',
        'wa_number' => '081234567890',
        'aduan_category_id' => $this->category->id,
        'deskripsi' => 'Keluhan layanan TIK',
    ]);

    $raw = DB::table('frasasti_aduans')->where('id', $aduan->id)->first();

    expect((string) $aduan->nip)->toBe('123456781234567890')
        ->and($raw->nip)->not->toBe('123456781234567890')
        ->and($raw->nama_lengkap)->not->toContain('Budi Santoso');
});

it('store menghasilkan ref_code yang berbeda tiap baris', function () {
    $payload = [
        'nama_lengkap' => 'Budi Santoso',
        'nip' => '123456781234567890',
        'wa_number' => '081234567890',
        'aduan_category_id' => $this->category->id,
        'deskripsi' => 'Keluhan layanan TIK',
    ];

    $first = $this->service->store($payload);
    $second = $this->service->store($payload);

    expect((string) $first->ref_code)->not->toBe((string) $second->ref_code)
        ->and(Aduan::query()->count())->toBe(2);
});

it('buildWhatsAppLink membentuk pesan Aduan Bale lengkap ke nomor support', function () {
    $link = $this->service->buildWhatsAppLink([
        'ref_code' => 'abc-123',
        'nama_lengkap' => 'Budi Santoso',
        'nip' => '123456781234567890',
        'aduan_category' => 'SSO',
        'deskripsi' => 'Tidak bisa login',
    ]);

    $decoded = rawurldecode($link);

    expect($link)->toStartWith('https://wa.me/'.config('frasasti.whatsapp.support_number').'?text=')
        ->and($decoded)->toContain('*Aduan Bale*')
        ->and($decoded)->toContain('*Kode Ref*: abc-123')
        ->and($decoded)->toContain('*Nama Lengkap*: Budi Santoso')
        ->and($decoded)->toContain('*NIP*: `123456781234567890`')
        ->and($decoded)->toContain('*Jenis Aduan*: SSO')
        ->and($decoded)->toContain('*Deskripsi*:')
        ->and($decoded)->toContain('Tidak bisa login');
});

it('buildWhatsAppLink tidak membocorkan nomor WhatsApp pengirim', function () {
    $link = $this->service->buildWhatsAppLink([
        'ref_code' => 'abc-123',
        'nama_lengkap' => 'Budi Santoso',
        'nip' => '123456781234567890',
        'aduan_category' => 'SSO',
        'deskripsi' => 'Tidak bisa login',
        'wa_number' => '6281234567890',
    ]);

    expect(rawurldecode($link))
        ->not->toContain('6281234567890')
        ->not->toContain('*No. WhatsApp*');
});

it('buildWhatsAppLink memakai label kategori default bila kategori kosong', function () {
    $link = $this->service->buildWhatsAppLink([
        'ref_code' => 'abc-123',
        'nama_lengkap' => 'Budi Santoso',
        'nip' => '123456781234567890',
        'deskripsi' => 'Tidak bisa login',
    ]);

    expect(rawurldecode($link))->toContain('*Jenis Aduan*: -');
});

it('buildWhatsAppLink dapat diarahkan ke nomor tujuan tertentu', function () {
    $link = $this->service->buildWhatsAppLink([
        'ref_code' => 'abc-123',
        'nama_lengkap' => 'Budi Santoso',
        'nip' => '123456781234567890',
        'aduan_category' => 'SSO',
        'deskripsi' => 'Tidak bisa login',
    ], '6281999887777');

    expect($link)->toStartWith('https://wa.me/6281999887777?text=');
});

it('buildWhatsAppLink membuang karakter non-nomor pada nomor tujuan', function () {
    $link = $this->service->buildWhatsAppLink([
        'ref_code' => 'abc-123',
        'nama_lengkap' => 'Budi Santoso',
        'nip' => '123456781234567890',
        'aduan_category' => 'SSO',
        'deskripsi' => 'Tidak bisa login',
    ], '+62 819-9988-777');

    expect($link)->toStartWith('https://wa.me/628199988777?text=');
});

it('buildWhatsAppLink menormalisasi awalan 0 pada nomor tujuan override', function () {
    $link = $this->service->buildWhatsAppLink([
        'ref_code' => 'abc-123',
        'nama_lengkap' => 'Budi Santoso',
        'nip' => '123456781234567890',
        'aduan_category' => 'SSO',
        'deskripsi' => 'Tidak bisa login',
    ], '081999888777');

    expect($link)->toStartWith('https://wa.me/6281999888777?text=');
});

it('buildWhatsAppLink menormalisasi nomor default config bila berawalan 0', function () {
    config()->set('frasasti.whatsapp.support_number', '085126061182');

    $link = $this->service->buildWhatsAppLink([
        'ref_code' => 'abc-123',
        'nama_lengkap' => 'Budi Santoso',
        'nip' => '123456781234567890',
        'aduan_category' => 'SSO',
        'deskripsi' => 'Tidak bisa login',
    ]);

    expect($link)->toStartWith('https://wa.me/6285126061182?text=');
});

it('buildWhatsAppLink memakai nomor default config saat target kosong', function () {
    $link = $this->service->buildWhatsAppLink([
        'ref_code' => 'abc-123',
        'nama_lengkap' => 'Budi Santoso',
        'nip' => '123456781234567890',
        'aduan_category' => 'SSO',
        'deskripsi' => 'Tidak bisa login',
    ], '');

    expect($link)->toStartWith('https://wa.me/'.config('frasasti.whatsapp.support_number').'?text=');
});

it('mengirim notifikasi aduan baru ke tujuan aktif saat diaktifkan', function () {
    Notification::fake();
    config()->set('frasasti.notify.enabled', true);

    WaraClient::query()->create([
        'type' => WaraClient::TYPE_SERVICE,
        'name' => (string) config('frasasti.notify.client_name'),
        'is_active' => true,
    ]);

    NotificationDestination::query()->create([
        'type' => NotificationDestination::TYPE_PHONE,
        'value' => '081234567890',
        'is_active' => true,
    ]);

    $aduan = $this->service->store([
        'nama_lengkap' => 'Budi Santoso',
        'nip' => '123456781234567890',
        'wa_number' => '081234567890',
        'aduan_category_id' => $this->category->id,
        'deskripsi' => 'Keluhan layanan TIK',
    ]);

    Notification::assertSentOnDemand(
        NewAduanNotification::class,
        function (NewAduanNotification $notification, array $channels, $notifiable) use ($aduan) {
            $message = $notification->toWara($notifiable);

            return $notifiable->routes['wara'] === '6281234567890'
                && $notification->aduan->is($aduan)
                && str_contains($message, (string) $aduan->ref_code)
                && str_contains($message, 'Budi Santoso')
                && str_contains($message, '123456781234567890')
                && str_contains($message, $this->category->name)
                && str_contains($message, 'Keluhan layanan TIK');
        },
    );
});

it('tidak mengirim notifikasi saat dinonaktifkan atau tidak ada tujuan aktif', function () {
    Notification::fake();

    WaraClient::query()->create([
        'type' => WaraClient::TYPE_SERVICE,
        'name' => (string) config('frasasti.notify.client_name'),
        'is_active' => true,
    ]);

    NotificationDestination::query()->create([
        'type' => NotificationDestination::TYPE_PHONE,
        'value' => '081234567890',
        'is_active' => false,
    ]);

    $this->service->store([
        'nama_lengkap' => 'Budi Santoso',
        'nip' => '123456781234567890',
        'wa_number' => '081234567890',
        'aduan_category_id' => $this->category->id,
        'deskripsi' => 'Keluhan layanan TIK',
    ]);

    config()->set('frasasti.notify.enabled', true);

    $this->service->store([
        'nama_lengkap' => 'Budi Santoso',
        'nip' => '123456781234567890',
        'wa_number' => '081234567890',
        'aduan_category_id' => $this->category->id,
        'deskripsi' => 'Keluhan layanan TIK',
    ]);

    Notification::assertNothingSent();
});

it('mengirim web push aduan baru ke pemegang permission aduan.read', function () {
    Notification::fake();

    $user = User::factory()->create();
    Permission::findOrCreate('aduan.read');
    $user->givePermissionTo('aduan.read');

    $aduan = $this->service->store([
        'nama_lengkap' => 'Budi Santoso',
        'nip' => '123456781234567890',
        'wa_number' => '081234567890',
        'aduan_category_id' => $this->category->id,
        'deskripsi' => 'Keluhan layanan TIK',
    ]);

    Notification::assertSentTo($user, NewAduanWebPush::class, function (NewAduanWebPush $notification) use ($aduan) {
        return $notification->aduan->is($aduan);
    });
});
