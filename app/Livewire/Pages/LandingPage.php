<?php

namespace App\Livewire\Pages;

use App\Models\Plan;
use App\Models\Tenant;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::guest')]
#[Title('Raya POS — Platform POS SaaS Multi-Cabang F&B')]
class LandingPage extends Component
{
    public function render()
    {
        $plans = Plan::query()
            ->with('features')
            ->where('is_active', true)
            ->orderBy('price')
            ->get();

        $tenants = Tenant::query()
            ->with(['branches' => fn ($q) => $q->with('domains')->where('is_active', true)->orderByDesc('is_default')->orderBy('name')])
            ->where('status', 'active')
            ->orderBy('id')
            ->limit(4)
            ->get();

        return view('livewire.pages.landing-page', [
            'plans' => $plans,
            'tenants' => $tenants,
        ]);
    }
}
