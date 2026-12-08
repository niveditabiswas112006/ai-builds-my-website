<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('uploaded_files', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('file_category', 50);
            $table->string('original_name', 255);
            $table->string('stored_path', 500);
            $table->string('disk', 40)->default('local');
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('file_size');
            $table->string('sha256_hash', 64)->index();
            $table->longText('extracted_text')->nullable();
            $table->string('extraction_status', 50)->default('pending');
            $table->text('extraction_error')->nullable();
            $table->boolean('is_public_asset')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->index(['business_id', 'file_category']);
            $table->index(['business_id', 'sha256_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('uploaded_files');
    }
};
