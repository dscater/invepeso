<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KardexProducto extends Model
{
    protected $fillable = [
        "sucursal_id",
        "almacen_id",
        "ingreso_detalle_id",
        "tipo_registro",
        "registro_id",
        "modulo",
        "producto_id",
        "detalle",
        "precio", // VENTA: precio_final_venta, INGRESOPRODUCTO: costo
        "tipo_is",
        "cantidad_ingreso",
        "cantidad_salida",
        "cantidad_saldo",
        "cu", // costo del producto - PROMEDIO PONDERADO
        "monto_ingreso",
        "monto_salida",
        "monto_saldo",
        "fecha",
        "user_id",
        "status",
    ];

    public function sucursal()
    {
        return $this->belongsTo(Sucursal::class, 'sucursal_id');
    }

    public function almacen()
    {
        return $this->belongsTo(Almacen::class, 'almacen_id');
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function ingreso_detalle()
    {
        return $this->belongsTo(IngresoDetalle::class, 'registro_id');
    }

    public function ingreso_recepcion()
    {
        return $this->belongsTo(IngresoRecepcion::class, 'registro_id');
    }

    public function traspaso_detalle()
    {
        return $this->belongsTo(TraspasoDetalle::class, 'registro_id');
    }

    public function venta_detalle()
    {
        return $this->belongsTo(VentaDetalle::class, 'registro_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
