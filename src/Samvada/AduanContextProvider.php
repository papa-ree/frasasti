<?php

namespace Bale\Frasasti\Samvada;

use Bale\Frasasti\Models\Aduan;
use Bale\Samvada\Contracts\ContextActions;
use Bale\Samvada\Contracts\ContextBadges;
use Bale\Samvada\Contracts\ContextProvider;
use Bale\Samvada\Support\ContactContext;
use Bale\Samvada\Support\Waktu;
use Illuminate\Support\Facades\Route;

final class AduanContextProvider implements ContextActions, ContextBadges, ContextProvider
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

    /** @return array<string, list<array{class: string, label: string}>> */
    public function badges(array $ids): array
    {
        return Aduan::query()
            ->whereIn('id', $ids)
            ->where('status', '!=', 'done')
            ->get(['id', 'status'])
            ->mapWithKeys(fn (Aduan $aduan): array => [
                (string) $aduan->getKey() => [[
                    'class' => 'bg-slate-400 border border-teal-500 dark:bg-slate-500 dark:border-teal-400',
                    'label' => __('Aduan').' — '.$aduan->status_label,
                ]],
            ])
            ->all();
    }

    /** @return array<int, array{label: string, url?: string, action?: string}> */
    private function actions(Aduan $aduan): array
    {
        if (! auth()->user()?->can('aduan.update')) {
            return [];
        }

        $actions = [];

        if (Route::has('frasasti.aduan-masuk.edit')) {
            $actions[] = [
                'label' => __('Buka aduan'),
                'url' => route('frasasti.aduan-masuk.edit', $aduan),
            ];
        }

        // Hanya maju: pending boleh langsung selesai, processed tinggal selesai.
        if ($aduan->status === 'pending') {
            $actions[] = ['label' => __('Proses'), 'action' => 'process'];
            $actions[] = ['label' => __('Selesai'), 'action' => 'done'];
        } elseif ($aduan->status === 'processed') {
            $actions[] = ['label' => __('Selesai'), 'action' => 'done'];
        }

        return $actions;
    }

    public function perform(string $id, string $action): ?ContactContext
    {
        if (! auth()->user()?->can('aduan.update')) {
            abort(403);
        }

        $aduan = Aduan::query()->find($id);

        if ($aduan === null) {
            return null;
        }

        $status = match (true) {
            $aduan->status === 'pending' && $action === 'process' => 'processed',
            $aduan->status === 'pending' && $action === 'done' => 'done',
            $aduan->status === 'processed' && $action === 'done' => 'done',
            default => null,
        };

        if ($status === null) {
            abort(403, __('Transisi status tidak diizinkan.'));
        }

        $aduan->transitionTo($status, actor: auth()->user());

        return $this->resolve($id);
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
