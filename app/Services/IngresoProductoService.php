<?php

namespace App\Services;

use App\Models\Almacen;
use App\Models\IngresoDetalle;
use App\Models\IngresoPago;
use App\Services\HistorialAccionService;
use App\Models\IngresoProducto;
use App\Models\IngresoRecepcion;
use App\Models\MovimientoCaja;
use App\Models\Producto;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class IngresoProductoService
{
    private $modulo = "INGRESO DE PRODUCTOS";

    public function __construct(
        private  CargarArchivoService $cargarArchivoService,
        private HistorialAccionService $historialAccionService,
        private KardexProductoService $kardex_producto_service,
        private MovimientoCajaService $movimiento_caja_service,
        private IngresoFaltanteService $ingreso_faltante_service
    ) {}

    public function listado(): Collection
    {
        $ingreso_productos = IngresoProducto::select("ingreso_productos.*");

        if (Auth::user()->tipo != 'ADMINISTRACIÓN') {
            $ingreso_productos->where("sucursal_id", Auth::user()->sucursal_id);
        }

        $ingreso_productos = $ingreso_productos->get();
        return $ingreso_productos;
    }
    /**
     * Lista de ingreso_productos paginado con filtros
     *
     * @param integer $length
     * @param integer $page
     * @param string $search
     * @param array $columnsSerachLike
     * @param array $columnsFilter
     * @return LengthAwarePaginator
     */
    public function listadoPaginado(
        int $length,
        int $page,
        string $search,
        $proveedor_id,
        $almacen_id,
        $fecha_ini,
        $fecha_fin,
        array $orderBy = []
    ): LengthAwarePaginator {
        $ingreso_productos = IngresoProducto::with([
            "sucursal:id,nombre",
            "almacen:id,nombre",
            "proveedor:id,nombre",
            "tipo_ingreso:id,nombre",
        ])
            ->select("ingreso_productos.*")
            ->where("status", 1);

        if (Auth::user()->tipo != 'ADMINISTRACIÓN') {
            $ingreso_productos->where("sucursal_id", Auth::user()->sucursal_id);
        }

        // Búsqueda en múltiples columnas con LIKE
        if (!empty($search) && !empty($columnsSerachLike)) {
            $ingreso_productos->where(function ($query) use ($search, $columnsSerachLike) {
                foreach ($columnsSerachLike as $col) {
                    $query->orWhere("$col", "LIKE", "%$search%");
                }
            });
        }

        $ingreso_productos->when($fecha_ini && $fecha_fin, function ($q) use ($fecha_ini, $fecha_fin) {
            $q->whereBetween("fecha", [$fecha_ini, $fecha_fin]);
        });

        $ingreso_productos->when($proveedor_id, function ($q) use ($proveedor_id) {
            $q->where("proveedor_id", $proveedor_id);
        });

        $ingreso_productos->when($almacen_id, function ($q) use ($almacen_id) {
            $q->where("almacen_id", $almacen_id);
        });

        // Ordenamiento
        foreach ($orderBy as $value) {
            if (isset($value[0], $value[1])) {
                $ingreso_productos->orderBy($value[0], $value[1]);
            }
        }


        $ingreso_productos = $ingreso_productos->paginate($length, ['*'], 'page', $page);
        return $ingreso_productos;
    }

    /**
     * Crear ingreso_producto
     *
     * @param array $datos
     * @return IngresoProducto
     */
    public function crear(array $datos): IngresoProducto
    {
        $almacen = Almacen::findOrFail($datos["almacen_id"]);

        $fecha_actual = Carbon::now("America/La_Paz")->format("Y-m-d");
        $hora_actual = Carbon::now("America/La_Paz")->format("H:i:s");

        $tipo_pago = '';
        if ((float)$datos["cancelado_efectivo"] > 0) {
            $tipo_pago = 'EFECTIVO';
        }
        if ((float)$datos["cancelado_qr"] > 0) {
            $tipo_pago = 'QR';
        }
        if ((float)$datos["cancelado_efectivo"] > 0 && (float)$datos["cancelado_qr"] > 0) {
            $tipo_pago = 'EFECTIVO-QR';
        }

        $total_cancelado = (float)($datos["cancelado_efectivo"] ?? 0) + (float)($datos["cancelado_qr"] ?? 0);

        $ingreso_producto = IngresoProducto::create([
            "codigo" => mb_strtoupper($datos["codigo"]),
            "sucursal_id" => $almacen->sucursal_id,
            "almacen_id" => $almacen->id,
            "tipo_ingreso_id" => $datos["tipo_ingreso_id"],
            "proveedor_id" => $datos["proveedor_id"],
            "descripcion" => mb_strtoupper($datos["descripcion"]) ?? NULL,
            "total" => $datos["total"],
            "cancelado_efectivo" => $datos["cancelado_efectivo"],
            "cancelado_qr" => $datos["cancelado_qr"],
            "total_cancelado" => $total_cancelado,
            "saldo" => $datos["saldo"],
            "tipo_compra" => (float)$datos["saldo"] > 0 ? 'CRÉDITO' : 'CONTADO,',
            "fecha" => $datos["fecha"] ?? $fecha_actual,
            "hora" => $datos["hora"] ?? NULL,
            "fecha_registro" => $fecha_actual,
            "user_id" => Auth::user()->id,
        ]);

        if (!$ingreso_producto->codigo) {
            $ingreso_producto->codigo = $this->generarCodigoIngreso($ingreso_producto->id);
            $ingreso_producto->save();
        }

        foreach ($datos["ingreso_detalles"] as $item) {
            $dato_ingreso_detalle = [
                "ingreso_producto_id" => $ingreso_producto->id,
                "tipo_ingreso_id" => $ingreso_producto->tipo_ingreso_id,
                "producto_id" => $item["producto_id"],
                "cantidad" => $item["cantidad"],
                "verificado" => NULL, // AÚN NO SE VERIFICO
                "faltantes" => NULL, // AÚN NO SE VERIFICO
                "respuesto" => NULL, // AÚN NO SE VERIFICO
                "observacion" => NULL, // AÚN NO SE VERIFICO
                "cantidad_fisica" => NULL, // AÚN NO SE VERIFICO
                "costo" => $item["costo"],
                "subtotal" => $item["subtotal"],
            ];

            $ingreso_detalle = IngresoDetalle::create($dato_ingreso_detalle);

            // $producto = Producto::findOrFail($ingreso_detalle->producto_id);
            // REGISTRAR INGRESO STOCK
            // $this->kardex_producto_service->registrarMovimiento(
            //     $ingreso_producto->sucursal_id,
            //     $ingreso_producto->almacen_id,
            //     "INGRESO DE PRODUCTO",
            //     "INGRESO",
            //     $ingreso_detalle->id,
            //     $producto,
            //     $ingreso_detalle->cantidad,
            //     $ingreso_detalle->costo,
            //     $ingreso_producto->descripcion. ' - ' . $ingreso_producto->codigo,
            //     "IngresoDetalle",
            //     $ingreso_detalle->id
            // );
        }

        // REGISTRAR VALOR CANCELADO EN MOVIMIENTO DE CAJAS
        if ((float)$total_cancelado > 0) {
            $movimiento_caja = [
                "sucursal_id" => $ingreso_producto->sucursal_id,
                "almacen_id" => $ingreso_producto->almacen_id,
                "tipo" => "COMPRA DE PRODUCTOS",
                "modulo" => "IngresoProducto",
                "registro_id" => $ingreso_producto->id,
                "monto_efectivo" => $ingreso_producto->cancelado_efectivo,
                "monto_qr" => $ingreso_producto->cancelado_qr,
                "tipo_movimiento" => "EGRESO",
                "tipo_pago" => $tipo_pago,
                "descripcion" => "COMPRA DE PRODUCTOS",
            ];
            $this->movimiento_caja_service->crear($movimiento_caja);
        }

        // registrar accion
        $this->historialAccionService->registrarAccion($this->modulo, "CREACIÓN", "REGISTRO UNA INGRESO DE PRODUCTO", $ingreso_producto, null, ["ingreso_detalles"]);
        return $ingreso_producto;
    }

    public function generarCodigoIngreso($id)
    {
        $codigo = "L-" . $id;
        if ($id < 10) {
            $codigo = "L-0000" . $id;
        } elseif ($id < 100) {
            $codigo = "L-000" . $id;
        } elseif ($id < 1000) {
            $codigo = "L-00" . $id;
        } elseif ($id < 10000) {
            $codigo = "L-0" . $id;
        }

        return $codigo;
    }

    public function verificar(array $datos, IngresoProducto $ingreso_producto)
    {
        $count_faltantes = 0;

        $fecha_actual = Carbon::now("America/La_Paz")->format("Y-m-d");
        $hora_actual = Carbon::now("America/La_Paz")->format("H:i:s");

        if (empty($datos["ingreso_detalles_pendientes"])) {
            throw new Exception("No se agregó ninguna recepción");
        }

        foreach ($datos["ingreso_detalles_pendientes"] as $detalle) {
            $producto = Producto::findOrFail($detalle["producto_id"]);
            $total_verificado = 0;
            // recorrer las recepciones
            $array_recepcions = [];
            if (!isset($detalle["ingreso_recepcions"]) || !$detalle["ingreso_recepcions"]) continue;

            foreach ($detalle["ingreso_recepcions"] as $key_detalle => $recepcion) {
                $almacen = Almacen::find($recepcion["almacen_id"]);
                if (!$recepcion["cantidad"] || (float)$recepcion["cantidad"] <= 0) {
                    throw new Exception("La cantidad ingresada del producto {$producto->nombre}, en el almacén {$almacen->nombre} es invalida");
                }
                $total_verificado += (float)$recepcion["cantidad"];
                $array_recepcions[] = [
                    "ingreso_producto_id" => $ingreso_producto->id,
                    "ingreso_detalle_id" => $detalle["id"],
                    "sucursal_id" => $almacen->sucursal_id,
                    "almacen_id" => $almacen->id,
                    "producto_id" => $detalle["producto_id"],
                    "cantidad" => $recepcion["cantidad"],
                    "tipo" => "RECEPCION",
                    "fecha" => $recepcion["fecha"] ?? $fecha_actual,
                    "hora" => $recepcion["hora"] ?? $hora_actual,
                    "user_id" => Auth::user()->id
                ];
            }

            $total_faltantes = (float)$detalle["cantidad"] - (float)$total_verificado;
            $total_faltantes = number_format($total_faltantes, 2, ".", "");

            $estado_faltante = NULL;
            $dato_ingreso_detalle = [
                "verificado" => $total_verificado,
                "faltantes" => $total_faltantes,
                "observacion" => $detalle["observacion"] ?? NULL,
                "cantidad_fisica" => $total_verificado,
                "estado_ingreso" => "VERIFICADO",
            ];

            if ((float)$total_faltantes > 0) {
                $estado_faltante = "PENDIENTE";
                $count_faltantes++;
            }
            $dato_ingreso_detalle["estado_faltantes"] = $estado_faltante;

            $ingreso_detalle = IngresoDetalle::findOrFail($detalle["id"]);
            // ACTUALIZAR CANTIDADES DEL DETALLE
            $ingreso_detalle->update($dato_ingreso_detalle);

            // REGISTRAR STOCKS
            foreach ($array_recepcions as $recepcion) {
                $ingreso_recepcion = IngresoRecepcion::create($recepcion);

                $this->kardex_producto_service->registrarMovimiento(
                    $ingreso_recepcion->sucursal_id,
                    $ingreso_recepcion->almacen_id,
                    "INGRESO DE PRODUCTO",
                    "INGRESO",
                    $ingreso_detalle->id,
                    $producto,
                    $ingreso_recepcion->cantidad,
                    $ingreso_detalle->costo,
                    $ingreso_producto->tipo_ingreso->nombre . ' - ' . $ingreso_producto->codigo,
                    "IngresoRecepcion",
                    $ingreso_recepcion->id
                );
            }
        }
        $ingreso_producto->estado_faltantes = $count_faltantes > 0 ? 'PENDIENTE' : 'SIN FALTANTES';
        $ingreso_producto->estado_ingreso = 'VERIFICADO';
        $ingreso_producto->save();

        return $ingreso_producto;
    }

    public function faltante(array $datos, IngresoProducto $ingreso_producto)
    {
        $count_faltantes = 0;

        $fecha_actual  = date("Y-m-d");
        $hora_actual  = date("H:i:s");
        foreach ($datos["ingreso_detalles"] as $detalle) {
            $producto = Producto::findOrFail($detalle["producto_id"]);
            $total_verificado = 0;
            // recorrer las recepciones
            $array_recepcions = [];
            if (!isset($detalle["ingreso_recepcions_faltantes"]))
                continue;

            foreach ($detalle["ingreso_recepcions_faltantes"] as $key_detalle => $recepcion) {
                $almacen = Almacen::find($recepcion["almacen_id"]);
                if (!$recepcion["cantidad"] || (float)$recepcion["cantidad"] <= 0) {
                    continue;
                }
                $total_verificado += (float)$recepcion["cantidad"];
                $array_recepcions[] = [
                    "ingreso_producto_id" => $ingreso_producto->id,
                    "ingreso_detalle_id" => $detalle["id"],
                    "sucursal_id" => $almacen->sucursal_id,
                    "almacen_id" => $almacen->id,
                    "producto_id" => $detalle["producto_id"],
                    "cantidad" => $recepcion["cantidad"],
                    "tipo" => "FALTANTE",
                    "fecha" => $fecha_actual,
                    "hora" => $hora_actual,
                    "user_id" => Auth::user()->id,
                ];
            }

            $ingreso_detalle = IngresoDetalle::findOrFail($detalle["id"]);
            $total_repuesto = $total_verificado + (float)$ingreso_detalle->repuesto;

            $total_verificado = (float)$ingreso_detalle->verificado + (float)$total_repuesto;
            $total_faltantes = (float)$ingreso_detalle->cantidad - (float)$total_verificado;
            $total_faltantes = number_format($total_faltantes, 2, ".", "");

            $estado_faltante = "COMPLETO";
            $dato_ingreso_detalle = [
                "faltantes" => $total_faltantes,
                "repuesto" => $total_repuesto,
                "observacion" => $item["observacion"] ?? NULL,
                "cantidad_fisica" => $total_verificado,
            ];
            if ((float)$total_faltantes > 0) {
                $estado_faltante = "PENDIENTE";
                $count_faltantes++;
            }
            $dato_ingreso_detalle["estado_faltantes"] = $estado_faltante;

            // ACTUALIZAR CANTIDAD
            $ingreso_detalle->update($dato_ingreso_detalle);

            // REGISTRAR STOCKS
            foreach ($array_recepcions as $recepcion) {
                $ingreso_recepcion = IngresoRecepcion::create($recepcion);

                $this->kardex_producto_service->registrarMovimiento(
                    $ingreso_recepcion->sucursal_id,
                    $ingreso_recepcion->almacen_id,
                    "INGRESO DE PRODUCTO",
                    "INGRESO",
                    $ingreso_detalle->id,
                    $producto,
                    $ingreso_recepcion->cantidad,
                    $ingreso_detalle->costo,
                    $ingreso_producto->tipo_ingreso->nombre . ' (Faltante) - ' . $ingreso_producto->codigo,
                    "IngresoRecepcion",
                    $ingreso_recepcion->id
                );
            }

            // HISTORIAL REPOSICIÓN faltantes
            $this->ingreso_faltante_service->crear([
                "ingreso_producto_id" => $ingreso_detalle->ingreso_producto_id,
                "ingreso_detalle_id" => $ingreso_detalle->id,
                "cantidad" => $total_repuesto,
            ]);
        }
        if ($count_faltantes == 0) {
            // VOLVER A VERIFICAR POR CONSULTA
            $count_faltantes = $ingreso_producto->ingreso_detalles_faltantes()->count();
        }
        $ingreso_producto->estado_faltantes = $count_faltantes > 0 ? 'PENDIENTE' : 'COMPLETO';
        $ingreso_producto->save();
    }

    /**
     * Actualizar ingreso_producto
     *
     * @param array $datos
     * @param IngresoProducto $ingreso_producto
     * @return IngresoProducto
     */

    public function actualizar(array $datos, IngresoProducto $ingreso_producto): IngresoProducto
    {
        $old_ingreso_producto = clone $ingreso_producto;

        $almacen = Almacen::findOrFail($datos["almacen_id"]);

        $fecha_actual = Carbon::now("America/La_Paz")->format("Y-m-d");

        $cambio_almacen = $old_ingreso_producto->almacen_id != $almacen->id;

        // OBTENER DETALLES ANTERIORES
        $old_detalles = IngresoDetalle::where(
            "ingreso_producto_id",
            $ingreso_producto->id
        )->get();

        // VALIDAR QUE NO EXISTAN DETALLES VERIFICADOS SI CAMBIA EL ALMACÉN
        if ($cambio_almacen) {
            foreach ($old_detalles as $old_detalle) {
                if ($old_detalle->verificado !== NULL) {
                    throw new Exception(
                        "No se puede cambiar el almacén porque existe un producto que ya fue verificado."
                    );
                }
            }
        }

        // PAGOS POSTERIORES REALIZADOS
        $pagos_posteriores = IngresoPago::where(
            "ingreso_producto_id",
            $ingreso_producto->id
        )->sum("monto_total");

        // NUEVO PAGO INICIAL
        $cancelado_efectivo = (float) ($datos["cancelado_efectivo"] ?? 0);
        $cancelado_qr = (float) ($datos["cancelado_qr"] ?? 0);

        $nuevo_pago_inicial = $cancelado_efectivo + $cancelado_qr;

        // TOTAL PAGADO
        $total_pagado = $nuevo_pago_inicial + (float) $pagos_posteriores;

        // VALIDAR QUE LOS PAGOS NO SUPEREN EL NUEVO TOTAL
        if ($total_pagado > (float) $datos["total"]) {
            throw new Exception(
                "No se puede modificar el ingreso. El total pagado es Bs. " .
                    number_format($total_pagado, 2) .
                    " y no puede superar el nuevo total de Bs. " .
                    number_format((float) $datos["total"], 2)
            );
        }

        // CALCULAR NUEVO SALDO
        $nuevo_saldo = (float) $datos["total"] - $total_pagado;

        // ACTUALIZAR CABECERA
        $ingreso_producto->update([
            "sucursal_id" => $almacen->sucursal_id,
            "almacen_id" => $almacen->id,
            "tipo_ingreso_id" => $datos["tipo_ingreso_id"],
            "proveedor_id" => $datos["proveedor_id"],
            "descripcion" => mb_strtoupper($datos["descripcion"] ?? ""),
            "total" => $datos["total"],
            "cancelado_efectivo" => $cancelado_efectivo,
            "cancelado_qr" => $cancelado_qr,
            "total_cancelado" => $total_pagado,
            "saldo" => $nuevo_saldo,
            "tipo_compra" => $nuevo_saldo > 0 ? "CRÉDITO" : "CONTADO",
            "fecha" => $datos["fecha"] ?? $fecha_actual,
            "hora" => $datos["hora"] ?? NULL,
            "user_id" => Auth::user()->id,
        ]);

        // SI CAMBIÓ EL ALMACÉN
        if ($cambio_almacen) {

            // REVERTIR LOS MOVIMIENTOS DEL ALMACÉN ANTERIOR
            foreach ($old_detalles as $old_detalle) {

                $producto = Producto::findOrFail($old_detalle->producto_id);

                // REGISTRAR EGRESO DEL STOCK ANTERIOR
                $this->kardex_producto_service->registrarMovimiento(
                    $old_ingreso_producto->sucursal_id,
                    $old_ingreso_producto->almacen_id,
                    "INGRESO DE PRODUCTO",
                    "EGRESO",
                    NULL,
                    $producto,
                    $old_detalle->cantidad,
                    $old_detalle->costo,
                    "EGRESO POR MODIFICACIÓN DE INGRESO - " . $ingreso_producto->codigo,
                    "IngresoDetalle",
                    $old_detalle->id
                );

                // ELIMINAR DETALLE ANTERIOR
                $old_detalle->delete();
            }

            // REGISTRAR NUEVOS INGRESOS EN EL NUEVO ALMACÉN
            foreach ($datos["ingreso_detalles"] as $item) {

                $ingreso_detalle = IngresoDetalle::create([
                    "ingreso_producto_id" => $ingreso_producto->id,
                    "tipo_ingreso_id" => $ingreso_producto->tipo_ingreso_id,
                    "producto_id" => $item["producto_id"],
                    "cantidad" => $item["cantidad"],
                    "verificado" => NULL,
                    "faltantes" => NULL,
                    "respuesto" => NULL,
                    "observacion" => NULL,
                    "cantidad_fisica" => NULL,
                    "costo" => $item["costo"],
                    "subtotal" => $item["subtotal"],
                ]);

                $producto = Producto::findOrFail($ingreso_detalle->producto_id);

                // REGISTRAR INGRESO DE STOCK
                $this->kardex_producto_service->registrarMovimiento(
                    $ingreso_producto->sucursal_id,
                    $ingreso_producto->almacen_id,
                    "INGRESO DE PRODUCTO",
                    "INGRESO",
                    NULL,
                    $producto,
                    $ingreso_detalle->cantidad,
                    $ingreso_detalle->costo,
                    $ingreso_producto->tipo_ingreso->nombre . ' - ' . $ingreso_producto->codigo,
                    "IngresoDetalle",
                    $ingreso_detalle->id
                );
            }
        } else {

            // ACTUALIZAR DETALLES SIN CAMBIO DE ALMACÉN
            foreach ($datos["ingreso_detalles"] as $item) {

                // CREAR NUEVO DETALLE
                if ($item["id"] == 0) {

                    $ingreso_detalle = IngresoDetalle::create([
                        "ingreso_producto_id" => $ingreso_producto->id,
                        "tipo_ingreso_id" => $ingreso_producto->tipo_ingreso_id,
                        "producto_id" => $item["producto_id"],
                        "cantidad" => $item["cantidad"],
                        "verificado" => NULL,
                        "faltantes" => NULL,
                        "respuesto" => NULL,
                        "observacion" => NULL,
                        "cantidad_fisica" => NULL,
                        "costo" => $item["costo"],
                        "subtotal" => $item["subtotal"],
                    ]);

                    $producto = Producto::findOrFail($ingreso_detalle->producto_id);

                    // REGISTRAR INGRESO DE STOCK
                    $this->kardex_producto_service->registrarMovimiento(
                        $ingreso_producto->sucursal_id,
                        $ingreso_producto->almacen_id,
                        "INGRESO DE PRODUCTO",
                        "INGRESO",
                        NULL,
                        $producto,
                        $ingreso_detalle->cantidad,
                        $ingreso_detalle->costo,
                        $ingreso_producto->tipo_ingreso->nombre . ' - ' . $ingreso_producto->codigo,
                        "IngresoDetalle",
                        $ingreso_detalle->id
                    );
                } else {

                    $ingreso_detalle = IngresoDetalle::where(
                        "ingreso_producto_id",
                        $ingreso_producto->id
                    )->findOrFail($item["id"]);

                    // SI ESTÁ VERIFICADO, NO MODIFICAR Y CONTINUAR
                    if ($ingreso_detalle->verificado !== NULL) {
                        continue;
                    }

                    // COMPARAR CANTIDAD Y PRODUCTO
                    $cantidad_cambio =
                        (float) $item["cantidad"] !=
                        (float) ($item["cantidad_aux"] ?? $ingreso_detalle->cantidad);

                    $producto_cambio =
                        (int) $item["producto_id"] !=
                        (int) $ingreso_detalle->producto_id;

                    // SI CAMBIÓ LA CANTIDAD O EL PRODUCTO, ACTUALIZAR KARDEX
                    if ($cantidad_cambio || $producto_cambio) {

                        // OBTENER PRODUCTO ANTERIOR
                        $producto_anterior = Producto::findOrFail(
                            $ingreso_detalle->producto_id
                        );

                        // REVERTIR EL INGRESO ANTERIOR
                        $this->kardex_producto_service->registrarMovimiento(
                            $old_ingreso_producto->sucursal_id,
                            $old_ingreso_producto->almacen_id,
                            "INGRESO DE PRODUCTO",
                            "EGRESO",
                            NULL,
                            $producto_anterior,
                            $ingreso_detalle->cantidad,
                            $ingreso_detalle->costo,
                            "EGRESO POR MODIFICACIÓN DE INGRESO - " . $ingreso_producto->codigo,
                            "IngresoDetalle",
                            $ingreso_detalle->id
                        );

                        // ACTUALIZAR DETALLE
                        $ingreso_detalle->update([
                            "tipo_ingreso_id" => $ingreso_producto->tipo_ingreso_id,
                            "producto_id" => $item["producto_id"],
                            "cantidad" => $item["cantidad"],
                            "costo" => $item["costo"],
                            "subtotal" => $item["subtotal"],
                        ]);

                        // OBTENER NUEVO PRODUCTO
                        $producto_nuevo = Producto::findOrFail(
                            $ingreso_detalle->producto_id
                        );

                        // REGISTRAR NUEVO INGRESO DE STOCK
                        $this->kardex_producto_service->registrarMovimiento(
                            $ingreso_producto->sucursal_id,
                            $ingreso_producto->almacen_id,
                            "INGRESO DE PRODUCTO",
                            "INGRESO",
                            NULL,
                            $producto_nuevo,
                            $ingreso_detalle->cantidad,
                            $ingreso_detalle->costo,
                            $ingreso_producto->tipo_ingreso->nombre . ' - ' . $ingreso_producto->codigo,
                            "IngresoDetalle",
                            $ingreso_detalle->id
                        );
                    } else {

                        // SI NO CAMBIÓ CANTIDAD NI PRODUCTO,
                        // ACTUALIZAR LOS DEMÁS DATOS SIN MOVER EL KARDEX
                        $ingreso_detalle->update([
                            "tipo_ingreso_id" => $ingreso_producto->tipo_ingreso_id,
                            "costo" => $item["costo"],
                            "subtotal" => $item["subtotal"],
                        ]);
                    }
                }
            }

            // PROCESAR DETALLES ELIMINADOS
            if (isset($datos["eliminados"])) {

                foreach ($datos["eliminados"] as $id) {

                    $ingreso_detalle = IngresoDetalle::where(
                        "ingreso_producto_id",
                        $ingreso_producto->id
                    )->findOrFail($id);

                    // SI ESTÁ VERIFICADO, NO ELIMINAR Y CONTINUAR
                    if ($ingreso_detalle->verificado !== NULL) {
                        continue;
                    }

                    $producto = Producto::findOrFail(
                        $ingreso_detalle->producto_id
                    );

                    // REGISTRAR EGRESO DEL STOCK
                    $this->kardex_producto_service->registrarMovimiento(
                        $old_ingreso_producto->sucursal_id,
                        $old_ingreso_producto->almacen_id,
                        "INGRESO DE PRODUCTO",
                        "EGRESO",
                        NULL,
                        $producto,
                        $ingreso_detalle->cantidad,
                        $ingreso_detalle->costo,
                        "EGRESO POR ELIMINACIÓN DE INGRESO - " . $ingreso_producto->codigo,
                        "IngresoDetalle",
                        $ingreso_detalle->id
                    );

                    // ELIMINAR DETALLE
                    $ingreso_detalle->delete();
                }
            }
        }

        // REGISTRAR MOVIMIENTO DE CAJA
        $movimiento_caja = MovimientoCaja::where("modulo", "IngresoProducto")
            ->where("registro_id", $ingreso_producto->id)
            ->where("status", 1)
            ->first();

        $datos_movimiento = [
            "sucursal_id" => $ingreso_producto->sucursal_id,
            "almacen_id" => $ingreso_producto->almacen_id,
            "registro_id" => $ingreso_producto->id,
            "monto_efectivo" => $ingreso_producto->cancelado_efectivo,
            "monto_qr" => $ingreso_producto->cancelado_qr,
        ];

        $this->movimiento_caja_service->actualizarIngresoProducto(
            $datos_movimiento,
            $movimiento_caja
        );

        // REGISTRAR ACCIÓN
        $this->historialAccionService->registrarAccion(
            $this->modulo,
            "MODIFICACIÓN",
            "ACTUALIZÓ UN INGRESO DE PRODUCTOS",
            $old_ingreso_producto,
            $ingreso_producto->withoutRelations()
        );

        return $ingreso_producto;
    }


    /**
     * Eliminar ingreso_producto
     *
     * @param IngresoProducto $ingreso_producto
     * @return boolean
     */
    public function eliminar(IngresoProducto $ingreso_producto): bool|Exception
    {
        $old_ingreso_producto = clone $ingreso_producto;

        $verificados = $ingreso_producto->ingreso_detalles->where("estado_ingreso", "VERIFICADO")
            ->count();

        if ($verificados >  0) {
            throw new Exception("No es posible eliminar este registro porque ya se recepcionó uno o mas Productos");
        }

        foreach ($ingreso_producto->ingreso_detalles as $ingreso_detalle) {
            $ingreso_detalle = IngresoDetalle::findOrFail($ingreso_detalle->id);
            if ($ingreso_detalle->estado_ingreso == 'VERIFICADO') {
                // se verifico al menos un detale
                throw new Exception("No es posible eliminar la compra con código " . $ingreso_producto->codigo . " porque ya se verificó el producto " . $ingreso_detalle->producto->nombre);
            }

            // $producto = Producto::findOrFail($ingreso_detalle->producto_id);
            // REGISTRAR EGRESO STOCK
            // $this->kardex_producto_service->registrarMovimiento(
            //     $ingreso_producto->sucursal_id,
            //     $ingreso_producto->almacen_id,
            //     "INGRESO DE PRODUCTO",
            //     "EGRESO",
            //     $ingreso_detalle->id,
            //     $producto,
            //     $ingreso_detalle->cantidad,
            //     $ingreso_detalle->costo,
            //     "Egreso por eliminación de Ingreso/Compra de Producto - " . $ingreso_producto->codigo,
            //     "IngresoDetalle",
            //     $ingreso_detalle->id
            // );
            // $ingreso_detalle->delete();
        }

        $ingreso_producto->status = 0;
        $ingreso_producto->save();

        // registrar accion
        $this->historialAccionService->registrarAccion($this->modulo, "ELIMINACIÓN", "ELIMINÓ UNA INGRESO DE PRODUCTO", $old_ingreso_producto, $ingreso_producto, ["ingreso_detalles"]);

        return true;
    }
}
