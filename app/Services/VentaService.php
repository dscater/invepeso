<?php

namespace App\Services;

use App\Models\Almacen;
use App\Models\Cliente;
use App\Models\MovimientoCaja;
use App\Models\Producto;
use App\Services\HistorialAccionService;
use App\Models\Venta;
use App\Models\User;
use App\Models\VentaCobro;
use App\Models\VentaDetalle;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class VentaService
{
    private $modulo = "VENTAS";

    public function __construct(
        private  CargarArchivoService $cargarArchivoService,
        private HistorialAccionService $historialAccionService,
        private KardexProductoService $kardex_producto_service,
        private ProductoService $producto_service,
        private MovimientoCajaService $movimiento_caja_service
    ) {}

    public function listado($fecha_ini = null, $fecha_fin = null): Collection
    {
        $ventas = Venta::with([
            "sucursal:id,nombre",
            "almacen:id,nombre",
            "cliente.tipo_documento",
            "user:id,nombre,paterno,materno",
        ])
            ->select("ventas.*")
            ->where("status", 1);
        if ($fecha_ini && $fecha_fin) {
            $ventas->whereBetween("fecha_registro", [$fecha_ini, $fecha_fin]);
        }



        if (Auth::user()->tipo != 'ADMINISTRACIÓN') {
            $ventas->where("sucursal_id", Auth::user()->sucursal_id);
        }

        $ventas = $ventas->get();
        return $ventas;
    }


    public function resumen(
        $cliente_id = "",
        $tipo_venta = "",
        $fecha_ini = "",
        $fecha_fin = "",
    ) {
        $ventas = Venta::select("ventas.*")
            ->where("status", 1);

        if (Auth::user()->tipo != 'ADMINISTRACIÓN') {
            $ventas->where("almacen_id", Auth::user()->almacen_id);
        }

        if ($cliente_id) {
            $ventas->where("cliente_id", $cliente_id);
        }

        if ($tipo_venta) {
            $ventas->where("tipo_venta", $tipo_venta);
        }

        if ($fecha_ini && $fecha_fin) {
            $ventas->whereBetween("fecha", [$fecha_ini, $fecha_fin]);
        }

        $total_cancelado = (clone $ventas)
            ->sum("total_cancelado");

        $total_saldo = (clone $ventas)
            ->sum("saldo");

        $total_efectivo = (clone $ventas)
            ->sum("cancelado_efectivo");

        $total_qr = (clone $ventas)
            ->sum("cancelado_qr");

        return [
            "total_cancelado" => $total_cancelado,
            "total_saldo" => $total_saldo,
            "total_efectivo" => $total_efectivo,
            "total_qr" => $total_qr,
        ];
    }
    /**
     * Lista de ventas paginado con filtros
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
        string $fecha_ini,
        string $fecha_fin,
        string $cliente_id,
        string $tipo_venta,
        array $columnsSerachLike = [],
        array $orderBy = []
    ): LengthAwarePaginator {
        $ventas = Venta::with([
            "sucursal:id,nombre",
            "almacen:id,nombre",
            "cliente.tipo_documento",
            "user:id,nombre,paterno,materno",
        ])
            ->select("ventas.*")
            ->where("status", 1);


        if (Auth::user()->tipo != 'ADMINISTRACIÓN') {
            $ventas->where("sucursal_id", Auth::user()->sucursal_id);
        }

        // Búsqueda en múltiples columnas con LIKE
        if (!empty($search) && !empty($columnsSerachLike)) {
            $ventas->where(function ($query) use ($search, $columnsSerachLike) {
                foreach ($columnsSerachLike as $col) {
                    $query->orWhere("$col", "LIKE", "%$search%");
                }
            });
        }

        $ventas->when($fecha_ini && $fecha_fin, function ($q) use ($fecha_ini, $fecha_fin) {
            $q->whereBetween("fecha", [$fecha_ini, $fecha_fin]);
        });

        $ventas->when($cliente_id, function ($q) use ($cliente_id) {
            $q->where("cliente_id", $cliente_id);
        });

        $ventas->when($tipo_venta, function ($q) use ($tipo_venta) {
            $q->where("tipo_venta", $tipo_venta);
        });

        // Ordenamiento
        foreach ($orderBy as $value) {
            if (isset($value[0], $value[1])) {
                $ventas->orderBy($value[0], $value[1]);
            }
        }


        $ventas = $ventas->paginate($length, ['*'], 'page', $page);
        return $ventas;
    }

    public function listadoPaginadoEliminados(int $length, int $page, string $search, array $columnsSerachLike = [], array $columnsFilter = [], array $columnsBetweenFilter = [], array $orderBy = []): LengthAwarePaginator
    {
        $ventas = Venta::with([
            "sucursal:id,nombre",
            "almacen:id,nombre",
            "cliente.tipo_documento",
            "user:id,nombre,paterno,materno",
        ])
            ->select("ventas.*")
            ->where("status", 0);

        // Filtros exactos
        foreach ($columnsFilter as $key => $value) {
            if (!is_null($value)) {
                $ventas->where("ventas.$key", $value);
            }
        }

        // Filtros por rango
        foreach ($columnsBetweenFilter as $key => $value) {
            if (isset($value[0], $value[1])) {
                $ventas->whereBetween("ventas.$key", $value);
            }
        }

        // Búsqueda en múltiples columnas con LIKE
        if (!empty($search) && !empty($columnsSerachLike)) {
            $ventas->where(function ($query) use ($search, $columnsSerachLike) {
                foreach ($columnsSerachLike as $col) {
                    $query->orWhere("$col", "LIKE", "%$search%");
                }
            });
        }

        // Ordenamiento
        foreach ($orderBy as $value) {
            if (isset($value[0], $value[1])) {
                $ventas->orderBy($value[0], $value[1]);
            }
        }


        $ventas = $ventas->paginate($length, ['*'], 'page', $page);
        return $ventas;
    }

    /**
     * Crear venta
     *
     * @param array $datos
     * @return Venta
     */
    public function crear(array $datos): Venta
    {
        $almacen = Almacen::findOrFail($datos["almacen_id"]);
        $cliente = Cliente::findOrFail($datos["cliente_id"]);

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

        if ($datos["tipo_venta"] == 'AL CONTADO') {
            if ((float)$datos["total"] != (float)$total_cancelado || $datos["saldo"] > 0) {
                throw new Exception("El monto cancelado en venta AL CONTADO debe ser igual al total y el saldo debe ser 0");
            }

            if (!$datos["cancelado_efectivo"] && !$datos["cancelado_qr"]) {
                throw new Exception("No puedes dejar vacíos los campos EFECTIVO y QR");
            }

            if ((float)$datos["cancelado_efectivo"] <= 0 && (float)$datos["cancelado_qr"] <= 0) {
                throw new Exception("No puedes registrar EFECTIVO y QR con un valor menor o igual a 0");
            }
        }

        $datos_venta = [
            "sucursal_id" => $almacen->sucursal_id,
            "almacen_id" => $almacen->id,
            "cliente_id" => $cliente->id,
            "tipo_documento_id" => $cliente->tipo_documento_id,
            "nit_ci" => $cliente->full_ci,
            "tipo_venta" => mb_strtoupper($datos["tipo_venta"]),
            "tipo_pago" => $tipo_pago ?? NULL,
            "subtotal" => $datos["subtotal"],
            "descuento" => $datos["descuento"] ?? 0,
            "porcentaje_descuento" => $datos["porcentaje_descuento"] ?? 0,
            "total" => $datos["total"],
            "cancelado_efectivo" => $datos["cancelado_efectivo"],
            "cancelado_qr" => $datos["cancelado_qr"],
            "total_cancelado" => $total_cancelado,
            "saldo" => $datos["saldo"],
            "fecha" => $datos["fecha"] ?? date("Y-m-d"),
            "hora" => $datos["hora"] ?? date("H:i:s"),
            "fecha_registro" => date("Y-m-d"),
            "user_id" => Auth::user()->id
        ];
        if ($datos["codigo_venta"]) {
            $datos_venta["codigo_venta"] = $datos["codigo_venta"];
        }
        $venta = Venta::create($datos_venta);

        if (!$datos["codigo_venta"]) {
            $venta->codigo_venta = "V" . $venta->id;
            $venta->save();
        }
        foreach ($datos["venta_detalles"] as $item) {
            $datos_venta_detalle = [
                "venta_id" => $venta->id,
                "producto_id" => $item["producto_id"],
                "cantidad" => $item["cantidad"],
                "precio" => $item["precio"],
                "descuento_uni" => $item["descuento_uni"],
                "porcen_du" => $item["porcen_du"],
                "descuento_total" => $item["descuento_total"],
                "porcen_dt" => $item["porcen_dt"] ?? 0,
                "precio_final" => $item["precio_final"],
                "total" => $item["total"],
                "total_uni" => $item["total_uni"],
            ];

            $venta_detalle = VentaDetalle::create($datos_venta_detalle);
            $producto = Producto::findOrFail($venta_detalle->producto_id);


            // VERIFICAR STOCK
            $verifica_stock = $this->producto_service->verificaStockCantidad($venta->sucursal_id, $venta->almacen_id, $producto->id, $item["cantidad"]);

            if (!$verifica_stock[0]) {
                throw new Exception("Stock insuficiente para el producto $producto->nombre. Disponible: $verifica_stock[1]");
            }

            // REGISTRAR EGRESO STOCK
            $this->kardex_producto_service->registrarMovimiento(
                $venta->sucursal_id,
                $venta->almacen_id,
                "VENTA DE PRODUCTO",
                "EGRESO",
                NULL,
                $producto,
                $venta_detalle->cantidad,
                $venta_detalle->precio_final,
                "SALIDA POR VENTA - " . $venta->codigo_venta,
                "VentaDetalle",
                $venta_detalle->id
            );
        }

        // MOVIMIENTO CAJA
        if ((float)$total_cancelado > 0) {
            $movimiento_caja = [
                "sucursal_id" => $venta->sucursal_id,
                "almacen_id" => $venta->almacen_id,
                "tipo" => "VENTA",
                "modulo" => "Venta",
                "registro_id" => $venta->id,
                "monto_efectivo" => $venta->cancelado_efectivo,
                "monto_qr" => $venta->cancelado_qr,
                "tipo_movimiento" => "INGRESO",
                "tipo_pago" => $venta->tipo_pago,
                "descripcion" => "INGRESO POR VENTA",
                "fecha" => $venta->fecha,
                "hora" => $venta->hora,
            ];
            $this->movimiento_caja_service->crear($movimiento_caja);
        }

        // registrar accion
        $this->historialAccionService->registrarAccion($this->modulo, "CREACIÓN", "REGISTRO UNA VENTA", $venta, null, ["venta_detalles"]);

        return $venta;
    }

    /**
     * Actualizar venta
     *
     * @param array $datos
     * @param Venta $venta
     * @return Venta
     */
    public function actualizar(array $datos, Venta $venta): Venta
    {
        // OBTENER VENTA ACTUAL Y BLOQUEAR PARA EVITAR MODIFICACIONES SIMULTÁNEAS
        $venta = Venta::whereKey($venta->id)
            ->lockForUpdate()
            ->firstOrFail();

        $old_venta = clone $venta;

        // OBTENER DETALLES ANTERIORES
        $old_detalles = VentaDetalle::where("venta_id", $venta->id)
            ->lockForUpdate()
            ->get();

        // CONSERVAR UNA COPIA DE LOS DETALLES PARA EL HISTORIAL
        $old_venta->setRelation(
            "venta_detalles",
            $old_detalles->map(fn($detalle) => clone $detalle)
        );

        // DETALLES ACTUALES INDEXADOS POR ID
        $detalles_actuales = $old_detalles->keyBy("id");

        $almacen = Almacen::findOrFail($datos["almacen_id"]);
        $cliente = Cliente::findOrFail($datos["cliente_id"]);

        // VERIFICAR CAMBIO DE ALMACÉN
        $cambio_almacen =
            (int) $old_venta->almacen_id !== (int) $almacen->id ||
            (int) $old_venta->sucursal_id !== (int) $almacen->sucursal_id;

        // CALCULAR TIPO DE PAGO
        $cancelado_efectivo = (float) ($datos["cancelado_efectivo"] ?? 0);
        $cancelado_qr = (float) ($datos["cancelado_qr"] ?? 0);

        $total_cancelado = $cancelado_efectivo + $cancelado_qr;

        $tipo_pago = NULL;

        if ($cancelado_efectivo > 0 && $cancelado_qr > 0) {
            $tipo_pago = "EFECTIVO-QR";
        } elseif ($cancelado_efectivo > 0) {
            $tipo_pago = "EFECTIVO";
        } elseif ($cancelado_qr > 0) {
            $tipo_pago = "QR";
        }

        // VERIFICAR COBROS POR VENTA
        if ($old_venta->tipo_venta == "CRÉDITO") {

            $cobros = VentaCobro::where("venta_id", $venta->id)->count();

            if ($cobros > 0) {
                throw new Exception(
                    "No se puede modificar la venta $venta->codigo_venta porque tiene $cobros cobros registrados."
                );
            }
        }

        // VALIDACIONES PARA VENTAS AL CONTADO
        if (mb_strtoupper($datos["tipo_venta"]) == "AL CONTADO") {

            if (
                round((float) $datos["total"], 2) != round($total_cancelado, 2) ||
                (float) $datos["saldo"] > 0
            ) {
                throw new Exception(
                    "El monto cancelado en venta AL CONTADO debe ser igual al total y el saldo debe ser 0."
                );
            }

            if ($cancelado_efectivo <= 0 && $cancelado_qr <= 0) {
                throw new Exception(
                    "No puedes registrar EFECTIVO y QR con un valor menor o igual a 0."
                );
            }
        }

        // FECHA Y HORA
        $fecha_actual = Carbon::now("America/La_Paz");

        // DATOS DE LA VENTA
        $datos_update = [
            "sucursal_id" => $almacen->sucursal_id,
            "almacen_id" => $almacen->id,
            "cliente_id" => $cliente->id,
            "tipo_documento_id" => $cliente->tipo_documento_id,
            "nit_ci" => $cliente->full_ci,
            "tipo_venta" => mb_strtoupper($datos["tipo_venta"]),
            "tipo_pago" => $tipo_pago,
            "subtotal" => $datos["subtotal"],
            "descuento" => $datos["descuento"] ?? 0,
            "porcentaje_descuento" => $datos["porcentaje_descuento"] ?? 0,
            "total" => $datos["total"],
            "cancelado_efectivo" => $cancelado_efectivo,
            "cancelado_qr" => $cancelado_qr,
            "total_cancelado" => $total_cancelado,
            "saldo" => $datos["saldo"],
            "fecha" => $datos["fecha"] ?? $fecha_actual->format("Y-m-d"),
            "hora" => $datos["hora"] ?? $fecha_actual->format("H:i:s"),
            "codigo_venta" => !empty($datos["codigo_venta"])
                ? $datos["codigo_venta"]
                : "V" . $venta->id,
        ];

        $venta->update($datos_update);

        // OBTENER LOS PRODUCTOS NECESARIOS EN UNA SOLA CONSULTA
        $ids_productos = collect($datos["venta_detalles"])
            ->pluck("producto_id")
            ->merge($old_detalles->pluck("producto_id"))
            ->unique()
            ->values();

        $productos = Producto::whereIn("id", $ids_productos)
            ->get()
            ->keyBy("id");

        // IDENTIFICAR LOS DETALLES RECIBIDOS
        $ids_detalles_recibidos = collect($datos["venta_detalles"])
            ->filter(fn($item) => (int) $item["id"] > 0)
            ->pluck("id")
            ->map(fn($id) => (int) $id);

        // PROCESAR DETALLES
        foreach ($datos["venta_detalles"] as $item) {

            $producto = $productos->get($item["producto_id"]);

            if (!$producto) {
                throw new Exception(
                    "No se encontró el producto con ID " . $item["producto_id"]
                );
            }

            // DATOS DEL DETALLE
            $datos_venta_detalle = [
                "venta_id" => $venta->id,
                "producto_id" => $item["producto_id"],
                "cantidad" => $item["cantidad"],
                "precio" => $item["precio"],
                "descuento_uni" => $item["descuento_uni"],
                "porcen_du" => $item["porcen_du"],
                "descuento_total" => $item["descuento_total"],
                "porcen_dt" => $item["porcen_dt"],
                "precio_final" => $item["precio_final"],
                "total" => $item["total"],
                "total_uni" => $item["total_uni"],
            ];

            // ==========================================
            // CREAR NUEVO DETALLE
            // ==========================================
            if ((int) $item["id"] == 0) {

                // VERIFICAR STOCK
                $verifica_stock = $this->producto_service->verificaStockCantidad(
                    $venta->sucursal_id,
                    $venta->almacen_id,
                    $producto->id,
                    $item["cantidad"]
                );

                if (!$verifica_stock[0]) {
                    throw new Exception(
                        "Stock insuficiente para el producto $producto->nombre. Disponible: $verifica_stock[1]"
                    );
                }

                // CREAR DETALLE
                $venta_detalle = VentaDetalle::create($datos_venta_detalle);

                // REGISTRAR EGRESO STOCK
                $this->kardex_producto_service->registrarMovimiento(
                    $venta->sucursal_id,
                    $venta->almacen_id,
                    "VENTA DE PRODUCTO",
                    "EGRESO",
                    NULL,
                    $producto,
                    $venta_detalle->cantidad,
                    $venta_detalle->precio_final,
                    "SALIDA POR VENTA - " . $venta->codigo_venta,
                    "VentaDetalle",
                    $venta_detalle->id
                );
            } else {

                // OBTENER DETALLE ANTERIOR DE ESTA VENTA
                $venta_detalle = $detalles_actuales->get((int) $item["id"]);

                if (!$venta_detalle) {
                    throw new Exception(
                        "El detalle de venta con ID {$item["id"]} no pertenece a esta venta."
                    );
                }

                // COMPARAR CANTIDAD CON EL VALOR AUXILIAR DEL FRONTEND
                $cantidad_aux = (float) (
                    $item["cantidad_aux"] ?? $venta_detalle->cantidad
                );

                $cantidad_cambio_aux =
                    (float) $item["cantidad"] != $cantidad_aux;

                // COMPARAR TAMBIÉN CONTRA EL VALOR REAL DE BASE DE DATOS
                $cantidad_cambio_real =
                    (float) $item["cantidad"] != (float) $venta_detalle->cantidad;

                // LA BASE DE DATOS ES LA REFERENCIA PARA EL KARDEX
                $cantidad_cambio = $cantidad_cambio_aux || $cantidad_cambio_real;

                // COMPARAR PRODUCTO
                $producto_cambio =
                    (int) $item["producto_id"] != (int) $venta_detalle->producto_id;

                // COMPARAR PRECIO CON EL VALOR AUXILIAR
                $precio_aux = (float) (
                    $item["precio_aux"] ?? $venta_detalle->precio
                );

                $precio_cambio =
                    (float) $item["precio"] != $precio_aux;

                // VERIFICAR SI CAMBIÓ EL ALMACÉN
                $cambio_ubicacion = $cambio_almacen;

                // DETERMINAR SI EXISTE ALGÚN CAMBIO QUE AFECTE AL STOCK
                $cambio_stock =
                    $cantidad_cambio ||
                    $producto_cambio ||
                    $cambio_ubicacion;

                // SI CAMBIÓ EL STOCK, REVERTIR EL MOVIMIENTO ANTERIOR
                if ($cambio_stock) {

                    // PRODUCTO ANTERIOR
                    $producto_anterior = $productos->get(
                        $venta_detalle->producto_id
                    );

                    if (!$producto_anterior) {
                        throw new Exception(
                            "No se encontró el producto anterior del detalle de venta."
                        );
                    }

                    // REGISTRAR INGRESO STOCK EN EL ALMACÉN ANTERIOR
                    $this->kardex_producto_service->registrarMovimiento(
                        $old_venta->sucursal_id,
                        $old_venta->almacen_id,
                        "VENTA DE PRODUCTO",
                        "INGRESO",
                        NULL,
                        $producto_anterior,
                        $venta_detalle->cantidad,
                        $venta_detalle->precio_final,
                        "INGRESO POR MODIFICACIÓN DE VENTA - " . $venta->codigo_venta,
                        "VentaDetalle",
                        $venta_detalle->id
                    );

                    // VERIFICAR STOCK EN EL NUEVO ALMACÉN
                    $verifica_stock = $this->producto_service->verificaStockCantidad(
                        $venta->sucursal_id,
                        $venta->almacen_id,
                        $producto->id,
                        $item["cantidad"]
                    );

                    if (!$verifica_stock[0]) {
                        throw new Exception(
                            "Stock insuficiente para el producto $producto->nombre. Disponible: $verifica_stock[1]"
                        );
                    }
                }

                // COMPROBAR CAMBIOS EN LOS DATOS DEL DETALLE
                // EL PRECIO PUEDE CAMBIAR SIN GENERAR MOVIMIENTOS DE KARDEX
                $otros_datos_cambiaron = false;

                foreach ($datos_venta_detalle as $campo => $valor) {

                    if ($campo == "venta_id") {
                        continue;
                    }

                    if (
                        (string) $venta_detalle->$campo !== (string) $valor
                    ) {
                        $otros_datos_cambiaron = true;
                        break;
                    }
                }

                // ACTUALIZAR DETALLE SI EXISTEN CAMBIOS
                if (
                    $cambio_stock ||
                    $precio_cambio ||
                    $otros_datos_cambiaron
                ) {
                    $venta_detalle->update($datos_venta_detalle);
                }

                // SI CAMBIÓ EL STOCK, REGISTRAR EL NUEVO EGRESO
                if ($cambio_stock) {

                    $this->kardex_producto_service->registrarMovimiento(
                        $venta->sucursal_id,
                        $venta->almacen_id,
                        "VENTA DE PRODUCTO",
                        "EGRESO",
                        NULL,
                        $producto,
                        $venta_detalle->cantidad,
                        $venta_detalle->precio_final,
                        "SALIDA POR VENTA - " . $venta->codigo_venta,
                        "VentaDetalle",
                        $venta_detalle->id
                    );
                }
            }
        }

        // ==========================================
        // PROCESAR DETALLES ELIMINADOS
        // ==========================================
        if (!empty($datos["eliminados"])) {

            foreach ($datos["eliminados"] as $id) {

                // EVITAR ELIMINAR UN DETALLE QUE TAMBIÉN FUE ENVIADO
                if ($ids_detalles_recibidos->contains((int) $id)) {
                    continue;
                }

                $venta_detalle = $detalles_actuales->get((int) $id);

                if (!$venta_detalle) {
                    throw new Exception(
                        "El detalle de venta con ID $id no pertenece a esta venta."
                    );
                }

                $producto = $productos->get($venta_detalle->producto_id);

                if (!$producto) {
                    throw new Exception(
                        "No se encontró el producto del detalle eliminado."
                    );
                }

                // REGISTRAR INGRESO STOCK POR ELIMINACIÓN
                $this->kardex_producto_service->registrarMovimiento(
                    $old_venta->sucursal_id,
                    $old_venta->almacen_id,
                    "VENTA DE PRODUCTO",
                    "INGRESO",
                    NULL,
                    $producto,
                    $venta_detalle->cantidad,
                    $venta_detalle->precio_final,
                    "INGRESO POR ELIMINACIÓN DE VENTA - " . $venta->codigo_venta,
                    "VentaDetalle",
                    $venta_detalle->id
                );

                // ELIMINAR DETALLE
                $venta_detalle->delete();
            }
        }

        // ==========================================
        // ACTUALIZAR MOVIMIENTO DE CAJA
        // ==========================================

        // BUSCAR MOVIMIENTO ANTERIOR
        $movimiento_caja = MovimientoCaja::where(
            "sucursal_id",
            $old_venta->sucursal_id
        )
            ->where("almacen_id", $old_venta->almacen_id)
            ->where("tipo", "VENTA")
            ->where("modulo", "Venta")
            ->where("registro_id", $venta->id)
            ->where("status", 1)
            ->first();

        // ANULAR MOVIMIENTO ANTERIOR
        if ($movimiento_caja) {
            $movimiento_caja->update([
                "status" => 0,
            ]);
        }

        // REGISTRAR NUEVO MOVIMIENTO DE CAJA
        if ($total_cancelado > 0) {

            $datos_movimiento = [
                "sucursal_id" => $venta->sucursal_id,
                "almacen_id" => $venta->almacen_id,
                "tipo" => "VENTA",
                "modulo" => "Venta",
                "registro_id" => $venta->id,
                "monto_efectivo" => $venta->cancelado_efectivo,
                "monto_qr" => $venta->cancelado_qr,
                "tipo_movimiento" => "INGRESO",
                "tipo_pago" => $venta->tipo_pago,
                "descripcion" => "INGRESO POR VENTA",
                "fecha" => $venta->fecha,
                "hora" => $venta->hora,
            ];

            $this->movimiento_caja_service->crear($datos_movimiento);
        }

        // REGISTRAR ACCIÓN
        $this->historialAccionService->registrarAccion(
            $this->modulo,
            "MODIFICACIÓN",
            "ACTUALIZÓ UNA VENTA",
            $old_venta,
            $venta->withoutRelations(),
            ["venta_detalles"]
        );

        return $venta;
    }

    public function restaurar(Venta $venta): bool|Exception
    {
        $old_venta = clone $venta;
        // verificar cobros por venta
        $cobros = VentaCobro::where("venta_id", $venta->id)->count();
        $cobros = VentaCobro::where("venta_id", $venta->id)->count();
        if ($cobros > 0) {
            foreach ($cobros as $item) {
                // SI TIENE MOVIMIENTO DE CAJA ELIMINARLO Y REGISTRAR CON LOS NUEVOS DATOS
                $movimiento_caja = MovimientoCaja::where("sucursal_id", $old_venta->sucursal_id)
                    ->where("almacen_id", $old_venta->almacen_id)
                    ->where("tipo", "COBRO POR VENTA DE PRODUCTOS")
                    ->where("modulo", "VentaCobro")
                    ->where("registro_id", $item->id)
                    ->get()->first();

                $movimiento_caja->status = 1;
                $movimiento_caja->save();
            }
        }
        foreach ($venta->venta_detalles as $venta_detalle) {
            $venta_detalle = VentaDetalle::findOrFail($venta_detalle->id);
            $producto = Producto::findOrFail($venta_detalle->producto_id);
            // REGISTRAR EGRESO STOCK POR ELIMINACIÓN
            $this->kardex_producto_service->registrarMovimiento(
                $old_venta->sucursal_id,
                $old_venta->almacen_id,
                "VENTA DE PRODUCTO",
                "EGRESO",
                NULL,
                $producto,
                $venta_detalle->cantidad,
                $venta_detalle->precio_final,
                "EGRESO POR RESTAURACIÓN DE VENTA - " . $venta->codigo_venta,
                "VentaDetalle",
                $venta_detalle->id,
            );
            $venta_detalle->status = 1;
            $venta_detalle->save();
        }

        // SI TIENE MOVIMIENTO DE CAJA ELIMINARLO Y REGISTRAR CON LOS NUEVOS DATOS
        $movimiento_caja = MovimientoCaja::where("sucursal_id", $old_venta->sucursal_id)
            ->where("almacen_id", $old_venta->almacen_id)
            ->where("tipo", "VENTA")
            ->where("modulo", "Venta")
            ->where("registro_id", $venta->id)
            ->get()->first();

        if ($movimiento_caja) {
            $movimiento_caja->status = 1;
            $movimiento_caja->save();
        }

        $venta->status = 1;
        $venta->save();

        // registrar accion
        $this->historialAccionService->registrarAccion($this->modulo, "ELIMINACIÓN", "RESTAURÓ UNA VENTA", $old_venta, $venta, ["venta_detalles"]);

        return true;
    }

    /**
     * Eliminar venta
     *
     * @param Venta $venta
     * @return boolean
     */
    public function eliminar(Venta $venta): bool|Exception
    {
        $old_venta = clone $venta;
        // verificar cobros por venta
        $cobros = VentaCobro::where("venta_id", $venta->id)->count();
        if ($cobros > 0) {
            throw new Exception("No se puede eliminar la venta $venta->codigo_venta; porque tiene $cobros registrados");
        }
        foreach ($venta->venta_detalles as $venta_detalle) {
            $venta_detalle = VentaDetalle::findOrFail($venta_detalle->id);
            $producto = Producto::findOrFail($venta_detalle->producto_id);
            // REGISTRAR INGRESO STOCK POR ELIMINACIÓN
            $this->kardex_producto_service->registrarMovimiento(
                $old_venta->sucursal_id,
                $old_venta->almacen_id,
                "VENTA DE PRODUCTO",
                "EGRESO",
                NULL,
                $producto,
                $venta_detalle->cantidad,
                $venta_detalle->precio_final,
                "EGRESO POR ELIMINACIÓN DE VENTA - " . $venta->codigo_venta,
                "VentaDetalle",
                $venta_detalle->id,
            );
            $venta_detalle->status = 0;
            $venta_detalle->save();
        }

        // SI TIENE MOVIMIENTO DE CAJA ELIMINARLO Y REGISTRAR CON LOS NUEVOS DATOS
        $movimiento_caja = MovimientoCaja::where("sucursal_id", $old_venta->sucursal_id)
            ->where("almacen_id", $old_venta->almacen_id)
            ->where("tipo", "VENTA")
            ->where("modulo", "Venta")
            ->where("registro_id", $venta->id)
            ->get()->first();

        if ($movimiento_caja) {
            $movimiento_caja->status = 0;
            $movimiento_caja->save();
        }

        $venta->status = 0;
        $venta->save();

        // registrar accion
        $this->historialAccionService->registrarAccion($this->modulo, "ELIMINACIÓN", "ELIMINÓ UNA VENTA", $old_venta, $venta, ["venta_detalles"]);

        return true;
    }

    public function eliminar_permanente(Venta $venta): bool|Exception
    {
        $old_venta = clone $venta;
        $old_venta = $old_venta->loadMissing(["venta_detalles"]);
        // verificar cobros por venta
        $cobros = VentaCobro::where("venta_id", $venta->id)->count();
        if ($cobros > 0) {
            foreach ($cobros as $item) {
                // SI TIENE MOVIMIENTO DE CAJA ELIMINARLO Y REGISTRAR CON LOS NUEVOS DATOS
                $movimiento_caja = MovimientoCaja::where("sucursal_id", $old_venta->sucursal_id)
                    ->where("almacen_id", $old_venta->almacen_id)
                    ->where("tipo", "COBRO POR VENTA DE PRODUCTOS")
                    ->where("modulo", "VentaCobro")
                    ->where("registro_id", $item->id)
                    ->get()->first();

                $movimiento_caja->delete();
                $item->delete();
            }
        }

        foreach ($venta->venta_detalles_todos as $venta_detalle) {
            $venta_detalle = VentaDetalle::findOrFail($venta_detalle->id);
            $venta_detalle->delete();
        }

        // SI TIENE MOVIMIENTO DE CAJA ELIMINARLO Y REGISTRAR CON LOS NUEVOS DATOS
        $movimiento_caja = MovimientoCaja::where("sucursal_id", $old_venta->sucursal_id)
            ->where("almacen_id", $old_venta->almacen_id)
            ->where("tipo", "VENTA")
            ->where("modulo", "Venta")
            ->where("registro_id", $venta->id)
            ->get()->first();

        if ($movimiento_caja) {
            $movimiento_caja->delete();
        }

        $venta->delete();

        // registrar accion
        $this->historialAccionService->registrarAccion($this->modulo, "ELIMINACIÓN", "ELIMINÓ PERMANENTEMENTE UNA VENTA", $old_venta, null, ["venta_detalles"]);

        return true;
    }
}
