<?php

namespace App\Http\Controllers;

use App\Services\AlmacenService;
use App\Services\KardexProductoService;
use App\Services\ProductoService;
use App\Services\UserService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as ResponseInertia;

class KardexProductoController extends Controller
{
    public function __construct(
        private KardexProductoService $kardex_producto_service,
        private UserService $user_service,
        private AlmacenService $almacen_service,
    ) {}

    /**
     * Página index
     *
     * @return Response
     */
    public function index(): ResponseInertia
    {

        $almacens = $this->almacen_service->listado(1);
        $usuarios = $this->user_service->listado(1, [
            'id',
            'usuario',
            'nombre',
            'paterno',
            'materno',
            'ci',
            'ci_exp',
            'role_id',
            'sucursal_id',
            'sucursal_todos',
            'status'
        ], [
            'password',
            'remember_token',
            'foto_b64',
            'url_foto',
            'full_ci',
            'fecha_registro_t',
            'usuario_abrev'
        ]);

        return Inertia::render("Admin/KardexProductos/Index", [
            "almacens" => $almacens,
            "usuarios" => $usuarios,
        ]);
    }
}
