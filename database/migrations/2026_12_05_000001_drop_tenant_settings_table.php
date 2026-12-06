<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenant_settings')) {
            $tenantSettings = DB::table('tenant_settings')->get();
            foreach ($tenantSettings as $ts) {
                $branchIds = DB::table('branches')
                    ->where('tenant_id', $ts->tenant_id)
                    ->pluck('id');

                foreach ($branchIds as $branchId) {
                    $exists = DB::table('branch_settings')
                        ->where('branch_id', $branchId)
                        ->where('key', $ts->key)
                        ->exists();

                    if (! $exists) {
                        DB::table('branch_settings')->insert([
                            'branch_id' => $branchId,
                            'key' => $ts->key,
                            'value' => $ts->value,
                            'created_at' => $ts->created_at ?? now(),
                            'updated_at' => $ts->updated_at ?? now(),
                        ]);
                    }
                }
            }

            Schema::dropIfExists('tenant_settings');
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('tenant_settings')) {
            Schema::create('tenant_settings', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
                $table->string('key', 100);
                $table->text('value')->nullable();
                $table->timestamps();
                $table->unique(['tenant_id', 'key']);
            });
        }
    }
};
