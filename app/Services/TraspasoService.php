<?php

namespace App\Services;

use App\Models\Almacen;
use App\Models\Producto;
use App\Services\HistorialAccionService;
use App\Models\Traspaso;
use App\Models\TraspasoDetalle;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Exception;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class TraspasoService
{
    private $modulo = "TRASPASOS DE PRODUCTOS";

    public function __construct(
        private  CargarArchivoService $cargarArchivoService,
        private HistorialAccionService $historialAccionService,
        private KardexProductoService $kardex_producto_service
    ) {}

    public function listado(): Collection
    {
        $traspasos = Traspaso::select("traspasos.*");

        if (Auth::user()->tipo != 'ADMINISTRACIÓN') {
            $traspasos->where("sucursal_id", Auth::user()->sucursal_id);
        }

        $traspasos = $traspasos->get();
        return $traspasos;
    }
    /**
     * Lista de traspasos paginado con filtros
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
        $almacen_id,
        $fecha_ini,
        $fecha_fin,
        array $orderBy = []
    ): LengthAwarePaginator {
        $traspasos = Traspaso::with([
            "sucursal_origen:id,nombre",
            "almacen_origen:id,nombre",
            "sucursal_destino:id,nombre",
            "almacen_destino:id,nombre",
            "user:id,nombre,paterno,materno"
        ])
            ->select("traspasos.*");

        if (Auth::user()->tipo != 'ADMINISTRACIÓN') {
            $traspasos->where("sucursal_id", Auth::user()->sucursal_id);
        }

        // Búsqueda en múltiples columnas con LIKE
        if (!empty($search) && !empty($columnsSerachLike)) {
            $traspasos->where(function ($query) use ($search, $columnsSerachLike) {
                foreach ($columnsSerachLike as $col) {
                    $query->orWhere("$col", "LIKE", "%$search%");
                }
            });
        }

        $traspasos->when($fecha_ini && $fecha_fin, function ($q) use ($fecha_ini, $fecha_fin) {
            $q->whereBetween("fecha", [$fecha_ini, $fecha_fin]);
        });

        $traspasos->when($almacen_id, function ($q) use ($almacen_id) {
            $q->where(function ($q2) use ($almacen_id) {
                $q2->orWhere("almacen_origen_id", $almacen_id);
                $q2->orWhere("almacen_destino_id", $almacen_id);
            });
        });

        // Ordenamiento
        foreach ($orderBy as $value) {
            if (isset($value[0], $value[1])) {
                $traspasos->orderBy($value[0], $value[1]);
            }
        }


        $traspasos = $traspasos->paginate($length, ['*'], 'page', $page);
        return $traspasos;
    }

    /**
     * Crear traspaso
     *
     * @param array $datos
     * @return Traspaso
     */
    public function crear(array $datos): Traspaso
    {
        $almacen_origen = Almacen::findOrFail($datos["almacen_origen_id"]);
        $almacen_destino = Almacen::findOrFail($datos["almacen_destino_id"]);

        $fecha_actual = Carbon::now("America/La_Paz")->format("Y-m-d");
        $hora_actual = Carbon::now("America/La_Paz")->format("H:i:s");
        $traspaso = Traspaso::create([
            "sucursal_origen_id" => $almacen_origen->sucursal_id,
            "almacen_origen_id" => $almacen_origen->id,
            "sucursal_destino_id" => $almacen_destino->sucursal_id,
            "almacen_destino_id" => $almacen_destino->id,
            "cantidad" => $datos["cantidad"],
            "descripcion" => mb_strtoupper($datos["descripcion"]) ?? NULL,
            "fecha" => $datos["fecha"] ?? $fecha_actual,
            "hora" => $datos["hora"] ?? NULL,
            "fecha_tras" => $datos["fecha_tras"] ?? NULL,
            "hora_tras" => $datos["hora_tras"] ?? NULL,
            "fecha_registro" => $fecha_actual,
            "user_id" => Auth::user()->id,
        ]);

        foreach ($datos["traspaso_detalles"] as $item) {
            $dato_traspaso_detalle = [
                "traspaso_id" => $traspaso->id,
                "producto_id" => $item["producto_id"],
                "cantidad" => $item["cantidad"],
            ];

            $traspaso_detalle = TraspasoDetalle::create($dato_traspaso_detalle);
            $producto = Producto::findOrFail($traspaso_detalle->producto_id);

            // REGISTRAR EGRESO STOCK SUCURSAL ORIGEN
            $this->kardex_producto_service->registrarMovimiento(
                $traspaso->sucursal_origen_id,
                $traspaso->almacen_origen_id,
                "TRASPASO DE PRODUCTOS",
                "EGRESO",
                NULL,
                $producto,
                $traspaso_detalle->cantidad,
                $producto->precio_compra,
                $traspaso->descripcion,
                "TraspasoDetalle",
                $traspaso_detalle->id
            );

            // REGISTRAR INGRESO STOCK SUCURSAL DESTINO
            $this->kardex_producto_service->registrarMovimiento(
                $traspaso->sucursal_destino_id,
                $traspaso->almacen_destino_id,
                "TRASPASO DE PRODUCTOS",
                "INGRESO",
                NULL,
                $producto,
                $traspaso_detalle->cantidad,
                $producto->precio_compra,
                $traspaso->descripcion,
                "TraspasoDetalle",
                $traspaso_detalle->id
            );
        }

        // registrar accion
        $this->historialAccionService->registrarAccion($this->modulo, "CREACIÓN", "REGISTRO UN TRASPASO DE PRODUCTOS DE " . $almacen_origen->nombre . " A " . $almacen_destino->nombre, $traspaso, null, ["traspaso_detalles"]);

        return $traspaso;
    }

    /**
     * Actualizar traspaso
     *
     * @param array $datos
     * @param Traspaso $traspaso
     * @return Traspaso
     */
    public function actualizar(array $datos, Traspaso $traspaso): Traspaso
    {
        $old_traspaso = clone $traspaso;
        $old_traspaso = $old_traspaso->loadMissing(["traspaso_detalles"]);
        $almacen_origen = Almacen::findOrFail($datos["almacen_origen_id"]);
        $almacen_destino = Almacen::findOrFail($datos["almacen_destino_id"]);

        $fecha_actual = Carbon::now("America/La_Paz")->format("Y-m-d");
        $hora_actual = Carbon::now("America/La_Paz")->format("H:i:s");
        $datos_update = [
            "sucursal_origen_id" => $almacen_origen->sucursal_id,
            "almacen_origen_id" => $almacen_origen->id,
            "sucursal_destino_id" => $almacen_destino->sucursal_id,
            "almacen_destino_id" => $almacen_destino->id,
            "cantidad" => $datos["cantidad"],
            "descripcion" => mb_strtoupper($datos["descripcion"]) ?? NULL,
            "fecha" => $datos["fecha"] ?? $fecha_actual,
            "hora" => $datos["hora"] ?? NULL,
            "fecha_tras" => $datos["fecha_tras"] ?? NULL,
            "hora_tras" => $datos["hora_tras"] ?? NULL,
        ];
        $traspaso->update($datos_update);

        foreach ($datos["traspaso_detalles"] as $item) {

            $dato_traspaso_detalle = [
                "traspaso_id" => $traspaso->id,
                "producto_id" => $item["producto_id"],
                "cantidad" => $item["cantidad"],
            ];

            /* DETALLE NUEVO */
            if ($item["id"] == 0) {

                $traspaso_detalle = TraspasoDetalle::create(
                    $dato_traspaso_detalle
                );

                $producto = Producto::findOrFail(
                    $traspaso_detalle->producto_id
                );

                // REGISTRAR EGRESO EN ALMACÉN DE ORIGEN
                $this->kardex_producto_service->registrarMovimiento(
                    $traspaso->sucursal_origen_id,
                    $traspaso->almacen_origen_id,
                    "TRASPASO DE PRODUCTOS",
                    "EGRESO",
                    NULL,
                    $producto,
                    $traspaso_detalle->cantidad,
                    $producto->precio_compra,
                    $traspaso->descripcion,
                    "TraspasoDetalle",
                    $traspaso_detalle->id
                );

                // REGISTRAR INGRESO EN ALMACÉN DE DESTINO
                $this->kardex_producto_service->registrarMovimiento(
                    $traspaso->sucursal_destino_id,
                    $traspaso->almacen_destino_id,
                    "TRASPASO DE PRODUCTOS",
                    "INGRESO",
                    NULL,
                    $producto,
                    $traspaso_detalle->cantidad,
                    $producto->precio_compra,
                    $traspaso->descripcion,
                    "TraspasoDetalle",
                    $traspaso_detalle->id
                );

                continue;
            }

            /* DETALLE EXISTENTE */
            $traspaso_detalle = TraspasoDetalle::with("producto")
                ->where("traspaso_id", $traspaso->id)
                ->findOrFail($item["id"]);

            /*
            |--------------------------------------------------------------------------
            | Guardar los valores anteriores antes de actualizar
            |--------------------------------------------------------------------------
            */

            $producto_anterior = $traspaso_detalle->producto;

            $producto_id_anterior = (int) $traspaso_detalle->producto_id;
            $producto_id_nuevo = (int) $item["producto_id"];

            $cantidad_anterior = (float) $traspaso_detalle->cantidad;
            $cantidad_nueva = (float) $item["cantidad"];

            /*
            |--------------------------------------------------------------------------
            | Validar cambios del detalle y del traspaso
            |--------------------------------------------------------------------------
            */

            $producto_modificado =
                $producto_id_anterior != $producto_id_nuevo;

            $cantidad_modificada =
                $cantidad_anterior != $cantidad_nueva;

            $sucursal_origen_modificada =
                $old_traspaso->sucursal_origen_id != $traspaso->sucursal_origen_id;

            $almacen_origen_modificado =
                $old_traspaso->almacen_origen_id != $traspaso->almacen_origen_id;

            $sucursal_destino_modificada =
                $old_traspaso->sucursal_destino_id != $traspaso->sucursal_destino_id;

            $almacen_destino_modificado =
                $old_traspaso->almacen_destino_id != $traspaso->almacen_destino_id;

            $kardex_modificado =
                $producto_modificado ||
                $cantidad_modificada ||
                $sucursal_origen_modificada ||
                $almacen_origen_modificado ||
                $sucursal_destino_modificada ||
                $almacen_destino_modificado;

            /*
            |--------------------------------------------------------------------------
            | Si no cambió producto, cantidad, sucursal ni almacenes,
            | no se actualiza el kardex
            |--------------------------------------------------------------------------
            */

            if (!$kardex_modificado) {
                continue;
            }
            /*
            |--------------------------------------------------------------------------
            | Revertir EGRESO anterior del almacén de origen
            |--------------------------------------------------------------------------
            */
            $this->kardex_producto_service->registrarMovimiento(
                $old_traspaso->sucursal_origen_id,
                $old_traspaso->almacen_origen_id,
                "TRASPASO DE PRODUCTOS",
                "INGRESO",
                NULL,
                $producto_anterior,
                $cantidad_anterior,
                $producto_anterior->precio_compra,
                "INGRESO POR MODIFICACIÓN DE TRASPASO",
                "TraspasoDetalle",
                $traspaso_detalle->id
            );

            /*
            |--------------------------------------------------------------------------
            | Revertir INGRESO anterior del almacén de destino
            |--------------------------------------------------------------------------
            */
            $this->kardex_producto_service->registrarMovimiento(
                $old_traspaso->sucursal_destino_id,
                $old_traspaso->almacen_destino_id,
                "TRASPASO DE PRODUCTOS",
                "EGRESO",
                NULL,
                $producto_anterior,
                $cantidad_anterior,
                $producto_anterior->precio_compra,
                "EGRESO POR MODIFICACIÓN DE TRASPASO",
                "TraspasoDetalle",
                $traspaso_detalle->id
            );

            /*
            |--------------------------------------------------------------------------
            | Actualizar el detalle
            |--------------------------------------------------------------------------
            */

            $traspaso_detalle->update($dato_traspaso_detalle);

            $traspaso_detalle->refresh();

            $producto = Producto::findOrFail(
                $traspaso_detalle->producto_id
            );

            /*
            |--------------------------------------------------------------------------
            | Registrar nuevo EGRESO en el almacén de origen actual
            |--------------------------------------------------------------------------
            */

            $this->kardex_producto_service->registrarMovimiento(
                $traspaso->sucursal_origen_id,
                $traspaso->almacen_origen_id,
                "TRASPASO DE PRODUCTOS",
                "EGRESO",
                NULL,
                $producto,
                $traspaso_detalle->cantidad,
                $producto->precio_compra,
                $traspaso->descripcion,
                "TraspasoDetalle",
                $traspaso_detalle->id
            );

            /*
            |--------------------------------------------------------------------------
            | Registrar nuevo INGRESO en el almacén de destino actual
            |--------------------------------------------------------------------------
            */
            $this->kardex_producto_service->registrarMovimiento(
                $traspaso->sucursal_destino_id,
                $traspaso->almacen_destino_id,
                "TRASPASO DE PRODUCTOS",
                "INGRESO",
                NULL,
                $producto,
                $traspaso_detalle->cantidad,
                $producto->precio_compra,
                $traspaso->descripcion,
                "TraspasoDetalle",
                $traspaso_detalle->id
            );
        }


        /*
        |--------------------------------------------------------------------------
        | DETALLES ELIMINADOS
        |--------------------------------------------------------------------------
        */

        if (isset($datos["eliminados"])) {

            foreach ($datos["eliminados"] as $id) {

                $traspaso_detalle = TraspasoDetalle::with("producto")
                    ->where("traspaso_id", $traspaso->id)
                    ->findOrFail($id);

                $producto = $traspaso_detalle->producto;

                /*
                |--------------------------------------------------------------------------
                | Revertir EGRESO anterior del almacén de origen
                |--------------------------------------------------------------------------
                */

                $this->kardex_producto_service->registrarMovimiento(
                    $old_traspaso->sucursal_origen_id,
                    $old_traspaso->almacen_origen_id,
                    "TRASPASO DE PRODUCTOS",
                    "INGRESO",
                    NULL,
                    $producto,
                    $traspaso_detalle->cantidad,
                    $producto->precio_compra,
                    "INGRESO POR ELIMINACIÓN DE TRASPASO",
                    "TraspasoDetalle",
                    $traspaso_detalle->id
                );

                /*
                |--------------------------------------------------------------------------
                | Revertir INGRESO anterior del almacén de destino
                |--------------------------------------------------------------------------
                */

                $this->kardex_producto_service->registrarMovimiento(
                    $old_traspaso->sucursal_destino_id,
                    $old_traspaso->almacen_destino_id,
                    "TRASPASO DE PRODUCTOS",
                    "EGRESO",
                    NULL,
                    $producto,
                    $traspaso_detalle->cantidad,
                    $producto->precio_compra,
                    "EGRESO POR ELIMINACIÓN DE TRASPASO",
                    "TraspasoDetalle",
                    $traspaso_detalle->id
                );

                /*
                |--------------------------------------------------------------------------
                | Eliminar detalle
                |--------------------------------------------------------------------------
                */

                $traspaso_detalle->delete();
            }
        }
        // registrar accion
        $this->historialAccionService->registrarAccion($this->modulo, "MODIFICACIÓN", "ACTUALIZÓ UN TRASPASO DE PRODUCTOS", $old_traspaso, $traspaso->withoutRelations());

        return $traspaso;
    }

    /**
     * Eliminar traspaso
     *
     * @param Traspaso $traspaso
     * @return boolean
     */

    public function eliminar(Traspaso $traspaso): bool|Exception
    {
        $old_traspaso = clone $traspaso;
        $old_traspaso = $old_traspaso->loadMissing(["traspaso_detalles.producto"]);

        // RESTABLECER MOVIMIENTOS DE KARDEX
        foreach ($old_traspaso->traspaso_detalles as $traspaso_detalle) {

            $producto = $traspaso_detalle->producto;

            /*
        |--------------------------------------------------------------------------
        | Revertir EGRESO anterior del almacén de origen
        |--------------------------------------------------------------------------
        */

            // REGISTRAR INGRESO EN ALMACÉN DE ORIGEN
            $this->kardex_producto_service->registrarMovimiento(
                $old_traspaso->sucursal_origen_id,
                $old_traspaso->almacen_origen_id,
                "TRASPASO DE PRODUCTOS",
                "INGRESO",
                NULL,
                $producto,
                $traspaso_detalle->cantidad,
                $producto->precio_compra,
                "INGRESO POR ELIMINACIÓN DE TRASPASO",
                "TraspasoDetalle",
                $traspaso_detalle->id
            );

            /*
        |--------------------------------------------------------------------------
        | Revertir INGRESO anterior del almacén de destino
        |--------------------------------------------------------------------------
        */

            // REGISTRAR EGRESO EN ALMACÉN DE DESTINO
            $this->kardex_producto_service->registrarMovimiento(
                $old_traspaso->sucursal_destino_id,
                $old_traspaso->almacen_destino_id,
                "TRASPASO DE PRODUCTOS",
                "EGRESO",
                NULL,
                $producto,
                $traspaso_detalle->cantidad,
                $producto->precio_compra,
                "EGRESO POR ELIMINACIÓN DE TRASPASO",
                "TraspasoDetalle",
                $traspaso_detalle->id
            );

            // ELIMINAR DETALLE
            $traspaso_detalle->delete();
        }

        // ELIMINAR TRASPASO
        $traspaso->delete();

        // REGISTRAR ACCIÓN
        $this->historialAccionService->registrarAccion(
            $this->modulo,
            "ELIMINACIÓN",
            "ELIMINÓ UN TRASPASO DE PRODUCTOS",
            $old_traspaso,
            $traspaso
        );

        return true;
    }
}
