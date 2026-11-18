<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reports', function (Blueprint $table) {
            $table->id();
            $table->string('report_no')->unique()->index(); // LPR-YYYY-NNNNNN
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title')->nullable();
            $table->text('description');
            $table->enum('status', ['diterima', 'diverifikasi', 'ditindaklanjuti', 'selesai', 'ditolak'])->default('diterima')->index();
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->string('address')->nullable();
            $table->foreignId('wilayah_id')->nullable()->constrained('wilayah')->nullOnDelete()->index();
            
            // Reporter contact (optional / anonymous)
            $table->string('reporter_name')->nullable();
            $table->string('reporter_contact')->nullable();
            
            // Rejection reason if rejected
            $table->text('rejection_reason')->nullable();

            // Duplication
            $table->boolean('is_duplicate')->default(false);
            $table->foreignId('parent_report_id')->nullable()->constrained('reports')->nullOnDelete();

            // SLA tracking timestamps
            $table->timestamp('reported_at')->useCurrent()->index();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('handled_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            // Composite index for fast queue filtering
            $table->index(['status', 'wilayah_id', 'reported_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reports');
    }
};
