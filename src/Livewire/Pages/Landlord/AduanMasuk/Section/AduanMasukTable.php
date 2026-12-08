<?php

namespace Bale\Frasasti\Livewire\Pages\Landlord\AduanMasuk\Section;

use Bale\Frasasti\Models\AduanCategory;
use Livewire\Attributes\On;
use Livewire\Component;

class AduanMasukTable extends Component
{
    #[On('refresh-aduan-table')]
    public function render()
    {
        return view('frasasti::livewire.pages.landlord.aduan-masuk.section.aduan-masuk-table', [
            'categoryOptions' => AduanCategory::query()->orderBy('name')->pluck('name', 'id')->all(),
            'statusOptions' => [
                'pending' => __('Menunggu'),
                'processed' => __('Diproses'),
                'done' => __('Selesai'),
            ],
        ]);
    }
}
