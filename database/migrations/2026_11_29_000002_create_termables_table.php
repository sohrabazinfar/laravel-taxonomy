<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('termables', function (Blueprint $table): void {
            $table->foreignId('term_id')
                ->constrained('terms')
                ->cascadeOnDelete();

            $table->morphs('termable');

            $table->unique(['term_id', 'termable_type', 'termable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('termables');
    }
};
