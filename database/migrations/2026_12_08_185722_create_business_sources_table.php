<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_sources', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('source_type', 60);
            $table->string('source_name', 191);
            $table->string('source_url', 500)->nullable();
            $table->string('status', 50)->default('unavailable');
            $table->string('status_reason', 500)->nullable();
            $table->longText('raw_excerpt')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('fetched_at')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'source_type']);
            $table->index(['business_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_sources');
    }
};
