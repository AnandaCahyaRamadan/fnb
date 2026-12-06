<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Tenant;
use Illuminate\Support\Facades\Storage;

class QrisService
{
    /**
     * Resolve static QRIS configuration prioritizing branch override over tenant default.
     *
     * @return array{url: string|null, source: string, merchant_name: string, nmid: string|null}
     */
    public function resolveForBranch(?Tenant $tenant, ?Branch $branch): array
    {
        $branchPath = $branch?->setting('qris_image_path');

        $source = 'none';
        $url = null;

        if ($branchPath && Storage::disk('public')->exists($branchPath)) {
            $source = 'branch';
            $url = route('qris.media', ['filename' => basename($branchPath)]);
        }

        $merchantName = $branch?->setting('qris_merchant_name')
            ?: ($tenant?->name ?? 'Merchant QRIS');

        $nmid = $branch?->setting('qris_nmid');

        return [
            'url' => $url,
            'source' => $source,
            'merchant_name' => $merchantName,
            'nmid' => $nmid,
        ];
    }
}
