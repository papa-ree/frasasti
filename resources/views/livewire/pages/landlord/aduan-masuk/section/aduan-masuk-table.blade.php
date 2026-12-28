<div>
    <livewire:core-shared-components::data-table
        model="Bale\Frasasti\Models\Aduan"
        rowView="frasasti::livewire.pages.landlord.aduan-masuk.section.aduan-masuk-row"
        deletePermission="aduan.update"
        :with="['category']"
        :columns="[
            [
                'key' => 'ref_code',
                'label' => __('Kode Ref'),
                'sortable' => true,
            ],
            [
                'key' => 'category',
                'label' => __('Kategori'),
                'hidden' => 'lg',
            ],
            [
                'key' => 'created_at',
                'label' => __('Tanggal'),
                'hidden' => 'md',
                'sortable' => true,
            ],
            [
                'key' => 'status',
                'label' => __('Status'),
                'hidden' => 'sm',
            ],
            [
                'key' => 'actions',
                'label' => '',
                'sortable' => false,
            ],
        ]"
        :searchable="['ref_code']"
        :filterOptions="[
            ['key' => 'aduan_category_id', 'label' => __('Kategori'), 'options' => $categoryOptions],
            ['key' => 'status', 'label' => __('Status'), 'options' => $statusOptions],
        ]"
        searchPlaceholder="{{ __('Cari kode referensi...') }}"
        sortField="created_at"
        sortDirection="desc"
        :perPage="20" />
</div>
