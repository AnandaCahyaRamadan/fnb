<div class="flex min-w-0 flex-1 items-center justify-end gap-1.5 sm:gap-2">
    @if($isDomainLocked && $activeTenant)
        <span class="min-w-0 truncate rounded-lg border border-slate-200 bg-slate-50 px-2 py-1.5 text-xs font-semibold text-slate-700" style="max-width: 110px;">{{ $activeTenant->name }}</span>
        @if($activeBranch)
            <span class="min-w-0 truncate rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs font-semibold text-slate-700" style="max-width: 120px;">{{ $activeBranch->name }} ({{ $activeBranch->code }})</span>
        @endif
    @else
        @if($tenants->isNotEmpty())
            <select wire:model.live="selectedTenantId" class="min-w-0 flex-1 sm:flex-initial truncate rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs font-semibold text-slate-700 focus:border-blue-500 focus:outline-none" style="max-width: 130px;">
                @foreach($tenants as $t)
                    <option value="{{ $t->id }}">{{ $t->name }}</option>
                @endforeach
            </select>
        @endif

        @if($branches->isNotEmpty())
            <select wire:model.live="selectedBranchId" class="min-w-0 flex-1 sm:flex-initial truncate rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs font-semibold text-slate-700 focus:border-blue-500 focus:outline-none" style="max-width: 140px;">
                @foreach($branches as $b)
                    <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->code }})</option>
                @endforeach
            </select>
        @endif
    @endif
</div>
