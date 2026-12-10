<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['divisa_rate_buy', 'divisa_rate_sell'] as $key) {
            DB::table('settings')->insertOrIgnore([
                'key' => $key, 'value' => null, 'type' => 'decimal', 'group' => 'currency',
                'is_public' => false, 'is_translatable' => false, 'is_encrypted' => false,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
        app(\App\Modules\Settings\Services\SettingsService::class)->flush();
    }

    public function down(): void
    {
        // Se conservan las tasas guardadas.
    }
};
