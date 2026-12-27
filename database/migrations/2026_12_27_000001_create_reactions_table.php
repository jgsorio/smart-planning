<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete();
            // Vazio nas reações (sobem do próprio personagem); preenchido nos arremessos.
            $table->foreignId('target_id')->nullable()->constrained('participants')->cascadeOnDelete();
            $table->string('type', 16);
            $table->timestamp('created_at');

            $table->index(['room_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reactions');
    }
};
