<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clarification_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('field_key', 100);
            $table->string('issue_type', 60);
            $table->string('title', 191);
            $table->text('prompt_message');
            $table->json('candidate_options')->nullable();
            $table->string('status', 40)->default('open');
            $table->longText('resolution_value')->nullable();
            $table->json('resolution_structured')->nullable();
            $table->foreignId('resolved_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'status']);
            $table->index(['business_id', 'field_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clarification_requests');
    }
};
