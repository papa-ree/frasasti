<?php

namespace Bale\Frasasti\Livewire\Pages\Landlord\Notification;

use Bale\Core\Models\UserProfile;
use Bale\Frasasti\FrasastiPermissions;
use Bale\Frasasti\Models\Aduan;
use Bale\Frasasti\Models\NotificationDestination;
use Bale\Frasasti\Notifications\NewAduanNotification;
use Bale\Wara\Models\WaraClient;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Layout('rakaca::layouts.app')]
#[Title('Bale | Notifikasi WhatsApp')]
class Index extends Component
{
    use AuthorizesRequests;

    public string $type = NotificationDestination::TYPE_PHONE;

    public string $value = '';

    public function mount(): void
    {
        $this->authorize(FrasastiPermissions::READ_NOTIFICATION);
    }

    #[Computed]
    public function destinations()
    {
        return NotificationDestination::query()
            ->orderBy('type')
            ->orderBy('value')
            ->get();
    }

    #[Computed]
    public function typeOptions(): array
    {
        return [
            ['itemSlug' => NotificationDestination::TYPE_PHONE, 'itemTitle' => 'Nomor telepon'],
            ['itemSlug' => NotificationDestination::TYPE_GROUP, 'itemTitle' => 'Grup WhatsApp'],
        ];
    }

    public function add(): void
    {
        $this->authorizeUpdate();

        $this->validate([
            'type' => ['required', Rule::in(NotificationDestination::TYPES)],
            'value' => ['required', 'string', 'max:255'],
        ]);

        $value = $this->type === NotificationDestination::TYPE_GROUP
            ? trim($this->value)
            : UserProfile::normalize($this->value);

        if ($this->type === NotificationDestination::TYPE_GROUP && ! str_ends_with((string) $value, '@g.us')) {
            $this->addError('value', 'JID grup harus berakhir dengan @g.us.');

            return;
        }

        if ($value === null || $value === '') {
            $this->addError('value', 'Nomor telepon tidak valid.');

            return;
        }

        NotificationDestination::firstOrCreate(
            ['type' => $this->type, 'value' => $value],
            ['is_active' => true],
        );

        $this->reset('value');
    }

    public function remove(string $id): void
    {
        $this->authorizeUpdate();

        NotificationDestination::query()->whereKey($id)->delete();
    }

    #[On('deleteNotificationDestination')]
    public function deleteNotificationDestination(string $id): void
    {
        $this->remove($id);
    }

    #[On('testNotificationDestination')]
    public function testNotificationDestination(string $id): void
    {
        $this->testMessage($id);
    }

    public function testMessage(string $id): void
    {
        $this->authorizeUpdate();

        $destination = NotificationDestination::query()->find($id);

        if (! $destination) {
            session()->flash('error', __('Tujuan tidak ditemukan.'));

            return;
        }

        $client = WaraClient::query()
            ->where('name', (string) config('frasasti.notify.client_name'))
            ->where('is_active', true)
            ->first();

        if (! $client) {
            session()->flash('error', __('Klien Wara tidak aktif atau tidak ditemukan.'));

            return;
        }

        $recipient = $destination->type === NotificationDestination::TYPE_GROUP
            ? trim($destination->value)
            : UserProfile::normalize($destination->value);

        if (! $recipient) {
            session()->flash('error', __('Format nomor tujuan tidak valid.'));

            return;
        }

        $aduan = Aduan::query()->latest()->first();

        if (! $aduan) {
            session()->flash('error', __('Belum ada aduan untuk uji coba pesan.'));

            return;
        }

        try {
            Notification::route('wara', $recipient)->notify(new NewAduanNotification($aduan));

            session()->flash('success', __('Pesan uji coba berhasil dikirim ke :value', ['value' => $recipient]));
        } catch (Throwable $e) {
            session()->flash('error', __('Gagal mengirim pesan: :message', ['message' => $e->getMessage()]));
        }
    }

    public function render()
    {
        return view('frasasti::livewire.pages.landlord.notification.index');
    }

    private function authorizeUpdate(): void
    {
        abort_unless(auth()->user()?->can(FrasastiPermissions::UPDATE_NOTIFICATION), 403);
    }
}
