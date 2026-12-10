<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            ['divisa_api_key', null, 'string', 1],
            ['divisa_enabled', '0', 'boolean', 0],
            ['divisa_interval_hours', '6', 'integer', 0],
            ['divisa_rate_side', 'sell', 'string', 0],
            ['divisa_last_attempt_at', null, 'string', 0],
            ['divisa_last_success_at', null, 'string', 0],
            ['divisa_last_error', null, 'string', 0],
        ] as [$key, $value, $type, $encrypted]) {
            DB::table('settings')->insertOrIgnore([
                'key' => $key, 'value' => $value, 'type' => $type, 'group' => 'currency',
                'is_public' => false, 'is_translatable' => false, 'is_encrypted' => $encrypted,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        app(\App\Modules\Settings\Services\SettingsService::class)->flush();
    }

    public function down(): void
    {
        // Los ajustes y la clave se conservan para evitar perdida de configuracion.
    }
};
