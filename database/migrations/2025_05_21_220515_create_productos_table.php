<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('productos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('proveedor_id')->constrained('proveedores');
            $table->string('nombre');
            $table->decimal('precio_compra', 10, 2);
            $table->decimal('precio_venta1', 10, 2)->nullable();
            $table->decimal('precio_venta2', 10, 2)->nullable();
            $table->decimal('precio_venta3', 10, 2)->nullable();
            $table->integer('stockActual');
            $table->integer('stockMinimo')->default(0);
            $table->boolean('estado')->default(true);
            $table->foreignId('registrado_por')->constrained('users');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('productos');
    }
};
