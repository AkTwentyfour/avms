// ..._create_leads_table.php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {$table->id();
            $table->string('name');$table->string('whatsapp', 20);
            $table->text('address')->nullable();$table->string('gmaps_url')->nullable();
            $table->string('source')->default('Instagram'); // Instagram, TikTok, WhatsApp, Referral, Website$table->enum('status', ['baru', 'follow_up', 'negosiasi', 'booking', 'tidak_lanjut'])->default('baru');
            $table->text('notes')->nullable();$table->foreignId('converted_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();$table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
