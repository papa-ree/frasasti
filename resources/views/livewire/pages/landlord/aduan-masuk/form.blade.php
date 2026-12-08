@php
    $labels = [
        'pending' => __('Menunggu'),
        'processed' => __('Diproses'),
        'done' => __('Selesai'),
    ];

    $tones = [
        'pending' => 'amber',
        'processed' => 'sky',
        'done' => 'emerald',
    ];

    $descriptions = [
        'pending' => __('Belum ditangani petugas.'),
        'processed' => __('Sedang ditangani petugas.'),
        'done' => __('Sudah selesai ditangani.'),
    ];

    $options = collect($transitions)->map(fn (string $status): array => [
        'itemTitle' => $labels[$status] ?? $status,
        'itemSlug' => $status,
    ])->all();

    $reopening = $aduan->requiresNote($status);
@endphp

<div>
    <x-core::breadcrumb
        :items="[['label' => __('Aduan Masuk'), 'route' => 'frasasti.aduan-masuk.index']]"
        :active="__('Detail Aduan')" />

    <x-core::page-header
        :title="__('Detail Aduan')"
        :subtitle="(string) $aduan->ref_code">
        <x-slot name="action">
            <x-core::secondary-button link href="{{ route('frasasti.aduan-masuk.index') }}" label="{{ __('Kembali') }}" />
        </x-slot>
    </x-core::page-header>

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">

        {{-- Kolom kiri: data aduan dan riwayat --}}
        <div class="space-y-4 lg:col-span-2">

            {{-- Informasi pengirim dan aduan --}}
            <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="flex items-center gap-3 border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                        <x-lucide-user class="size-4" />
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Informasi Aduan') }}</h2>
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ __('Data pengirim dan isi aduan.') }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-2">
                    <div>
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('Nama Lengkap') }}</p>
                        <p class="mt-1 text-sm font-medium text-gray-900 dark:text-white">{{ $aduan->nama_lengkap }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('NIP') }}</p>
                        <p class="mt-1 font-mono text-sm text-gray-900 dark:text-white">{{ $aduan->nip ?: '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('Kategori') }}</p>
                        <p class="mt-1 text-sm text-gray-900 dark:text-white">{{ $aduan->category?->name ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('Waktu Masuk') }}</p>
                        <p class="mt-1 text-sm text-gray-900 dark:text-white">{{ $aduan->created_at }}</p>
                    </div>
                </div>

                <div class="border-t border-gray-200 px-5 py-4 dark:border-gray-700">
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('Deskripsi Keluhan') }}</p>
                    <p class="mt-2 whitespace-pre-line text-sm leading-relaxed text-gray-700 dark:text-gray-300">{{ $aduan->deskripsi }}</p>
                </div>
            </div>

            {{-- Riwayat status --}}
            <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="flex items-center gap-3 border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                        <x-lucide-history class="size-4" />
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Riwayat Status') }}</h2>
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ __('Siapa mengubah status dan kapan.') }}</p>
                    </div>
                </div>

                <ol class="space-y-5 p-5">
                    {{-- Aduan diterima: dari created_at, bukan baris tabel --}}
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-amber-50 text-amber-600 dark:bg-amber-900/20 dark:text-amber-400">
                            <x-lucide-inbox class="size-4" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-baseline gap-x-2">
                                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Aduan diterima') }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $aduan->created_at }}</p>
                            </div>
                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ __('Dikirim melalui formulir publik.') }}</p>
                        </div>
                    </li>

                    @foreach ($histories as $history)
                        <li wire:key="aduan-history-{{ $history->id }}" class="flex items-start gap-3">
                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-teal-50 text-teal-600 dark:bg-teal-900/20 dark:text-teal-400">
                                <x-lucide-check class="size-4" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-baseline gap-x-2">
                                    <p class="text-sm font-semibold text-gray-900 dark:text-white">
                                        {{ $labels[$history->to_status] ?? $history->to_status }}
                                    </p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $history->created_at }}</p>
                                </div>
                                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                    @if ($history->from_status && $history->from_status !== $history->to_status)
                                        {{ __('Dari') }} {{ $labels[$history->from_status] ?? $history->from_status }} ·
                                    @endif
                                    {{ __('oleh') }}
                                    <span class="font-medium text-gray-700 dark:text-gray-300">{{ $history->actor_name ?? __('Sistem') }}</span>
                                </p>
                                @if (filled($history->note))
                                    <p class="mt-2 rounded-lg bg-gray-50 px-3 py-2 text-xs leading-relaxed text-gray-700 dark:bg-gray-900/50 dark:text-gray-300">
                                        {{ $history->note }}
                                    </p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>

        {{-- Kolom kanan: status dan aksi --}}
        <div class="space-y-4">
            <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800 lg:sticky lg:top-6">
                <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                    <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('Status Aduan') }}</p>
                    <div class="mt-2 flex items-center gap-2">
                        <x-core::badge :color="$tones[$aduan->status] ?? 'gray'" :label="$labels[$aduan->status] ?? $aduan->status" />
                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $descriptions[$aduan->status] ?? '' }}</span>
                    </div>
                </div>

                @if ($aduan->handled_at)
                    <div class="border-b border-gray-200 px-5 py-4 dark:border-gray-700">
                        <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ __('Petugas terakhir') }}</p>
                        <p class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">{{ $aduan->handledBy?->name ?? '—' }}</p>
                        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ $aduan->handled_at }}</p>
                    </div>
                @endif

                <form wire:submit="updateStatus" class="space-y-4 p-5">
                    <x-core::select-dropdown
                        :label="__('Ubah status ke')"
                        :items="$options"
                        model="status"
                        labelField="itemTitle"
                        valueField="itemSlug"
                        :placeholder="__('Pilih status baru')" />

                    @error('status')
                        <p class="-mt-2 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror

                    @if ($reopening)
                        <div>
                            <x-core::textarea
                                :label="__('Alasan membuka kembali')"
                                wire:model="note"
                                rows="3"
                                :placeholder="__('Tulis alasan mengapa aduan perlu dibuka kembali.')" />
                            @error('note')
                                <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror
                        </div>
                    @endif

                    <x-core::button
                        type="submit"
                        variant="{{ $status === 'done' ? 'success' : 'primary' }}"
                        label="{{ $reopening ? __('Buka Kembali') : __('Simpan Status') }}"
                        wire:loading.attr="disabled"
                        class="w-full">
                        <x-slot name="icon"><x-lucide-check class="w-4 h-4" /></x-slot>
                    </x-core::button>

                    <p class="text-center text-xs text-gray-500 dark:text-gray-400">
                        {{ __('Perubahan status tercatat di riwayat.') }}
                    </p>
                </form>
            </div>
        </div>
    </div>
</div>
