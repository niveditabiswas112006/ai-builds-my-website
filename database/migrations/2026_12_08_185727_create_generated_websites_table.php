<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('generated_websites', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('business_category_style', 80)->default('atelier_modern');
            $table->json('theme_config');
            $table->string('site_title', 191);
            $table->string('tagline', 300)->nullable();
            $table->json('navigation_items')->nullable();
            $table->string('status', 50)->default('generated');
            $table->unsignedInteger('current_version_number')->default(1);
            $table->string('generation_model', 100)->nullable();
            $table->json('fact_check_report')->nullable();
            $table->timestamp('last_generated_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['business_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('generated_websites');
    }
};
