<?php

namespace Bale\Frasasti\Samvada;

use Bale\Frasasti\Models\Aduan;
use Bale\Samvada\Contracts\ContextProvider;
use Bale\Samvada\Support\ContactContext;
use Bale\Samvada\Support\Waktu;
use Illuminate\Support\Facades\Route;

final class AduanContextProvider implements ContextProvider
{
    public function type(): string
    {
        return 'frasasti_aduan';
    }

    public function source(): string
    {
        return __('Aduan Frasasti');
    }

    public function resolve(string $id): ?ContactContext
    {
        $aduan = Aduan::query()->find($id);

        if ($aduan === null) {
            return null;
        }

        return new ContactContext(
            source: $this->source(),
            name: (string) $aduan->ref_code,
            caption: $aduan->status_label,
            captionTone: match ($aduan->status_color) {
                'green' => 'teal',
                'amber', 'blue' => 'amber',
                default => 'gray',
            },
            fields: [
                __('Kategori') => $aduan->category?->name ?: '—',
                __('Diterima') => Waktu::stamp($aduan->created_at),
            ],
            actions: $this->actions($aduan),
        );
    }

    /** @return array<int, array{label: string, url: string}> */
    private function actions(Aduan $aduan): array
    {
        if (! Route::has('frasasti.aduan-masuk.edit') || ! auth()->user()?->can('aduan.update')) {
            return [];
        }

        return [[
            'label' => __('Buka aduan'),
            'url' => route('frasasti.aduan-masuk.edit', $aduan),
        ]];
    }

    /** @return iterable<string, string> */
    public function phoneLinks(): iterable
    {
        foreach (Aduan::query()->lazy(200) as $aduan) {
            if (filled($aduan->wa_number)) {
                yield (string) $aduan->getKey() => (string) $aduan->wa_number;
            }
        }
    }
}
