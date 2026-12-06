<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('loyalty_programs', function (Blueprint $table): void {
            if (! Schema::hasColumn('loyalty_programs', 'starts_at')) {
                $table->date('starts_at')->nullable()->after('target_amount');
            }
            if (! Schema::hasColumn('loyalty_programs', 'ends_at')) {
                $table->date('ends_at')->nullable()->after('starts_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('loyalty_programs', function (Blueprint $table): void {
            $table->dropColumn(['starts_at', 'ends_at']);
        });
    }
};
