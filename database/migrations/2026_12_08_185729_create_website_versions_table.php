<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('website_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('generated_website_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version_number');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('change_summary', 255);
            $table->json('snapshot');
            $table->timestamps();

            $table->index(['generated_website_id', 'version_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('website_versions');
    }
};
