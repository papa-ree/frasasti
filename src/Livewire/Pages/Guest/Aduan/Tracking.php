<?php

namespace Bale\Frasasti\Livewire\Pages\Guest\Aduan;

use Bale\Frasasti\Models\Aduan;
use Bale\Samvada\Enums\MessageDirection;
use Bale\Samvada\Enums\MessageVisibility;
use Bale\Samvada\Models\Conversation;
use Bale\Samvada\Models\Message;
use Bale\Samvada\Services\ConversationService;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('frasasti::layouts.guest')]
#[Title('Bale | Lacak Aduan')]
class Tracking extends Component
{
    private const SESSION_KEY = 'frasasti.tracking_ref_code';

    public string $ref_code = '';

    public string $whatsapp = '';

    public function mount(string $ref_code): void
    {
        $this->ref_code = $ref_code;
    }

    public function verify(): void
    {
        $key = 'frasasti-tracking:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, (int) config('frasasti.aduan.max_attempts', 5))) {
            $this->resetErrorBag();
            $this->addError('whatsapp', __('Terlalu banyak percobaan, silakan coba lagi dalam :seconds detik.', [
                'seconds' => RateLimiter::availableIn($key),
            ]));

            return;
        }

        RateLimiter::hit($key, (int) config('frasasti.aduan.decay_seconds', 60));

        $this->validate([
            'whatsapp' => ['required', 'string', 'max:30'],
        ], [
            'whatsapp.required' => 'Nomor WhatsApp wajib diisi.',
        ]);

        $aduan = Aduan::query()->where('ref_code', $this->ref_code)->first();

        if ($aduan === null) {
            $this->addError('ref_code', 'Kode referensi tidak ditemukan.');

            return;
        }

        $conversations = app(ConversationService::class);
        $input = $conversations->normalize($this->whatsapp);
        $stored = $conversations->normalize($aduan->wa_number);

        if ($input === null || $stored === null || ! hash_equals($stored, $input)) {
            $this->addError('whatsapp', 'Nomor WhatsApp tidak cocok dengan aduan ini.');

            return;
        }

        session()->put(self::SESSION_KEY, $this->ref_code);
        $this->resetErrorBag();
    }

    #[Computed]
    public function verified(): bool
    {
        return hash_equals((string) session(self::SESSION_KEY, ''), $this->ref_code);
    }

    #[Computed]
    public function messages()
    {
        if (! $this->verified) {
            return collect();
        }

        $aduan = Aduan::query()->where('ref_code', $this->ref_code)->first();

        if ($aduan === null) {
            return collect();
        }

        $conversation = Conversation::query()
            ->where('phone_hash', app(ConversationService::class)->index($aduan->wa_number))
            ->first();

        $messages = $conversation?->messages()
            ->where('visibility', MessageVisibility::Reply)
            ->where('created_at', '>=', $aduan->created_at)
            ->orderBy('created_at')
            ->get() ?? collect();

        // Nomor di form aduan bisa diisi siapa saja; hanya pemiliknya yang bisa mengirim kode ini dari nomor itu.
        $confirmed = $messages->contains(fn (Message $message) => $message->direction === MessageDirection::In
            && str_contains((string) $message->body, $aduan->ref_code));

        return $confirmed ? $messages : collect();
    }

    #[Computed]
    public function confirmationLink(): string
    {
        $number = app(ConversationService::class)->normalize((string) config('frasasti.whatsapp.support_number'));

        return 'https://wa.me/'.$number.'?text='.rawurlencode('Kode Ref: '.$this->ref_code);
    }

    public function render()
    {
        return view('frasasti::livewire.pages.guest.aduan.tracking');
    }
}
