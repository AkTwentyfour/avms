// ..._create_lead_histories_table.php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('lead_histories', function (Blueprint $table) {$table->id();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();$table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('contact_method')->default('WhatsApp'); // WhatsApp, Telepon, Meeting$table->text('summary');
            $table->timestamp('contacted_at')->useCurrent();$table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lead_histories');
    }
};
