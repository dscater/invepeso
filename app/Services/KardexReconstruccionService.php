<?php

namespace App\Services;

use App\Models\KardexProducto;
use App\Models\IngresoDetalle;
use App\Models\IngresoRecepcion;
use App\Models\VentaDetalle;
use App\Models\TraspasoDetalle;
use App\Models\SalidaDetalle;
use App\Models\Producto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class KardexReconstruccionService
{
    public function reconstruir(bool $ejecutar = false): array
    {
        $procesados = 0;
        $preciosCorregidos = 0;
        $errores = [];
        $cambios = [];

        // Saldos independientes por sucursal, almacén y producto.
        $saldos = [];

        // Costos unitarios de los traspasos.
        // La clave es el ID de TraspasoDetalle.
        $costosTraspaso = [];

        $callback = function () use (
            &$procesados,
            &$preciosCorregidos,
            &$errores,
            &$cambios,
            &$saldos,
            &$costosTraspaso,
            $ejecutar
        ) {

            $query = KardexProducto::query()
                ->where('status', 1)
                ->orderBy('fecha')
                ->orderBy('id');

            if ($ejecutar) {
                $query->lockForUpdate();
            }

            $movimientos = $query->get();

            foreach ($movimientos as $movimiento) {

                try {

                    $clave = implode('-', [
                        $movimiento->sucursal_id,
                        $movimiento->almacen_id,
                        $movimiento->producto_id,
                    ]);

                    if (!isset($saldos[$clave])) {
                        $saldos[$clave] = [
                            'cantidad' => 0,
                            'monto' => 0,
                        ];
                    }

                    $saldo = &$saldos[$clave];

                    $cantidadAnterior = $saldo['cantidad'];
                    $montoAnterior = $saldo['monto'];

                    $cantidad = (float) (
                        $movimiento->tipo_is === 'INGRESO'
                        ? $movimiento->cantidad_ingreso
                        : $movimiento->cantidad_salida
                    );

                    if ($cantidad <= 0) {
                        throw new RuntimeException(
                            'La cantidad del movimiento no es válida.'
                        );
                    }

                    $precio = (float) $movimiento->precio;
                    $cu = 0;

                    $cantidadIngreso = 0;
                    $cantidadSalida = 0;

                    $montoIngreso = 0;
                    $montoSalida = 0;

                    $cantidadSaldo = $cantidadAnterior;
                    $montoSaldo = $montoAnterior;

                    /*
                    |--------------------------------------------------------------------------
                    | RECUPERAR PRECIO SEGÚN EL MÓDULO
                    |--------------------------------------------------------------------------
                    */

                    $modulo = $movimiento->modulo;
                    $registroId = $movimiento->registro_id;

                    if (
                        $movimiento->tipo_registro === 'CARGA MASIVA'
                        && $movimiento->tipo_is !== 'INGRESO'
                    ) {
                        throw new RuntimeException(
                            'La carga masiva debe ser un INGRESO.'
                        );
                    }

                    if ($movimiento->tipo_registro === 'CARGA MASIVA') {
                        // La carga masiva representa el inventario inicial.
                        // Conservamos el precio histórico registrado.
                        $precio = (float) $movimiento->precio;
                    } else {

                        if (!$registroId) {
                            throw new RuntimeException(
                                'El movimiento no tiene registro_id.'
                            );
                        }

                        if ($modulo === 'IngresoRecepcion') {
                            $origen = IngresoRecepcion::find($registroId);
                            if (!$origen) {
                                throw new RuntimeException(
                                    'No se encontró IngresoRecepcion: ' . $registroId
                                );
                            }
                            // Se asume que costo es unitario.
                            $precio = (float) $origen->ingreso_detalle->costo;
                        } elseif ($modulo === 'VentaDetalle') {

                            $origen = VentaDetalle::find($registroId);

                            if ($origen) {
                                // Si el detalle todavía existe, recuperamos el precio
                                // final que incluye los descuentos.
                                $precio = (float) $origen->precio_final;
                            } else {
                                // Si fue eliminado permanentemente, conservamos
                                // el precio histórico almacenado en Kardex.
                                $precio = (float) $movimiento->precio;
                            }

                            if ($precio < 0) {
                                throw new RuntimeException(
                                    'El precio histórico de la venta no es válido. Kardex ID: ' .
                                        $movimiento->id
                                );
                            }
                        } elseif ($modulo === 'SalidaDetalle') {

                            $origen = SalidaDetalle::find($registroId);

                            $precio = $origen
                                ? (float) $origen->producto->precio_compra
                                : (float) $movimiento->precio;
                        } elseif ($modulo === 'TraspasoDetalle') {

                            $origen = TraspasoDetalle::find($registroId);

                            if (!$origen) {
                                throw new RuntimeException(
                                    'No se encontró TraspasoDetalle: ' . $registroId
                                );
                            }

                            if ($movimiento->tipo_is === 'EGRESO') {

                                if ($cantidadAnterior <= 0) {
                                    throw new RuntimeException(
                                        'No hay saldo para realizar el traspaso.'
                                    );
                                }

                                // El costo de transferencia es el CU
                                // vigente en el almacén de origen.
                                $cu = $montoAnterior / $cantidadAnterior;

                                $precio = $cu;

                                $costosTraspaso[$registroId] = $cu;
                            } else {

                                // El destino recibe exactamente el costo
                                // que salió del almacén de origen.
                                if (!isset($costosTraspaso[$registroId])) {
                                    throw new RuntimeException(
                                        'No se encontró el costo de origen ' .
                                            'del traspaso: ' . $registroId
                                    );
                                }

                                $precio = $costosTraspaso[$registroId];
                            }
                        } else {

                            throw new RuntimeException(
                                'Módulo no contemplado: ' . $modulo
                            );
                        }
                    }

                    if ($precio < 0) {
                        throw new RuntimeException(
                            'El precio recuperado es negativo.'
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | RECALCULAR INGRESO O EGRESO
                    |--------------------------------------------------------------------------
                    */

                    if ($movimiento->tipo_is === 'INGRESO') {

                        $cantidadIngreso = $cantidad;
                        $montoIngreso = $cantidad * $precio;

                        $cantidadSaldo =
                            $cantidadAnterior + $cantidadIngreso;

                        $montoSaldo =
                            $montoAnterior + $montoIngreso;

                        $cu = $cantidadSaldo > 0
                            ? $montoSaldo / $cantidadSaldo
                            : 0;
                    } elseif ($movimiento->tipo_is === 'EGRESO') {

                        if ($cantidadAnterior <= 0) {
                            throw new RuntimeException(
                                'No existen existencias para el egreso.'
                            );
                        }

                        if ($cantidad > $cantidadAnterior + 0.000001) {
                            throw new RuntimeException(
                                'El egreso supera el saldo disponible. ' .
                                    'Disponible: ' . $cantidadAnterior .
                                    ', solicitado: ' . $cantidad
                            );
                        }

                        // Para todos los egresos, el CU es el promedio
                        // ponderado vigente antes de la salida.
                        $cu = $montoAnterior / $cantidadAnterior;

                        // En traspasos, el precio debe coincidir con el
                        // CU del almacén de origen.
                        if ($modulo === 'TraspasoDetalle') {
                            $precio = $cu;
                            $costosTraspaso[$registroId] = $cu;
                        }

                        $cantidadSalida = $cantidad;
                        $montoSalida = $cantidadSalida * $cu;

                        $cantidadSaldo =
                            $cantidadAnterior - $cantidadSalida;

                        $montoSaldo =
                            $montoAnterior - $montoSalida;

                        if (abs($cantidadSaldo) < 0.000001) {
                            $cantidadSaldo = 0;
                            $montoSaldo = 0;
                        }
                    } else {

                        throw new RuntimeException(
                            'Tipo de movimiento desconocido.'
                        );
                    }

                    /*
                    |--------------------------------------------------------------------------
                    | PREPARAR ACTUALIZACIÓN
                    |--------------------------------------------------------------------------
                    */

                    $datos = [
                        'precio' => round($precio, 6),
                        'cu' => round($cu, 6),

                        'cantidad_ingreso' => $cantidadIngreso,
                        'cantidad_salida' => $cantidadSalida,

                        'cantidad_saldo' => round($cantidadSaldo, 6),

                        'monto_ingreso' => round($montoIngreso, 6),
                        'monto_salida' => round($montoSalida, 6),
                        'monto_saldo' => round($montoSaldo, 6),
                    ];

                    $cambio = false;

                    foreach ($datos as $campo => $valor) {

                        if (
                            abs(
                                (float) $movimiento->$campo - (float) $valor
                            ) > 0.000001
                        ) {
                            $cambio = true;
                            break;
                        }
                    }

                    if ($cambio) {

                        $preciosCorregidos++;

                        $cambios[] = [
                            'id' => $movimiento->id,
                            'modulo' => $modulo,
                            'registro_id' => $registroId,
                            'precio_anterior' => $movimiento->precio,
                            'precio_nuevo' => $datos['precio'],
                            'cu_anterior' => $movimiento->cu,
                            'cu_nuevo' => $datos['cu'],
                        ];

                        if ($ejecutar) {
                            $movimiento->update($datos);
                        }
                    }

                    // Actualizar el saldo en memoria.
                    $saldo['cantidad'] = $cantidadSaldo;
                    $saldo['monto'] = $montoSaldo;

                    unset($saldo);

                    $procesados++;
                } catch (\Throwable $e) {

                    unset($saldo);

                    $errores[] = [
                        'kardex_id' => $movimiento->id,
                        'modulo' => $movimiento->modulo,
                        'registro_id' => $movimiento->registro_id,
                        'error' => $e->getMessage(),
                    ];

                    // No continuar con saldos incorrectos.
                    throw new RuntimeException(
                        "Error en Kardex ID {$movimiento->id}: " .
                            $e->getMessage(),
                        previous: $e
                    );
                }
            }
        };

        if ($ejecutar) {
            DB::transaction($callback);
        } else {
            $callback();
        }

        return [
            'ejecutado' => $ejecutar,
            'procesados' => $procesados,
            'cambios' => $preciosCorregidos,
            'detalle_cambios' => $cambios,
            'errores' => $errores,
        ];
    }
}
