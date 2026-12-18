<div class="flex min-w-0 items-center gap-1.5 sm:gap-2">
    @if($isDomainLocked && $activeTenant)
        <span class="max-w-[96px] sm:max-w-none truncate rounded-lg border border-slate-200 bg-slate-50 px-2 py-1.5 text-xs font-semibold text-slate-700">{{ $activeTenant->name }}</span>
        @if($activeBranch)
            <span class="max-w-[110px] sm:max-w-none truncate rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs font-semibold text-slate-700">{{ $activeBranch->name }} ({{ $activeBranch->code }})</span>
        @endif
    @else
        @if($tenants->isNotEmpty())
            <select wire:model.live="selectedTenantId" class="max-w-[100px] sm:max-w-none truncate rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs font-semibold text-slate-700 focus:border-blue-500 focus:outline-none">
                @foreach($tenants as $t)
                    <option value="{{ $t->id }}">{{ $t->name }}</option>
                @endforeach
            </select>
        @endif

        @if($branches->isNotEmpty())
            <select wire:model.live="selectedBranchId" class="max-w-[115px] sm:max-w-none truncate rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs font-semibold text-slate-700 focus:border-blue-500 focus:outline-none">
                @foreach($branches as $b)
                    <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->code }})</option>
                @endforeach
            </select>
        @endif
    @endif
</div>
