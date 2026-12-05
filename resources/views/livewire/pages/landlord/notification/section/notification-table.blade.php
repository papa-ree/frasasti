<div>
    <livewire:core-shared-components::data-table
        model="Bale\Frasasti\Models\NotificationDestination"
        rowView="frasasti::livewire.pages.landlord.notification.section.notification-row"
        :columns="[
            [
                'key' => 'type',
                'label' => __('Jenis'),
                'sortable' => true,
            ],
            [
                'key' => 'value',
                'label' => __('Nilai'),
                'sortable' => true,
            ],
            [
                'key' => 'is_active',
                'label' => __('Status'),
                'hidden' => 'sm',
            ],
        ]"
        :searchable="['value']"
        sortField="type"
        sortDirection="asc"
        :perPage="25" />
</div>
