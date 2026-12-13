<?php

namespace App\Services;

use App\Models\Almacen;
use App\Models\Producto;
use App\Models\SalidaDetalle;
use App\Services\HistorialAccionService;
use App\Models\SalidaProducto;
use App\Models\TipoSalida;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class SalidaProductoService
{
    private $modulo = "SALIDA DE PRODUCTOS";

    public function __construct(
        private  CargarArchivoService $cargarArchivoService,
        private HistorialAccionService $historialAccionService,
        private KardexProductoService $kardex_producto_service
    ) {}

    public function listado(): Collection
    {
        $salida_productos = SalidaProducto::select("salida_productos.*")->get();
        return $salida_productos;
    }
    /**
     * Lista de salida_productos paginado con filtros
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
        $salida_productos = SalidaProducto::with([
            "sucursal:id,nombre",
            "almacen:id,nombre",
            "tipo_salida:id,nombre",
            "user:id,nombre,paterno,materno",
        ])
            ->select("salida_productos.*");

        // Filtros exactos
        foreach ($columnsFilter as $key => $value) {
            if (!is_null($value)) {
                $salida_productos->where("salida_productos.$key", $value);
            }
        }

        // Filtros por rango
        foreach ($columnsBetweenFilter as $key => $value) {
            if (isset($value[0], $value[1])) {
                $salida_productos->whereBetween("salida_productos.$key", $value);
            }
        }

        // Búsqueda en múltiples columnas con LIKE
        if (!empty($search) && !empty($columnsSerachLike)) {
            $salida_productos->where(function ($query) use ($search, $columnsSerachLike) {
                foreach ($columnsSerachLike as $col) {
                    $query->orWhere("$col", "LIKE", "%$search%");
                }
            });
        }

        // Ordenamiento
        foreach ($orderBy as $value) {
            if (isset($value[0], $value[1])) {
                $salida_productos->orderBy($value[0], $value[1]);
            }
        }


        $salida_productos = $salida_productos->paginate($length, ['*'], 'page', $page);
        return $salida_productos;
    }

    /**
     * Crear salida_producto
     *
     * @param array $datos
     * @return SalidaProducto
     */
    public function crear(array $datos): SalidaProducto
    {
        $almacen = Almacen::findOrFail($datos["almacen_id"]);

        $fecha_actual = Carbon::now("America/La_Paz")->format("Y-m-d");
        $hora_actual = Carbon::now("America/La_Paz")->format("H:i:s");

        $salida_producto = SalidaProducto::create([
            "sucursal_id" => $almacen->sucursal_id,
            "almacen_id" => $almacen->id,
            "tipo_salida_id" => $datos["tipo_salida_id"],
            "cantidad" => $datos["cantidad"],
            "descripcion" => mb_strtoupper($datos["descripcion"]) ?? NULL,
            "fecha" => $datos["fecha"] ?? $fecha_actual,
            "hora" => $datos["hora"] ?? NULL,
            "fecha_registro" => $fecha_actual,
            "user_id" => Auth::user()->id,
        ]);

        foreach ($datos["salida_detalles"] as $item) {
            $dato_salida_detalle = [
                "salida_producto_id" => $salida_producto->id,
                "tipo_salida_id" => $item["tipo_salida_id"],
                "producto_id" => $item["producto_id"],
                "cantidad" => $item["cantidad"],
            ];

            $salida_detalle = SalidaDetalle::create($dato_salida_detalle);
            $producto = Producto::findOrFail($salida_detalle->producto_id);
            $tipo_salida = TipoSalida::findOrFail($salida_detalle->tipo_salida_id);
            // REGISTRAR EGRESO STOCK
            $this->kardex_producto_service->registrarMovimiento(
                $salida_producto->sucursal_id,
                $salida_producto->almacen_id,
                "SALIDA DE PRODUCTO",
                "EGRESO",
                $salida_detalle->id,
                $producto,
                $salida_detalle->cantidad,
                $producto->precio_compra,
                $tipo_salida->nombre,
                "SalidaDetalle",
                $salida_detalle->id
            );
        }

        // registrar accion
        $this->historialAccionService->registrarAccion($this->modulo, "CREACIÓN", "REGISTRO UNA SALIDA DE PRODUCTOS", $salida_producto, null, ["salida_detalles"]);

        return $salida_producto;
    }

    /**
     * Actualizar salida_producto
     *
     * @param array $datos
     * @param SalidaProducto $salida_producto
     * @return SalidaProducto
     */

    public function actualizar(array $datos, SalidaProducto $salida_producto): SalidaProducto
    {
        $old_salida_producto = clone $salida_producto;

        $almacen = Almacen::findOrFail($datos["almacen_id"]);

        $fecha_actual = Carbon::now("America/La_Paz")->format("Y-m-d");

        $cambio_almacen = $old_salida_producto->almacen_id != $almacen->id;

        $salida_producto->update([
            "sucursal_id" => $almacen->sucursal_id,
            "almacen_id" => $almacen->id,
            "tipo_salida_id" => $datos["tipo_salida_id"],
            "cantidad" => $datos["cantidad"],
            "descripcion" => mb_strtoupper($datos["descripcion"] ?? ""),
            "fecha" => $datos["fecha"] ?? $fecha_actual,
            "hora" => $datos["hora"] ?? NULL,
            "user_id" => Auth::user()->id,
        ]);

        // SI CAMBIÓ EL ALMACÉN, RESTABLECER TODO EL STOCK ANTERIOR
        if ($cambio_almacen) {

            $old_detalles = SalidaDetalle::where("salida_producto_id", $old_salida_producto->id)->get();

            foreach ($old_detalles as $old_detalle) {

                $producto = Producto::findOrFail($old_detalle->producto_id);
                $tipo_salida = TipoSalida::findOrFail($old_detalle->tipo_salida_id);

                // REGISTRAR INGRESO STOCK AL ALMACÉN ANTERIOR
                $this->kardex_producto_service->registrarMovimiento(
                    $old_salida_producto->sucursal_id,
                    $old_salida_producto->almacen_id,
                    "SALIDA DE PRODUCTO",
                    "INGRESO",
                    NULL,
                    $producto,
                    $old_detalle->cantidad,
                    $producto->precio_compra,
                    "INGRESO POR MODIFICACIÓN DE SALIDA",
                    "SalidaDetalle",
                    $old_detalle->id
                );
            }

            // ELIMINAR DETALLES ANTERIORES
            SalidaDetalle::where("salida_producto_id", $salida_producto->id)->delete();

            // REGISTRAR NUEVOS EGRESOS EN EL NUEVO ALMACÉN
            foreach ($datos["salida_detalles"] as $item) {

                $salida_detalle = SalidaDetalle::create([
                    "salida_producto_id" => $salida_producto->id,
                    "tipo_salida_id" => $item["tipo_salida_id"],
                    "producto_id" => $item["producto_id"],
                    "cantidad" => $item["cantidad"],
                ]);

                $producto = Producto::findOrFail($salida_detalle->producto_id);
                $tipo_salida = TipoSalida::findOrFail($salida_detalle->tipo_salida_id);

                // VERIFICAR STOCK
                $verifica_stock = $this->producto_service->verificaStockCantidad(
                    $salida_producto->sucursal_id,
                    $salida_producto->almacen_id,
                    $producto->id,
                    $salida_detalle->cantidad
                );

                if (!$verifica_stock[0]) {
                    throw new Exception("Stock insuficiente para el producto $producto->nombre. Disponible: $verifica_stock[1]");
                }

                // REGISTRAR EGRESO STOCK
                $this->kardex_producto_service->registrarMovimiento(
                    $salida_producto->sucursal_id,
                    $salida_producto->almacen_id,
                    "SALIDA DE PRODUCTO",
                    "EGRESO",
                    NULL,
                    $producto,
                    $salida_detalle->cantidad,
                    $producto->precio_compra,
                    $tipo_salida->nombre,
                    "SalidaDetalle",
                    $salida_detalle->id
                );
            }
        } else {

            // ACTUALIZAR DETALLES SIN CAMBIO DE ALMACÉN
            foreach ($datos["salida_detalles"] as $item) {

                $producto = Producto::findOrFail($item["producto_id"]);
                $tipo_salida = TipoSalida::findOrFail($item["tipo_salida_id"]);

                $datos_salida_detalle = [
                    "salida_producto_id" => $salida_producto->id,
                    "tipo_salida_id" => $item["tipo_salida_id"],
                    "producto_id" => $item["producto_id"],
                    "cantidad" => $item["cantidad"],
                ];

                if ($item["id"] == 0) {

                    // CREAR
                    $salida_detalle = SalidaDetalle::create($datos_salida_detalle);

                    // VERIFICAR STOCK
                    $verifica_stock = $this->producto_service->verificaStockCantidad(
                        $salida_producto->sucursal_id,
                        $salida_producto->almacen_id,
                        $producto->id,
                        $item["cantidad"]
                    );

                    if (!$verifica_stock[0]) {
                        throw new Exception("Stock insuficiente para el producto $producto->nombre. Disponible: $verifica_stock[1]");
                    }

                    // REGISTRAR EGRESO STOCK
                    $this->kardex_producto_service->registrarMovimiento(
                        $salida_producto->sucursal_id,
                        $salida_producto->almacen_id,
                        "SALIDA DE PRODUCTO",
                        "EGRESO",
                        NULL,
                        $producto,
                        $salida_detalle->cantidad,
                        $producto->precio_compra,
                        $tipo_salida->nombre,
                        "SalidaDetalle",
                        $salida_detalle->id
                    );
                } else {

                    $salida_detalle = SalidaDetalle::findOrFail($item["id"]);

                    if ($item["cantidad"] != $item["cantidad_aux"]) {

                        // REGISTRAR INGRESO STOCK POR MODIFICACIÓN
                        $this->kardex_producto_service->registrarMovimiento(
                            $old_salida_producto->sucursal_id,
                            $old_salida_producto->almacen_id,
                            "SALIDA DE PRODUCTO",
                            "INGRESO",
                            NULL,
                            $producto,
                            $salida_detalle->cantidad,
                            $producto->precio_compra,
                            "INGRESO POR MODIFICACIÓN DE SALIDA",
                            "SalidaDetalle",
                            $salida_detalle->id
                        );

                        $salida_detalle->update($datos_salida_detalle);

                        // VERIFICAR STOCK
                        $verifica_stock = $this->producto_service->verificaStockCantidad(
                            $salida_producto->sucursal_id,
                            $salida_producto->almacen_id,
                            $producto->id,
                            $salida_detalle->cantidad
                        );

                        if (!$verifica_stock[0]) {
                            throw new Exception("Stock insuficiente para el producto $producto->nombre. Disponible: $verifica_stock[1]");
                        }

                        // REGISTRAR EGRESO STOCK
                        $this->kardex_producto_service->registrarMovimiento(
                            $salida_producto->sucursal_id,
                            $salida_producto->almacen_id,
                            "SALIDA DE PRODUCTO",
                            "EGRESO",
                            NULL,
                            $producto,
                            $salida_detalle->cantidad,
                            $producto->precio_compra,
                            $tipo_salida->nombre,
                            "SalidaDetalle",
                            $salida_detalle->id
                        );
                    }
                }
            }
        }

        // ELIMINADOS
        if (isset($datos["eliminados"])) {
            foreach ($datos["eliminados"] as $id) {

                $salida_detalle = SalidaDetalle::findOrFail($id);

                $producto = Producto::findOrFail($salida_detalle->producto_id);

                // REGISTRAR INGRESO STOCK POR ELIMINACIÓN
                $this->kardex_producto_service->registrarMovimiento(
                    $old_salida_producto->sucursal_id,
                    $old_salida_producto->almacen_id,
                    "SALIDA DE PRODUCTO",
                    "INGRESO",
                    NULL,
                    $producto,
                    $salida_detalle->cantidad,
                    $producto->precio_compra,
                    "INGRESO POR MODIFICACIÓN DE SALIDA",
                    "SalidaDetalle",
                    $salida_detalle->id
                );

                // ELIMINAR DETALLE
                $salida_detalle->delete();
            }
        }


        // REGISTRAR ACCIÓN
        $this->historialAccionService->registrarAccion(
            $this->modulo,
            "MODIFICACIÓN",
            "ACTUALIZÓ UNA SALIDA DE PRODUCTOS",
            $old_salida_producto,
            $salida_producto->withoutRelations()
        );

        return $salida_producto;
    }


    /**
     * Eliminar salida_producto
     *
     * @param SalidaProducto $salida_producto
     * @return boolean
     */

    public function eliminar(SalidaProducto $salida_producto): bool|Exception
    {
        $old_salida_producto = clone $salida_producto;

        // RESTABLECER STOCK DE TODOS LOS DETALLES
        $salida_detalles = SalidaDetalle::where("salida_producto_id", $salida_producto->id)->get();

        foreach ($salida_detalles as $salida_detalle) {

            $producto = Producto::findOrFail($salida_detalle->producto_id);

            // REGISTRAR INGRESO STOCK POR ELIMINACIÓN
            $this->kardex_producto_service->registrarMovimiento(
                $old_salida_producto->sucursal_id,
                $old_salida_producto->almacen_id,
                "SALIDA DE PRODUCTO",
                "INGRESO",
                NULL,
                $producto,
                $salida_detalle->cantidad,
                $producto->precio_compra,
                "INGRESO POR ELIMINACIÓN DE SALIDA",
                "SalidaDetalle",
                $salida_detalle->id
            );

            // ELIMINAR DETALLE
            $salida_detalle->delete();
        }

        // ELIMINAR SALIDA
        $salida_producto->delete();

        // REGISTRAR ACCIÓN
        $this->historialAccionService->registrarAccion(
            $this->modulo,
            "ELIMINACIÓN",
            "ELIMINÓ UNA SALIDA DE PRODUCTOS",
            $old_salida_producto,
            $salida_producto
        );

        return true;
    }
}
