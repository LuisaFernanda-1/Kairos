<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('rol', 20)->default('usuario')->after('email')->index();
        });

        // Garantiza que exista al menos un administrador: la cuenta admin del seeder
        // si existe, o en su defecto el usuario más antiguo.
        $admin = DB::table('users')->where('email', 'admin@kairos.com')->value('id')
            ?? DB::table('users')->orderBy('id')->value('id');

        if ($admin) {
            DB::table('users')->where('id', $admin)->update(['rol' => 'admin']);
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['rol']);
            $table->dropColumn('rol');
        });
    }
};
