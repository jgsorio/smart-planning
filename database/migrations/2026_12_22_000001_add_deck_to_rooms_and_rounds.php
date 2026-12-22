<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // null = sequência Fibonacci (config/planning.php)
        Schema::table('rooms', fn (Blueprint $table) => $table->json('deck')->nullable()->after('token'));
        // cópia do baralho da sala, para o histórico não mudar quando o PO troca as cartas
        Schema::table('rounds', fn (Blueprint $table) => $table->json('deck')->nullable()->after('status'));
    }

    public function down(): void
    {
        Schema::table('rooms', fn (Blueprint $table) => $table->dropColumn('deck'));
        Schema::table('rounds', fn (Blueprint $table) => $table->dropColumn('deck'));
    }
};
