<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('verification_records', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('field_key', 100);
            $table->string('field_label', 150);
            $table->longText('confirmed_value')->nullable();
            $table->json('confirmed_structured')->nullable();
            $table->string('verification_status', 50)->default('needs_confirmation');
            $table->string('chosen_source_name', 191)->nullable();
            $table->string('chosen_source_reference', 500)->nullable();
            $table->foreignId('verified_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->unique(['business_id', 'field_key']);
            $table->index(['business_id', 'verification_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_records');
    }
};
