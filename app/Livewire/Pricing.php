<?php

namespace App\Livewire;

use App\Models\LandingPageContent;
use App\Models\PlanFeature;
use App\Seo\PricingPage;
use Illuminate\View\View;
use Livewire\Component;

class Pricing extends Component
{
    public function mount(): void
    {
        (new PricingPage)->handle();
    }

    public function render(): View
    {
        return view('livewire.pricing', [
            'content' => LandingPageContent::cached(),
            'planFeatures' => PlanFeature::cached(),
        ]);
    }
}
