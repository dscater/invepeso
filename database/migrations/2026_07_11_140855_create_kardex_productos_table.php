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
        Schema::create('kardex_productos', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger("sucursal_id");
            $table->unsignedBigInteger("almacen_id");
            $table->unsignedBigInteger("ingreso_detalle_id")->nullable();
            $table->string("tipo_registro", 255)->nullable();
            $table->unsignedBigInteger("registro_id")->nullable();
            $table->string("modulo")->nullable();
            $table->unsignedBigInteger("producto_id");
            $table->text("detalle");
            $table->decimal("precio", 24, 2)->nullable(); // VENTA: precio_final_venta, INGRESOPRODUCTO: costo
            $table->string("tipo_is");
            $table->double("cantidad_ingreso", 8, 2)->nullable();
            $table->double("cantidad_salida", 8, 2)->nullable();
            $table->double("cantidad_saldo", 8, 2);
            $table->decimal("cu", 24, 2); // costo del producto - PROMEDIO PONDERADO
            $table->decimal("monto_ingreso", 24, 2)->nullable();
            $table->decimal("monto_salida", 24, 2)->nullable();
            $table->decimal("monto_saldo", 24, 2);
            $table->date("fecha");
            $table->unsignedBigInteger("user_id")->nullable();
            $table->integer("status")->default(1);
            $table->timestamps();

            $table->foreign("producto_id")->on("productos")->references("id");
            $table->foreign("sucursal_id")->on("sucursals")->references("id");
            $table->foreign("almacen_id")->on("almacens")->references("id");
            $table->foreign("ingreso_detalle_id")->on("ingreso_detalles")->references("id");
            $table->foreign("user_id")->on("users")->references("id");
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kardex_productos');
    }
};
