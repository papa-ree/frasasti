<?php

namespace Bale\Frasasti\Livewire\Pages\Landlord\AduanMasuk;

use Bale\Frasasti\Models\Aduan;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use LogicException;

#[Layout('rakaca::layouts.app')]
#[Title('Edit Aduan')]
class Form extends Component
{
    use AuthorizesRequests;

    public Aduan $aduan;

    public string $status = '';

    public string $note = '';

    public function mount(Aduan $aduan): void
    {
        $this->authorize('aduan.update');

        $this->aduan = $aduan->loadMissing('category');
        $this->status = $aduan->status;
    }

    public function updateStatus(): void
    {
        $this->validate([
            'status' => ['required', Rule::in($this->aduan->allowedTransitions())],
            'note' => [$this->aduan->requiresNote($this->status) ? 'required' : 'nullable', 'string', 'max:1000'],
        ], messages: [
            'status.in' => __('Status tujuan tidak tersedia dari status saat ini.'),
            'note.required' => __('Alasan wajib diisi saat membuka kembali aduan.'),
        ], attributes: [
            'note' => __('alasan'),
        ]);

        try {
            // Alasan hanya berlaku saat membuka kembali; jangan bawa catatan
            // lama ketika pengguna mengganti tujuan ke transisi maju.
            $note = $this->aduan->requiresNote($this->status) ? ($this->note ?: null) : null;
            $this->aduan->transitionTo($this->status, $note);
        } catch (LogicException $e) {
            $this->addError('status', $e->getMessage());

            return;
        }

        $this->aduan->refresh();
        $this->status = $this->aduan->status;
        $this->note = '';

        $this->dispatch('toast', message: __('Status berhasil diperbarui.'), type: 'success');
    }

    public function render()
    {
        return view('frasasti::livewire.pages.landlord.aduan-masuk.form', [
            'transitions' => $this->aduan->allowedTransitions(),
            'histories' => $this->aduan->statusHistories()->get(),
        ]);
    }
}
