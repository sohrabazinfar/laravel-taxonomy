<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('terms', function (Blueprint $table): void {
            $table->char('name_key', 64)->nullable();
            $table->char('slug_key', 64)->nullable();

            $table->unique('name_key');
            $table->unique('slug_key');
        });
    }

    public function down(): void
    {
        Schema::table('terms', function (Blueprint $table): void {
            $table->dropUnique(['name_key']);
            $table->dropUnique(['slug_key']);

            $table->dropColumn(['name_key', 'slug_key']);
        });
    }
};
