<?php

namespace Bale\Frasasti\Notifications;

use Bale\Frasasti\Models\Aduan;
use Bale\Wara\Models\WaraClient;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\SerializesModels;

class NewAduanNotification extends Notification implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Aduan $aduan) {}

    public function via(object $notifiable): array
    {
        return ['wara'];
    }

    public function toWara(object $notifiable): string
    {
        $aduan = $this->aduan;

        return implode("\n", [
            '*Aduan Baru Masuk*',
            'Kode Ref: '.$aduan->ref_code,
            'Nama: '.$aduan->nama_lengkap,
            'NIP: '.$aduan->nip,
            'Jenis Aduan: '.($aduan->category?->name ?? '-'),
            'Deskripsi:',
            $aduan->deskripsi,
        ]);
    }

    public function waraClient(): ?WaraClient
    {
        return WaraClient::query()
            ->where('name', (string) config('frasasti.notify.client_name'))
            ->where('is_active', true)
            ->first();
    }

    public function waraPurpose(): ?string
    {
        return (string) config('frasasti.notify.purpose', 'frasasti');
    }
}
