<div class="space-y-4">
    <x-core::page-header
        :title="__('Notifikasi WhatsApp')"
        :subtitle="__('Kelola tujuan notifikasi aduan baru.')" />

    <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                    <x-lucide-message-square class="size-4" />
                </div>
                <div class="min-w-0">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Tambah tujuan') }}</h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        {{ __('Nomor telepon dinormalisasi otomatis. Grup harus memakai JID @g.us.') }}
                    </p>
                </div>
            </div>
        </div>

        <form wire:submit="add" class="grid gap-4 p-4 sm:p-5 md:grid-cols-[minmax(0,14rem)_minmax(0,1fr)_auto] md:items-end">
            <div>
                <x-core::select-dropdown
                    :label="__('Jenis tujuan')"
                    :items="$this->typeOptions"
                    model="type" />

                @error('type')
                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <x-core::input
                    wire:model="value"
                    type="text"
                    label="{{ __('Nilai tujuan') }}"
                    placeholder="08xxxxxxxxxx atau 120363...@g.us"
                    autocomplete="off" />

                @error('value')
                    <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p>
                @enderror
            </div>

            <x-core::button type="submit" label="{{ __('Tambah') }}">
                <x-slot name="icon"><x-lucide-plus class="size-4" /></x-slot>
            </x-core::button>
        </form>
    </div>

    <div class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="flex flex-col gap-3 border-b border-gray-200 px-5 py-4 dark:border-gray-700 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300">
                    <x-lucide-list class="size-4" />
                </div>
                <div class="min-w-0">
                    <h2 class="text-sm font-semibold text-gray-900 dark:text-white">{{ __('Daftar tujuan') }}</h2>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        {{ __('Hanya tujuan aktif yang menerima notifikasi.') }}
                    </p>
                </div>
            </div>

            <span class="inline-flex shrink-0 items-center self-start rounded-full bg-gray-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-gray-600 dark:bg-gray-700 dark:text-gray-300 sm:self-auto">
                {{ $this->destinations->count() }} {{ __('tujuan') }}
            </span>
        </div>

        <div class="p-4 sm:p-5">
            <livewire:frasasti.pages.landlord.notification.section.notification-table />
        </div>
    </div>
</div>
