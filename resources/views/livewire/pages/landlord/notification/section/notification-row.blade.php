@php
    $isGroup = $record->type === \Bale\Frasasti\Models\NotificationDestination::TYPE_GROUP;
@endphp
<tr wire:key="notification-row-{{ $record->getKey() }}"
    class="hover:bg-gray-50/80 dark:hover:bg-gray-800/50 transition-colors duration-150">

    <td class="px-4 py-3.5 w-full max-w-0 sm:max-w-none sm:w-auto">
        <div class="font-mono text-sm text-gray-900 dark:text-gray-100">
            {{ $record->value }}
        </div>
    </td>

    <td class="px-4 py-3.5 hidden sm:table-cell">
        @if($isGroup)
            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-indigo-50 text-indigo-700 dark:bg-indigo-900/20 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-800/40">
                {{ __('Grup') }}
            </span>
        @else
            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-xs font-medium bg-sky-50 text-sky-700 dark:bg-sky-900/20 dark:text-sky-400 border border-sky-100 dark:border-sky-800/40">
                {{ __('Telepon') }}
            </span>
        @endif
    </td>

    <td class="px-4 py-3.5 hidden md:table-cell">
        <div class="text-sm text-gray-700 dark:text-gray-300">
            {{ $record->created_at?->format('d M Y H:i') ?? '—' }}
        </div>
    </td>

    <td class="px-4 py-3.5 whitespace-nowrap w-px">
        <div class="flex items-center gap-2">
            <x-core::button
                wire:click="$dispatch('testNotificationDestination', { id: '{{ $record->id }}' })"
                variant="secondary"
                size="sm"
                label="{{ __('Uji') }}">
                <x-slot name="icon"><x-lucide-send class="size-3.5" /></x-slot>
            </x-core::button>

            <livewire:core.shared-components.item-actions
                :deleteId="$record->id"
                deleteEvent="deleteNotificationDestination"
                confirmMessage="{{ __('Yakin ingin menghapus tujuan ini?') }}"
                wire:key="item-actions-{{ $record->id }}" />
        </div>
    </td>
</tr>
