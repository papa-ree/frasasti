<?php

use Bale\Frasasti\Livewire\Pages\Guest\Aduan\Tracking;
use Bale\Frasasti\Models\Aduan;
use Bale\Frasasti\Models\AduanCategory;
use Bale\Frasasti\Services\AduanService;
use Bale\Samvada\Enums\MessageDirection;
use Bale\Samvada\Enums\MessageVisibility;
use Bale\Samvada\Models\Conversation;
use Bale\Samvada\Models\Message;
use Bale\Samvada\Services\ConversationService;
use Livewire\Livewire;
use Tests\Concerns\RefreshTestDatabaseSafely;

uses(RefreshTestDatabaseSafely::class);

beforeEach(function () {
    config()->set('samvada.index_key', 'kunci-index-test-samvada');
});

function trackingAduan(string $refCode = 'ref-123', string $phone = '081234567890'): Aduan
{
    return Aduan::query()->create([
        'ref_code' => $refCode,
        'nama_lengkap' => 'Budi Santoso',
        'nip' => '123456781234567890',
        'wa_number' => $phone,
        'aduan_category_id' => AduanCategory::factory()->create()->id,
        'deskripsi' => 'Keluhan layanan TIK',
        'status' => 'pending',
        'ip_address' => '127.0.0.1',
    ]);
}

function trackingConversation(Aduan $aduan): Conversation
{
    return app(ConversationService::class)->seed(
        'frasasti_aduan',
        $aduan->getKey(),
        $aduan->wa_number,
        'Aduan '.$aduan->ref_code.' diterima.',
    );
}

function trackingMessage(Conversation $conversation, string $body, MessageDirection $direction = MessageDirection::In): Message
{
    return $conversation->messages()->create([
        'direction' => $direction,
        'visibility' => MessageVisibility::Reply,
        'body' => $body,
    ]);
}

it('halaman pelacakan bisa dibuka tanpa login', function () {
    $aduan = trackingAduan();

    $this->withoutVite()
        ->get(route('frasasti.aduan.tracking', $aduan->ref_code))
        ->assertOk()
        ->assertSee('Lacak Aduan');
});

it('menolak kode referensi yang tidak cocok', function () {
    trackingAduan('ref-benar');

    Livewire::test(Tracking::class, ['ref_code' => 'ref-salah'])
        ->set('whatsapp', '081234567890')
        ->call('verify')
        ->assertHasErrors('ref_code');

    expect(session('frasasti.tracking_ref_code'))->toBeNull();
});

it('menolak nomor WhatsApp yang tidak cocok', function () {
    $aduan = trackingAduan();
    trackingConversation($aduan);

    Livewire::test(Tracking::class, ['ref_code' => $aduan->ref_code])
        ->set('whatsapp', '081299999999')
        ->call('verify')
        ->assertHasErrors('whatsapp');

    expect(session('frasasti.tracking_ref_code'))->toBeNull();
});

it('menampilkan pesan pembatasan, bukan pesan percobaan sebelumnya', function () {
    $aduan = trackingAduan();
    config()->set('frasasti.aduan.max_attempts', 2);

    $component = Livewire::test(Tracking::class, ['ref_code' => $aduan->ref_code])->set('whatsapp', '081299999999');
    $component->call('verify')->call('verify')->assertSee('tidak cocok');

    $component->set('whatsapp', $aduan->wa_number)->call('verify')
        ->assertSee('Terlalu banyak percobaan')
        ->assertDontSee('tidak cocok');

    expect(session('frasasti.tracking_ref_code'))->toBeNull();
});

it('session yang terverifikasi menampilkan balasan publik saja', function () {
    $aduan = trackingAduan();
    $conversation = trackingConversation($aduan);
    trackingMessage($conversation, '*Kode Ref*: '.$aduan->ref_code);

    $conversation->messages()->create([
        'direction' => MessageDirection::Out,
        'visibility' => MessageVisibility::Reply,
        'body' => 'Balasan untuk warga',
    ]);
    $conversation->messages()->create([
        'direction' => MessageDirection::Out,
        'visibility' => MessageVisibility::Internal,
        'body' => 'Catatan petugas',
    ]);

    Livewire::test(Tracking::class, ['ref_code' => $aduan->ref_code])
        ->set('whatsapp', '081234567890')
        ->call('verify')
        ->assertSee('Balasan untuk warga')
        ->assertDontSee('Catatan petugas');

    expect(session('frasasti.tracking_ref_code'))->toBe($aduan->ref_code);
});

