<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('extracted_business_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('business_source_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('uploaded_file_id')->nullable()->constrained()->nullOnDelete();
            $table->string('field_key', 100);
            $table->string('field_label', 150);
            $table->longText('extracted_value');
            $table->json('structured_value')->nullable();
            $table->string('source_name', 191);
            $table->string('source_reference', 500)->nullable();
            $table->string('verification_status', 50)->default('needs_confirmation');
            $table->decimal('confidence', 3, 2)->nullable();
            $table->boolean('is_confirmed')->default(false);
            $table->timestamps();

            $table->index(['business_id', 'field_key']);
            $table->index(['business_id', 'verification_status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('extracted_business_details');
    }
};
