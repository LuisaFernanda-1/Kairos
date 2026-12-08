<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('abonos', function (Blueprint $table) {
            $table->boolean('anulado')->default(false)->after('observacion');
            $table->foreignId('anulado_por')->nullable()->after('anulado')->constrained('users')->nullOnDelete();
            $table->timestamp('anulado_en')->nullable()->after('anulado_por');
        });
    }

    public function down(): void
    {
        Schema::table('abonos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('anulado_por');
            $table->dropColumn(['anulado', 'anulado_en']);
        });
    }
};
