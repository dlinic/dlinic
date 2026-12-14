<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * The clinic store and the waiting list were removed from the product: drop their tables.
 * Children before parents, so the foreign keys never block a drop.
 */
return new class extends Migration
{
    private const TABLES = [
        'clinic_store_order_items',
        'clinic_store_reviews',
        'clinic_store_favorites',
        'clinic_store_orders',
        'clinic_store_products',
        'appointment_waitlists',
    ];

    public function up(): void
    {
        Schema::disableForeignKeyConstraints();
        try {
            foreach (self::TABLES as $table) {
                Schema::dropIfExists($table);
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    public function down(): void
    {
        // The features are gone; the tables are not brought back.
    }
};
