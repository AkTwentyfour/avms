// ..._create_projects_table.php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('project_code')->unique(); // Contoh: AVMS-2026-001
            $table->string('title');
            $table->enum('service_type', ['wedding', 'event', 'tour', 'lainnya'])->default('wedding');
            $table->foreignId('customer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->date('event_date');
            $table->date('end_date')->nullable();
            $table->string('location');
            $table->string('gmaps_url')->nullable();
            $table->decimal('total_price', 15, 2)->default(0);
            $table->enum('status', ['menunggu', 'proses_editing', 'revisi', 'selesai', 'dikirim'])->default('menunggu');
            $table->string('preview_gdrive_url')->nullable();
            $table->string('final_gdrive_url')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
