<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('terms', function (Blueprint $table): void {
            $table->id();

            $table->string('taxonomy');
            $table->string('language');

            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('terms')
                ->restrictOnDelete();

            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->json('meta')->nullable();

            $table->string('status')->default('draft');
            $table->unsignedInteger('position')->default(0);

            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['taxonomy', 'language']);
            $table->index(['taxonomy', 'language', 'status']);
            $table->index(['taxonomy', 'language', 'parent_id']);
            $table->index(['taxonomy', 'language', 'slug']);
            $table->index(['taxonomy', 'language', 'name']);
            $table->index('parent_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('terms');
    }
};
