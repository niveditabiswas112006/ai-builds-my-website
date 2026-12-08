<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('businesses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 191);
            $table->string('city', 150);
            $table->string('full_address', 500)->nullable();
            $table->string('category', 120)->nullable();
            $table->text('description')->nullable();
            $table->string('instagram_url', 500)->nullable();
            $table->string('facebook_url', 500)->nullable();
            $table->string('existing_website_url', 500)->nullable();
            $table->string('google_business_url', 500)->nullable();
            $table->string('status', 50)->default('draft')->index();
            $table->string('slug', 160)->nullable()->unique();
            $table->json('confirmed_snapshot')->nullable();
            $table->json('pipeline_log')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('businesses');
    }
};
