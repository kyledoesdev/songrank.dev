<?php

namespace App\Livewire\Navigation;

use App\Enums\UI\Appearance;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class AppearanceToggle extends Component
{
    public Appearance $appearance;

    public bool $withLabels = false;

    public function mount(): void
    {
        $this->appearance = Auth::user()->appearance();
    }

    public function updatedAppearance(Appearance $appearance): void
    {
        abort_unless(Auth::check(), 403);

        Auth::user()->preferences()->updateOrCreate([], ['appearance' => $appearance]);

        $this->dispatch('appearance-updated', appearance: $appearance->value);
    }

    /**
     * Keeps every toggle on the page in step, the nav's and the settings page's.
     */
    #[On('appearance-updated')]
    public function syncAppearance(string $appearance): void
    {
        $this->appearance = Appearance::from($appearance);
    }

    public function render()
    {
        return view('livewire.navigation.appearance-toggle');
    }
}
