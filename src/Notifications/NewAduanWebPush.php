<?php

namespace Bale\Frasasti\Notifications;

use Bale\Frasasti\Models\Aduan;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

class NewAduanWebPush extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Aduan $aduan) {}

    public function via(object $notifiable): array
    {
        return [WebPushChannel::class];
    }

    public function toWebPush(object $notifiable, object $notification): WebPushMessage
    {
        $aduan = $this->aduan;

        return (new WebPushMessage)
            ->title(__('Aduan baru').' · '.($aduan->category?->name ?? __('Tanpa kategori')))
            ->body(Str::limit($aduan->nama_lengkap.': '.$aduan->deskripsi, 120))
            ->icon(asset('favicon.ico'))
            ->tag('aduan-'.$aduan->getKey())
            ->data([
                'url' => route('frasasti.aduan-masuk.edit', $aduan->getKey()),
            ]);
    }
}
