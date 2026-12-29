<x-slot name="aside">
    <div class="lg:max-w-sm">
        <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-3xl">
            Lacak Aduan
        </h1>
        <p class="mt-2 text-sm leading-relaxed text-gray-500 dark:text-gray-400">
            Masukkan kode referensi dan nomor WhatsApp yang dipakai saat mengirim aduan untuk melihat balasan petugas.
        </p>

        <div class="mt-6 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-800 dark:bg-gray-900/60">
            <p class="text-sm font-semibold text-gray-900 dark:text-white">Kode referensi</p>
            <p class="mt-1 break-all font-mono text-xs text-gray-600 dark:text-gray-300">{{ $ref_code }}</p>
        </div>

        <div class="mt-6 hidden justify-center lg:flex">
            <x-core::dark-mode-toggle />
        </div>
    </div>
</x-slot>

<div class="w-full overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-xl shadow-gray-900/5 dark:border-gray-800 dark:bg-gray-900">
    <div class="border-b border-gray-100 px-5 py-4 dark:border-gray-800 sm:px-6">
        <h2 class="text-base font-bold text-gray-900 dark:text-white">Balasan Aduan</h2>
        <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">Hanya balasan publik yang ditampilkan.</p>
    </div>

    @if ($this->verified)
        <div class="space-y-4 p-5 sm:p-6">
            <p class="text-xs text-gray-500 dark:text-gray-400">Halaman ini hanya untuk melihat balasan. Balas langsung lewat WhatsApp bila diperlukan.</p>

            @forelse ($this->messages as $message)
                <div wire:key="tracking-message-{{ $message->getKey() }}" class="rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800/60">
                    @if ($message->body)
                        <p class="whitespace-pre-wrap break-words text-sm leading-relaxed text-gray-800 dark:text-gray-100">{{ $message->body }}</p>
                    @elseif ($message->media)
                        <p class="text-sm text-gray-700 dark:text-gray-300">{{ $message->media['caption'] ?? 'Media' }}</p>
                    @endif
                    <p class="mt-2 text-right text-[11px] text-gray-400 dark:text-gray-500">{{ $message->created_at }}</p>
                </div>
            @empty
                <div class="flex flex-col items-center justify-center py-8 text-center">
                    <span class="flex size-12 items-center justify-center rounded-full bg-gray-100 text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                        <x-lucide-message-circle class="size-6" />
                    </span>
                    <p class="mt-3 text-sm font-medium text-gray-700 dark:text-gray-300">Kirim kode referensi dulu</p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Untuk memastikan nomor ini milik Anda, kirim kode referensi dari nomor tersebut. Setelah terkirim, muat ulang halaman ini.</p>
                    <x-core::button link-reload :href="$this->confirmationLink" target="_blank" label="{{ __('Kirim lewat WhatsApp') }}" class="mt-4" />
                </div>
            @endforelse
        </div>
    @else
        <form wire:submit="verify" class="space-y-4 p-5 sm:p-6">
            <div>
                <x-core::input
                    wire:model="whatsapp"
                    type="tel"
                    label="{{ __('Nomor WhatsApp') }}"
                    placeholder="08xxxxxxxxxx"
                    autocomplete="tel" />

                @error('whatsapp')
                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            @error('ref_code')
                <p class="text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
            @enderror

            <x-core::button type="submit" label="{{ __('Lihat balasan') }}" />
        </form>
    @endif
</div>
