<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('parking_violations', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_code')->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cctv_id')->nullable()->constrained('cctvs')->nullOnDelete();
            $table->foreignId('validated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('source', ['manual', 'iot', 'ml_cctv'])->default('manual');
            $table->enum('violation_type', ['parkir_melintang', 'zona_larangan', 'menghalangi_jalur', 'parkir_ganda', 'lainnya'])->default('parkir_melintang');
            $table->enum('vehicle_type', ['motor', 'mobil', 'lainnya'])->default('motor');
            $table->string('license_plate')->nullable();
            $table->string('location');
            $table->text('description');
            $table->string('evidence_image')->nullable();
            $table->boolean('is_anonymous')->default(true);
            $table->enum('status', ['pending', 'validated', 'in_progress', 'completed', 'rejected'])->default('pending');
            $table->text('admin_note')->nullable();
            $table->enum('action_taken', ['tegur', 'pindah', 'gembok', 'catat_ktm', 'gembok_dan_ktm'])->nullable();
            $table->string('completion_image')->nullable();
            $table->text('completion_note')->nullable();
            $table->timestamp('validated_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('device_id')->nullable();
            $table->decimal('sensor_distance_cm', 6, 2)->nullable();
            $table->decimal('ml_confidence', 5, 2)->nullable();
            $table->json('ml_metadata')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('parking_violations');
    }
};
