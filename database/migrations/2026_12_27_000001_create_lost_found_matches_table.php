<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lost_found_matches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_item_id')->constrained('lost_found_items')->cascadeOnDelete();
            $table->foreignId('candidate_item_id')->constrained('lost_found_items')->cascadeOnDelete();
            $table->decimal('similarity_score', 6, 4);
            $table->decimal('similarity_percent', 5, 2);
            $table->string('match_level', 30);
            $table->json('top_matched_terms')->nullable();
            $table->json('ml_metadata')->nullable();
            $table->string('candidate_status', 20)->default('suggested');
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('computed_at')->nullable();
            $table->timestamps();

            $table->unique(['source_item_id', 'candidate_item_id'], 'lf_match_pair_unique');
            $table->index(['source_item_id', 'similarity_score'], 'lf_match_source_score_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lost_found_matches');
    }
};
