<?php

namespace Bale\Frasasti\Livewire\Pages\Landlord\Notification\Section;

use Bale\Core\Traits\HasDeleteOption;
use Bale\Frasasti\Models\NotificationDestination;
use Livewire\Component;

class NotificationTable extends Component
{
    use HasDeleteOption;

    protected string $modelClass = NotificationDestination::class;

    public function render()
    {
        return view('frasasti::livewire.pages.landlord.notification.section.notification-table');
    }
}
