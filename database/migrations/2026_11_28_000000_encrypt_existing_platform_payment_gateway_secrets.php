<?php

declare(strict_types=1);

use App\Models\PlatformPaymentGateway;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Encrypt any legacy plaintext Paymob credentials in platform_payment_gateways
 * so existing installations continue working when fail-closed decryption is active.
 */
return new class extends Migration
{
    public function up(): void
    {
        $connection = (new PlatformPaymentGateway())->getConnectionName();
        $schema = $connection ? Schema::connection($connection) : Schema::connection(config('database.default'));

        if (! $schema->hasTable('platform_payment_gateways')) {
            return;
        }

        $db = $connection ? DB::connection($connection) : DB::connection(config('database.default'));
        $rows = $db->table('platform_payment_gateways')->get();

        foreach ($rows as $row) {
            $updates = [];

            if (is_string($row->api_key) && $row->api_key !== '') {
                $encryptedApiKey = PlatformPaymentGateway::encryptSecret($row->api_key);
                if ($encryptedApiKey !== $row->api_key) {
                    $updates['api_key'] = $encryptedApiKey;
                }
            }

            if (is_string($row->hmac_secret) && $row->hmac_secret !== '') {
                $encryptedHmac = PlatformPaymentGateway::encryptSecret($row->hmac_secret);
                if ($encryptedHmac !== $row->hmac_secret) {
                    $updates['hmac_secret'] = $encryptedHmac;
                }
            }

            if (is_string($row->extra_settings) && $row->extra_settings !== '') {
                $settings = json_decode($row->extra_settings, true);
                if (is_array($settings)) {
                    $extraChanged = false;
                    foreach (PlatformPaymentGateway::SECRET_EXTRA_FIELDS as $secretField) {
                        if (! empty($settings[$secretField]) && is_string($settings[$secretField])) {
                            $encryptedField = PlatformPaymentGateway::encryptSecret($settings[$secretField]);
                            if ($encryptedField !== $settings[$secretField]) {
                                $settings[$secretField] = $encryptedField;
                                $extraChanged = true;
                            }
                        }
                    }

                    if ($extraChanged) {
                        $updates['extra_settings'] = json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
                    }
                }
            }

            if ($updates !== []) {
                $db->table('platform_payment_gateways')
                    ->where('id', $row->id)
                    ->update($updates);
            }
        }
    }

    public function down(): void
    {
        // Intentionally left empty; encrypted secrets must never be downgraded to plaintext.
    }
};
