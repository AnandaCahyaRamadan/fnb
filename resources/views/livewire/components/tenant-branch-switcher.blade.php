<div class="flex items-center gap-2">
    @if($isDomainLocked && $activeTenant)
        <span class="rounded-lg border border-slate-200 bg-slate-50 px-2.5 py-1.5 text-xs font-semibold text-slate-700">{{ $activeTenant->name }}</span>
        @if($activeBranch)
            <span class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700">{{ $activeBranch->name }} ({{ $activeBranch->code }})</span>
        @endif
    @else
        @if($tenants->isNotEmpty())
            <select wire:model.live="selectedTenantId" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 focus:border-orange-500 focus:outline-none">
                @foreach($tenants as $t)
                    <option value="{{ $t->id }}">{{ $t->name }}</option>
                @endforeach
            </select>
        @endif

        @if($branches->isNotEmpty())
            <select wire:model.live="selectedBranchId" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 focus:border-orange-500 focus:outline-none">
                @foreach($branches as $b)
                    <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->code }})</option>
                @endforeach
            </select>
        @endif
    @endif
</div>
