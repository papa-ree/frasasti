<?php

namespace Bale\Frasasti\Services;

use Bale\Core\Models\UserProfile;
use Bale\Frasasti\Models\Aduan;
use Bale\Frasasti\Models\NotificationDestination;
use Bale\Frasasti\Notifications\NewAduanNotification;
use Bale\Wara\Models\WaraClient;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class AduanNotifier
{
    /**
     * Kirim kabar aduan baru ke tujuan aktif. Kegagalan WA tidak boleh
     * membatalkan penyimpanan aduan, jadi semua error ditelan di sini.
     */
    public function notify(Aduan $aduan): void
    {
        if (! config('frasasti.notify.enabled')) {
            return;
        }

        try {
            $client = WaraClient::query()
                ->where('name', (string) config('frasasti.notify.client_name'))
                ->where('is_active', true)
                ->first();

            if ($client === null) {
                Log::warning('Frasasti: client Wara notifikasi tidak ditemukan atau nonaktif.', [
                    'client_name' => config('frasasti.notify.client_name'),
                    'aduan' => $aduan->ref_code,
                ]);

                return;
            }

            $recipients = NotificationDestination::query()
                ->active()
                ->get()
                ->map(fn (NotificationDestination $destination) => $destination->type === NotificationDestination::TYPE_GROUP
                    ? trim($destination->value)
                    : UserProfile::normalize($destination->value))
                ->filter()
                ->unique()
                ->values();

            if ($recipients->isEmpty()) {
                return;
            }

            $notification = new NewAduanNotification($aduan);

            foreach ($recipients as $recipient) {
                Notification::route('wara', $recipient)->notify($notification);
            }
        } catch (Throwable $e) {
            Log::warning('Frasasti: gagal mengirim notifikasi WhatsApp aduan baru.', [
                'aduan' => $aduan->ref_code,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
