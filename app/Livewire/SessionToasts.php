<?php

namespace App\Livewire;

use Flux\Flux;
use Livewire\Component;

/**
 * Turns whatever the last request flashed to the session into a Flux toast,
 * or a confetti pop when a ranking, tier list or review was just finished.
 *
 * Mounted once in the layout. Flux::toast() needs a live Livewire component to
 * dispatch from, which a full page load otherwise has nowhere to find.
 */
class SessionToasts extends Component
{
    public function mount(): void
    {
        if (session()->has('success')) {
            Flux::toast(text: session('success'), variant: 'success');
        }

        if (session()->has('confetti')) {
            $this->js('window.confetti()');
        }

        $errors = session('errors')?->getBag('default');

        if ($errors?->any()) {
            Flux::toast(
                text: implode("\n", $errors->all()),
                heading: 'There were errors with your request',
                variant: 'danger',
            );
        }
    }

    public function render()
    {
        return view('livewire.session-toasts');
    }
}
