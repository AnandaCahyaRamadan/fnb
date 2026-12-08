<?php

namespace App\Livewire\Pages;

use App\Services\DomainContextService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts::guest')]
class HomeEntry extends Component
{
    public function render(DomainContextService $domainContext)
    {
        $domain = $domainContext->domain();
        $tenant = $domainContext->tenant();
        $branch = $domainContext->branch();

        $title = $domain && $tenant && $branch
            ? "{$tenant->name} — {$branch->name} | Pesan Online"
            : 'Raya POS — Platform POS SaaS Multi-Cabang F&B';

        return view('livewire.pages.home-entry', [
            'isDomainLocked' => $domainContext->isDomainLocked(),
            'tenant' => $tenant,
            'branch' => $branch,
        ])->title($title);
    }
}
