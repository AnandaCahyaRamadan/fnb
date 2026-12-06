<div>
    @if($isDomainLocked && $tenant && $branch)
        <livewire:pages.branch-storefront :tenant-slug="$tenant->slug" :branch-code="$branch->code" />
    @else
        <livewire:pages.landing-page />
    @endif
</div>
