<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_sections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('generated_website_id')->constrained()->cascadeOnDelete();
            $table->string('section_key', 64);
            $table->string('title', 150);
            $table->boolean('is_enabled')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->json('content');
            $table->json('draft_regeneration')->nullable();
            $table->foreignId('last_edited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['generated_website_id', 'section_key']);
            $table->index(['generated_website_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_sections');
    }
};
