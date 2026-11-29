<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $schema = Schema::connection(config('tenancy.central_connection', 'central'));
        foreach (['admin_permissions', 'admin_roles'] as $name) {
            $schema->create($name, function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->string('name');
                $table->string('guard_name');
                $table->timestamps();
                $table->unique(['name', 'guard_name']);
            });
        }
        foreach (['permission', 'role'] as $kind) {
            $schema->create("admin_model_has_{$kind}s", function (Blueprint $table) use ($kind): void {
                $table->unsignedBigInteger("{$kind}_id");
                $table->string('model_type');
                $table->unsignedBigInteger('model_id');
                $table->index(['model_id', 'model_type'], "admin_{$kind}_model_index");
                $table->foreign("{$kind}_id")->references('id')->on("admin_{$kind}s")->cascadeOnDelete();
                $table->primary(["{$kind}_id", 'model_id', 'model_type'], "admin_{$kind}_model_primary");
            });
        }
        $schema->create('admin_role_has_permissions', function (Blueprint $table): void {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
            $table->foreign('permission_id')->references('id')->on('admin_permissions')->cascadeOnDelete();
            $table->foreign('role_id')->references('id')->on('admin_roles')->cascadeOnDelete();
            $table->primary(['permission_id', 'role_id']);
        });
    }

    public function down(): void
    {
        $schema = Schema::connection(config('tenancy.central_connection', 'central'));
        foreach (['admin_role_has_permissions', 'admin_model_has_roles', 'admin_model_has_permissions', 'admin_roles', 'admin_permissions'] as $table) {
            $schema->dropIfExists($table);
        }
    }
};
