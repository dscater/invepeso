<?php

namespace App\Services;

use App\Services\HistorialAccionService;
use App\Models\IngresoPago;
use App\Models\IngresoProducto;
use App\Models\MovimientoCaja;
use App\Models\Producto;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class IngresoPagoService
{
    private $modulo = "PAGOS DE INGRESO DE PRODUCTOS";

    public function __construct(
        private  CargarArchivoService $cargarArchivoService,
        private HistorialAccionService $historialAccionService,
        private MovimientoCajaService $movimiento_caja_service
    ) {}

    public function listado($ingreso_producto_id = null): Collection
    {
        $ingreso_pagos = IngresoPago::with([
            "sucursal:id,nombre",
            "almacen:id,nombre",
            "proveedor:id,nombre",
            "user:id,nombre,paterno,materno",
        ])
            ->select("ingreso_pagos.*");
        if ($ingreso_producto_id) {
            $ingreso_pagos->where("ingreso_producto_id", $ingreso_producto_id);
        }

        $ingreso_pagos = $ingreso_pagos->get();
        return $ingreso_pagos;
    }
    /**
     * Lista de ingreso_pagos paginado con filtros
     *
     * @param integer $length
     * @param integer $page
     * @param string $search
     * @param array $columnsSerachLike
     * @param array $columnsFilter
     * @return LengthAwarePaginator
     */
    public function listadoPaginado(int $length, int $page, string $search, array $columnsSerachLike = [], array $columnsFilter = [], array $columnsBetweenFilter = [], array $orderBy = []): LengthAwarePaginator
    {
        $ingreso_pagos = IngresoPago::select("ingreso_pagos.*");

        // Filtros exactos
        foreach ($columnsFilter as $key => $value) {
            if (!is_null($value)) {
                $ingreso_pagos->where("ingreso_pagos.$key", $value);
            }
        }

        // Filtros por rango
        foreach ($columnsBetweenFilter as $key => $value) {
            if (isset($value[0], $value[1])) {
                $ingreso_pagos->whereBetween("ingreso_pagos.$key", $value);
            }
        }

        // Búsqueda en múltiples columnas con LIKE
        if (!empty($search) && !empty($columnsSerachLike)) {
            $ingreso_pagos->where(function ($query) use ($search, $columnsSerachLike) {
                foreach ($columnsSerachLike as $col) {
                    $query->orWhere("$col", "LIKE", "%$search%");
                }
            });
        }

        // Ordenamiento
        foreach ($orderBy as $value) {
            if (isset($value[0], $value[1])) {
                $ingreso_pagos->orderBy($value[0], $value[1]);
            }
        }


        $ingreso_pagos = $ingreso_pagos->paginate($length, ['*'], 'page', $page);
        return $ingreso_pagos;
    }

    /**
     * Crear ingreso_pago
     *
     * @param array $datos
     * @return IngresoPago
     */
    public function crear(array $datos): IngresoPago
    {
        if (!$datos["monto_efectivo"] && !$datos["monto_qr"]) {
            throw new Exception("No puedes dejar vacíos los campos EFECTIVO y QR");
        }

        if ((float)$datos["monto_efectivo"] <= 0 && (float)$datos["monto_qr"] <= 0) {
            throw new Exception("No puedes registrar EFECTIVO y QR con un valor menor o igual a 0");
        }

        $tipo_pago = 'EFECTIVO';
        if ((float)$datos["monto_qr"] > 0) {
            $tipo_pago = 'QR';
        }
        if ((float)$datos["monto_efectivo"] > 0 && (float)$datos["monto_qr"] > 0) {
            $tipo_pago = 'EFECTIVO-QR';
        }

        $monto_total = (float)($datos["monto_efectivo"] ?? 0) + (float)($datos["monto_qr"] ?? 0);

        $ingreso_pago = IngresoPago::create([
            "sucursal_id" => $datos["sucursal_id"],
            "almacen_id" => $datos["almacen_id"],
            "ingreso_producto_id" => $datos["ingreso_producto_id"],
            "proveedor_id" => $datos["proveedor_id"],
            "monto_efectivo" => $datos["monto_efectivo"],
            "monto_qr" => $datos["monto_qr"],
            "monto_total" => $monto_total,
            "fecha" => $datos["fecha"] ?? date("Y-m-d"),
            "hora" => $datos["hora"] ?? date("H:i:s"),
            "user_id" => Auth::user()->id,
        ]);

        $ingreso_producto = IngresoProducto::findOrFail($ingreso_pago->ingreso_producto_id);
        if ((float)$monto_total > (float)$ingreso_producto->saldo) {
            throw new Exception("El monto cancelado no puede ser mayor al saldo actual de $ingreso_producto->saldo");
        }

        // EGRESO CAJA
        $movimiento_caja = [
            "sucursal_id" => $ingreso_pago->sucursal_id,
            "almacen_id" => $ingreso_pago->almacen_id,
            "tipo" => "PAGO POR COMPRA DE PRODUCTOS",
            "modulo" => "IngresoPago",
            "registro_id" => $ingreso_pago->id,
            "monto_qr" => $ingreso_pago->monto_qr,
            "monto_efectivo" => $ingreso_pago->monto_efectivo,
            "tipo_movimiento" => "EGRESO",
            "tipo_pago" => "EFECTIVO",
            "descripcion" => "PAGO POR COMPRA DE PRODUCTOS",
        ];

        // SALDO
        $ingreso_producto = $ingreso_pago->ingreso_producto;

        // TOTAL PAGOS POSTERIORES
        $total_pagos = (float) $ingreso_producto->ingreso_pagos->sum("monto_total");

        // TOTAL CANCELADO: PAGO INICIAL + PAGOS POSTERIORES
        $total_cancelado =
            (float) $ingreso_producto->cancelado_efectivo +
            (float) $ingreso_producto->cancelado_qr +
            $total_pagos;

        // CALCULAR SALDO
        $nuevo_saldo = (float) $ingreso_producto->total - $total_cancelado;

        if ($nuevo_saldo < 0) {
            throw new Exception(
                "No se pudo realizar el registro porque el saldo calculado es menor a 0"
            );
        }

        $ingreso_producto->total_cancelado = $total_cancelado;
        $ingreso_producto->saldo = $nuevo_saldo;
        $ingreso_producto->save();

        $this->movimiento_caja_service->crear($movimiento_caja);

        // registrar accion
        $this->historialAccionService->registrarAccion($this->modulo, "CREACIÓN", "REGISTRO UN PAGO POR COMPRA DE PRODUCTOS", $ingreso_pago);

        return $ingreso_pago;
    }

    /**
     * Actualizar ingreso_pago
     *
     * @param array $datos
     * @param IngresoPago $ingreso_pago
     * @return IngresoPago
     */

    public function actualizar(array $datos, IngresoPago $ingreso_pago): IngresoPago
    {
        $old_ingreso_pago = clone $ingreso_pago;

        // VALIDAR MONTOS
        $monto_efectivo = (float) ($datos["monto_efectivo"] ?? 0);
        $monto_qr = (float) ($datos["monto_qr"] ?? 0);

        if ($monto_efectivo <= 0 && $monto_qr <= 0) {
            throw new Exception(
                "No puedes registrar EFECTIVO y QR con un valor menor o igual a 0"
            );
        }

        // CALCULAR TIPO DE PAGO
        $tipo_pago = "EFECTIVO";

        if ($monto_qr > 0) {
            $tipo_pago = "QR";
        }

        if ($monto_efectivo > 0 && $monto_qr > 0) {
            $tipo_pago = "EFECTIVO-QR";
        }

        $monto_total = $monto_efectivo + $monto_qr;

        // OBTENER INGRESO PRODUCTO
        $ingreso_producto = IngresoProducto::findOrFail(
            $ingreso_pago->ingreso_producto_id
        );

        // CALCULAR PAGOS POSTERIORES EXCLUYENDO EL PAGO ACTUAL
        $otros_pagos = IngresoPago::where(
            "ingreso_producto_id",
            $ingreso_producto->id
        )
            ->where("id", "!=", $ingreso_pago->id)
            ->sum("monto_total");

        // TOTAL PAGADO: PAGO INICIAL + OTROS PAGOS + NUEVO PAGO
        $total_pagado =
            (float) $ingreso_producto->cancelado_efectivo +
            (float) $ingreso_producto->cancelado_qr +
            (float) $otros_pagos +
            $monto_total;

        // VALIDAR QUE NO SUPERE EL TOTAL DE LA COMPRA
        if ($total_pagado > (float) $ingreso_producto->total) {
            throw new Exception(
                "El monto cancelado no puede ser mayor al total de la compra Bs. " .
                    number_format($ingreso_producto->total, 2)
            );
        }

        // ACTUALIZAR PAGO
        $ingreso_pago->update([
            "sucursal_id" => $datos["sucursal_id"],
            "almacen_id" => $datos["almacen_id"],
            "ingreso_producto_id" => $datos["ingreso_producto_id"],
            "proveedor_id" => $datos["proveedor_id"],
            "monto_efectivo" => $monto_efectivo,
            "monto_qr" => $monto_qr,
            "monto_total" => $monto_total,
            "fecha" => $datos["fecha"] ?? date("Y-m-d"),
            "hora" => $datos["hora"] ?? date("H:i:s"),
        ]);

        // RECARGAR RELACIÓN DE PAGOS
        $ingreso_producto->load("ingreso_pagos");

        // SUMAR PAGOS POSTERIORES
        $total_pagos_posteriores = (float) $ingreso_producto
            ->ingreso_pagos
            ->sum("monto_total");

        // TOTAL CANCELADO: PAGO INICIAL + PAGOS POSTERIORES
        $total_cancelado =
            (float) $ingreso_producto->cancelado_efectivo +
            (float) $ingreso_producto->cancelado_qr +
            $total_pagos_posteriores;

        // ACTUALIZAR SALDO
        $ingreso_producto->total_cancelado = $total_cancelado;

        $ingreso_producto->saldo =
            (float) $ingreso_producto->total - $total_cancelado;

        if ($ingreso_producto->saldo < 0) {
            throw new Exception(
                "No se pudo realizar el registro porque el saldo calculado es menor a 0"
            );
        }

        $ingreso_producto->save();

        // DATOS MOVIMIENTO CAJA
        $datos_movimiento_caja = [
            "sucursal_id" => $ingreso_pago->sucursal_id,
            "almacen_id" => $ingreso_pago->almacen_id,
            "tipo" => "PAGO POR COMPRA DE PRODUCTOS",
            "modulo" => "IngresoPago",
            "registro_id" => $ingreso_pago->id,
            "monto_qr" => $ingreso_pago->monto_qr,
            "monto_efectivo" => $ingreso_pago->monto_efectivo,
            "tipo_movimiento" => "EGRESO",
            "descripcion" => "PAGO POR COMPRA DE PRODUCTOS",
        ];

        // ACTUALIZAR MOVIMIENTO DE CAJA
        $movimiento_caja = MovimientoCaja::where("registro_id", $ingreso_pago->id)
            ->where("modulo", "IngresoPago")
            ->where("tipo", "PAGO POR COMPRA DE PRODUCTOS")
            ->firstOrFail();

        $this->movimiento_caja_service->actualizar(
            $datos_movimiento_caja,
            $movimiento_caja
        );

        // REGISTRAR ACCIÓN
        $this->historialAccionService->registrarAccion(
            $this->modulo,
            "MODIFICACIÓN",
            "ACTUALIZÓ UN PAGO POR COMPRA DE PRODUCTOS",
            $old_ingreso_pago,
            $ingreso_pago->withoutRelations()
        );

        return $ingreso_pago;
    }


    /**
     * Eliminar ingreso_pago
     *
     * @param IngresoPago $ingreso_pago
     * @return boolean
     */
    public function eliminar(IngresoPago $ingreso_pago): bool|Exception
    {
        $old_ingreso_pago = clone $ingreso_pago;
        $ingreso_producto = $ingreso_pago->ingreso_producto;

        $cancelado = $ingreso_pago->ingreso_producto->total_cancelado;
        $monto_total_cancelado = IngresoPago::where("id", "!=", $ingreso_pago->id)
            ->where("ingreso_producto_id", $ingreso_pago->ingreso_producto_id)
            ->sum("monto_total");
        $monto_total_cancelado = (float)$monto_total_cancelado + $cancelado;
        $ingreso_producto->saldo = (float)$ingreso_producto->total - (float)$monto_total_cancelado;
        $ingreso_producto->save();

        $movimiento_caja = MovimientoCaja::where("registro_id", $ingreso_pago->id)
            ->where("modulo", "IngresoPago")
            ->where("tipo", "PAGO POR COMPRA DE PRODUCTOS")
            ->get()->first();
        $this->movimiento_caja_service->eliminar($movimiento_caja, false);
        $ingreso_pago->delete();

        // registrar accion
        $this->historialAccionService->registrarAccion($this->modulo, "ELIMINACIÓN", "ELIMINÓ UN PAGO POR COMPRA DE PRODUCTOS", $old_ingreso_pago, null);

        return true;
    }
}