it('tidak membuka percakapan sebelum pemilik nomor mengirim kode referensi', function () {
    $aduan = trackingAduan();
    $conversation = trackingConversation($aduan);
    trackingMessage($conversation, 'Pesan pribadi pemilik nomor');
    trackingMessage($conversation, 'Balasan petugas '.$aduan->ref_code, MessageDirection::Out);

    Livewire::test(Tracking::class, ['ref_code' => $aduan->ref_code])
        ->set('whatsapp', '081234567890')
        ->call('verify')
        ->assertHasNoErrors()
        ->assertDontSee('Pesan pribadi pemilik nomor')
        ->assertDontSee('Balasan petugas')
        ->assertSee('Kirim kode referensi');
});

it('tidak menampilkan pesan dari sebelum aduan dibuat', function () {
    $conversation = app(ConversationService::class)->forPhone('081234567890');
    trackingMessage($conversation, 'Percakapan lama');

    $this->travel(1)->hours();
    $aduan = trackingAduan();
    trackingConversation($aduan);
    trackingMessage($conversation, 'Kode '.$aduan->ref_code);

    Livewire::test(Tracking::class, ['ref_code' => $aduan->ref_code])
        ->set('whatsapp', '081234567890')
        ->call('verify')
        ->assertSee('Kode '.$aduan->ref_code)
        ->assertDontSee('Percakapan lama');
});

it('halaman pelacakan bersifat read-only', function () {
    $aduan = trackingAduan();
    trackingConversation($aduan);

    Livewire::test(Tracking::class, ['ref_code' => $aduan->ref_code])
        ->set('whatsapp', '081234567890')
        ->call('verify')
        ->assertSee('Halaman ini hanya untuk melihat balasan')
        ->assertDontSee('Kirim balasan');
});

it('membuat conversation Samvada saat aduan dibuat', function () {
    $aduan = app(AduanService::class)->store([
        'nama_lengkap' => 'Budi Santoso',
        'nip' => '123456781234567890',
        'wa_number' => '081234567890',
        'aduan_category_id' => AduanCategory::factory()->create()->id,
        'deskripsi' => 'Keluhan layanan TIK',
    ]);

    $conversation = Conversation::query()->sole();

    expect($conversation->phone)->toBe('6281234567890')
        ->and($conversation->contexts()->first()->context_type)->toBe('frasasti_aduan')
        ->and($conversation->contexts()->first()->context_id)->toBe($aduan->getKey())
        ->and($conversation->messages()->first()->body)->toContain((string) $aduan->ref_code);
});

it('tidak menggandakan seed conversation untuk aduan yang sama', function () {
    $aduan = trackingAduan();
    $service = app(ConversationService::class);

    $service->seed('frasasti_aduan', $aduan->getKey(), $aduan->wa_number, 'Pertama.');
    $service->seed('frasasti_aduan', $aduan->getKey(), $aduan->wa_number, 'Kedua.');

    $bodies = Message::query()->get()->map(fn (Message $message) => $message->body);

    expect(Conversation::query()->count())->toBe(1)
        ->and($bodies->filter(fn ($body) => $body === 'Pertama.')->count())->toBe(1)
        ->and($bodies->filter(fn ($body) => $body === 'Kedua.')->count())->toBe(0);
});

it('membatasi percobaan verifikasi nomor', function () {
    $aduan = trackingAduan();
    $page = Livewire::test(Tracking::class, ['ref_code' => $aduan->ref_code]);

    foreach (range(1, 5) as $i) {
        $page->set('whatsapp', '08129999999'.$i)->call('verify');
    }

    $page->set('whatsapp', '081234567890')->call('verify')->assertHasErrors('whatsapp');
    expect(session('frasasti.tracking_ref_code'))->toBeNull();

    $this->travel(61)->seconds();
    $page->call('verify')->assertHasNoErrors();
});
