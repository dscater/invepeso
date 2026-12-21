<?php

namespace App\Http\Controllers;

use App\Models\Configuracion;
use App\Models\KardexProducto;
use App\Services\AlmacenService;
use App\Services\KardexProductoService;
use App\Services\ProductoService;
use App\Services\UserService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as ResponseInertia;
use App\Services\ReporteServiceTcpdf;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class KardexProductoController extends Controller
{

    public $titulo = [
        'font' => [
            'bold' => true,
            'size' => 12,
            'family' => 'Times New Roman'
        ],
        'borders' => [
            'allBorders' => [
                'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_NONE,
            ],
        ],
    ];

    public $textoBold = [
        'font' => [
            'bold' => true,
            'size' => 10,
        ],
    ];

    public $headerTabla = [
        'font' => [
            'bold' => true,
            'size' => 10,
            'color' => ['argb' => 'ffffff'],
        ],
        'alignment' => [
            'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
        ],
        'borders' => [
            'allBorders' => [
                'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
            ],
        ],
        'fill' => [
            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
            'color' => ['rgb' => '203764']
        ],
    ];

    public $headerTablaRed = [
        'font' => [
            'bold' => true,
            'size' => 10,
            'color' => ['argb' => 'ffffff'],
        ],
        'alignment' => [
            'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
        ],
        'borders' => [
            'allBorders' => [
                'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
            ],
        ],
        'fill' => [
            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
            'color' => ['rgb' => 'f02222']
        ],
    ];

    public $headerTabla2 = [
        'font' => [
            'bold' => true,
            'size' => 10,
            'color' => ['argb' => '000000'],
        ],
        'alignment' => [
            'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
        ],
        'borders' => [
            'allBorders' => [
                'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
            ],
        ],
    ];

    public $bodyTabla = [
        'font' => [
            'size' => 10,
        ],
        'alignment' => [
            'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
            // 'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
        ],
        'borders' => [
            'allBorders' => [
                'borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN,
            ],
        ],
    ];

    public $textLeft = [
        'alignment' => [
            'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_LEFT,
        ],
    ];

    public $textRight = [
        'alignment' => [
            'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_RIGHT,
        ],
    ];

    public $textCenter = [
        'alignment' => [
            'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
        ],
    ];

    public $bg0 = [
        'fill' => [
            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
            'color' => ['rgb' => 'cff3f3']
        ],
    ];

    public $bg1 = [
        'fill' => [
            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
            'color' => ['rgb' => 'ffe9ff']
        ],
    ];

    public $bg2 = [
        'fill' => [
            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
            'color' => ['rgb' => 'f7ffe0']
        ],
    ];

    public $bg3 = [
        'fill' => [
            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
            'color' => ['rgb' => 'ecfcdd']
        ],
    ];

    public $bg4 = [
        'fill' => [
            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
            'color' => ['rgb' => 'faeee4']
        ],
    ];

    private $configuracion = null;
    public function __construct(
        private KardexProductoService $kardex_producto_service,
        private UserService $user_service,
        private AlmacenService $almacen_service,
    ) {
        $this->configuracion = Configuracion::first();
        if (!$this->configuracion) {
            $this->configuracion = new Configuracion([
                "nombre_sistema" => "INVEPESO S.A.",
                "alias" => "MD",
                "logo" => "logo.png",
                "fono" => "2222222",
                "dir" => "LOS OLIVOS",
            ]);
        }
    }

    /**
     * Página index
     *
     * @return Response
     */
    public function index(Request $request): ResponseInertia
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

        $request->merge([
            'fecha_ini' => $request->input('fecha_ini', now()->format('Y-m-d')),
            'fecha_fin' => $request->input('fecha_fin', now()->format('Y-m-d')),
        ]);
        $filtros = $request->validate([
            'search' => 'nullable|string|max:100',
            'almacen_id' => 'nullable|integer',
            'producto_id' => 'nullable|integer',
            'fecha_ini' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_ini',
            'user_id' => 'nullable|integer',
            'page' => 'nullable|integer|min:1',
        ]);

        $query = KardexProducto::query()
            ->select('*')
            ->selectRaw("
                CASE
                    WHEN tipo_is = 'EGRESO'
                        AND modulo = 'VentaDetalle'
                    THEN COALESCE(cu, 0) * COALESCE(cantidad_salida, 0)
                    ELSE 0
                END AS costo_salida,

                CASE
                    WHEN tipo_is = 'EGRESO'
                        AND modulo = 'VentaDetalle'
                    THEN (
                        COALESCE(precio, 0) - COALESCE(cu, 0)
                    ) * COALESCE(cantidad_salida, 0)
                    ELSE 0
                END AS ganancia_bruta
            ")
            ->with([
                'user:id,nombre,paterno,materno',
                'almacen',
                'sucursal',
                'producto',
                'ingreso_detalle',
                'ingreso_recepcion',
                'venta_detalle',
                'traspaso_detalle',
            ])
            ->where('status', 1);

        // Filtro por fechas
        if (!empty($filtros['fecha_ini'])) {
            $query->whereDate('fecha', '>=', $filtros['fecha_ini']);
        }

        if (!empty($filtros['fecha_fin'])) {
            $query->whereDate('fecha', '<=', $filtros['fecha_fin']);
        }

        // Filtro por almacén
        $query->when($filtros['almacen_id'] ?? null, function ($q, $almacen_id) {
            $q->where('almacen_id', $almacen_id);
        });

        // Filtro por producto
        $query->when($filtros['producto_id'] ?? null, function ($q, $producto_id) {
            $q->where('producto_id', $producto_id);
        });

        // Búsqueda general
        $query->when($filtros['search'] ?? null, function ($q, $search) {
            $q->where(function ($sub) use ($search) {
                $sub->where('detalle', 'LIKE', "%{$search}%")
                    ->orWhere('modulo', 'LIKE', "%{$search}%")
                    ->orWhere('tipo_registro', 'LIKE', "%{$search}%")
                    ->orWhere('registro_id', 'LIKE', "%{$search}%");
            });
        });

        // Filtro por usuario
        $query->when($filtros['user_id'] ?? null, function ($q, $user_id) {
            $q->where('user_id', $user_id);
        });

        // Resumen de cantidades por módulo (considera todos los resultados filtrados)
        $resumen = KardexProducto::query()
            ->where('status', 1)
            ->when($filtros['fecha_ini'] ?? null, function ($q, $fecha) {
                $q->whereDate('fecha', '>=', $fecha);
            })
            ->when($filtros['fecha_fin'] ?? null, function ($q, $fecha) {
                $q->whereDate('fecha', '<=', $fecha);
            })
            ->when($filtros['almacen_id'] ?? null, function ($q, $id) {
                $q->where('almacen_id', $id);
            })
            ->when($filtros['producto_id'] ?? null, function ($q, $id) {
                $q->where('producto_id', $id);
            })
            ->when($filtros['user_id'] ?? null, function ($q, $id) {
                $q->where('user_id', $id);
            })
            ->when($filtros['search'] ?? null, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('detalle', 'LIKE', "%{$search}%")
                        ->orWhere('modulo', 'LIKE', "%{$search}%")
                        ->orWhere('tipo_registro', 'LIKE', "%{$search}%")
                        ->orWhere('registro_id', 'LIKE', "%{$search}%");
                });
            })
            ->selectRaw('
                modulo,
                tipo_registro,
                COUNT(*) as movimientos,
                SUM(cantidad_ingreso) as total_ingreso,
                SUM(cantidad_salida) as total_salida,
                SUM(monto_ingreso) as monto_ingreso,
                SUM(monto_salida) as monto_salida,

                SUM(
                    CASE
                        WHEN tipo_is = "EGRESO"
                            AND modulo = "VentaDetalle"
                        THEN COALESCE(cu, 0) * COALESCE(cantidad_salida, 0)
                        ELSE 0
                    END
                ) AS costo_salida,

                SUM(
                    CASE
                        WHEN tipo_is = "EGRESO"
                            AND modulo = "VentaDetalle"
                        THEN (
                            COALESCE(precio, 0) - COALESCE(cu, 0)
                        ) * COALESCE(cantidad_salida, 0)
                        ELSE 0
                    END
                ) AS ganancia_bruta
            ')
            ->groupBy('modulo', 'tipo_registro')
            ->get();

        // Paginación
        $kardex = $query
            ->orderByDesc('fecha')
            ->orderByDesc('id')
            ->paginate(50)
            ->withQueryString();

        return Inertia::render('Admin/KardexProductos/Index', [
            "almacens" => $almacens,
            "usuarios" => $usuarios,
            'kardex' => $kardex,
            'resumen' => $resumen,
            "search" => $filtros["search"] ?? '',
            "almacen_id" => $filtros["almacen_id"] ?? '',
            "producto_id" => $filtros["producto_id"] ?? '',
            "fecha_ini" => $filtros["fecha_ini"] ?? '',
            "fecha_fin" => $filtros["fecha_fin"] ?? '',
            "user_id" => $filtros["user_id"] ?? '',
            "page" => $filtros["page"] ?? '',
        ]);
    }



    public function reporte(Request $request)
    {
        ini_set('memory_limit', '1024M');
        set_time_limit(0);

        /*
    |--------------------------------------------------------------------------
    | 1. Columnas disponibles
    |--------------------------------------------------------------------------
    */

        $columnasDisponibles = [
            'fecha'             => 'FECHA',
            'usuario'           => 'USUARIO',
            'almacen'           => 'ALMACÉN',
            'codigo'            => 'CÓDIGO',
            'producto'          => 'PRODUCTO',
            'tipo_registro'     => 'TIPO DE MOVIMIENTO',
            'detalle'           => 'DOCUMENTO / DETALLE',
            'cantidad_ingreso'  => 'INGRESO',
            'cantidad_salida'   => 'SALIDA',
            'cantidad_saldo'    => 'SALDO',
            'cu'                => 'COSTO UNITARIO',
            'precio'            => 'PRECIO UNITARIO',
            'costo_salida'      => 'COSTO TOTAL',
            'monto_ingreso'     => 'MONTO INGRESO',
            'monto_salida'      => 'MONTO SALIDA',
            'ganancia_bruta'    => 'GANANCIA BRUTA',
        ];

        /*
    |--------------------------------------------------------------------------
    | 2. Validación
    |--------------------------------------------------------------------------
    */

        $request->validate([
            'formato' => [
                'required',
                Rule::in(['pdf', 'excel']),
            ],

            'columnas' => 'required|array|min:1',

            'columnas.*' => [
                'required',
                'distinct',
                Rule::in(array_keys($columnasDisponibles)),
            ],

            'fecha_ini' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_ini',
            'almacen_id' => 'nullable|integer',
            'producto_id' => 'nullable|integer',
            'user_id' => 'nullable|integer',
            'search' => 'nullable|string|max:100',
        ]);

        $formato = $request->formato;

        // Mantener el orden seleccionado por el usuario.
        $columnas = collect($request->input('columnas'))
            ->unique()
            ->mapWithKeys(function ($key) use ($columnasDisponibles) {
                return isset($columnasDisponibles[$key])
                    ? [$key => $columnasDisponibles[$key]]
                    : [];
            })
            ->all();

        /*
    |--------------------------------------------------------------------------
    | 3. Filtros
    |--------------------------------------------------------------------------
    */

        $fechaIni = $request->fecha_ini
            ? Carbon::parse($request->fecha_ini)->startOfDay()
            : null;

        $fechaFin = $request->fecha_fin
            ? Carbon::parse($request->fecha_fin)->endOfDay()
            : null;

        $almacenId = $request->almacen_id;
        $productoId = $request->producto_id;
        $userId = $request->user_id;
        $search = trim($request->search ?? '');

        /*
    |--------------------------------------------------------------------------
    | 4. Periodo
    |--------------------------------------------------------------------------
    */

        $periodo = 'Todos los periodos';

        if ($fechaIni && $fechaFin) {
            $periodo = $fechaIni->format('d/m/Y') . ' al ' .
                $fechaFin->format('d/m/Y');
        } elseif ($fechaIni) {
            $periodo = 'Desde ' . $fechaIni->format('d/m/Y');
        } elseif ($fechaFin) {
            $periodo = 'Hasta ' . $fechaFin->format('d/m/Y');
        }

        /*
    |--------------------------------------------------------------------------
    | 5. Consulta del Kardex
    |--------------------------------------------------------------------------
    */

        $query = KardexProducto::query()
            ->with([
                'user:id,nombre,paterno,materno',
                'almacen',
                'sucursal',
                'producto',
            ])
            ->where('status', 1)
            ->select('kardex_productos.*')
            ->selectRaw("
            CASE
                WHEN tipo_is = 'EGRESO'
                    AND modulo = 'VentaDetalle'
                THEN COALESCE(cu, 0) * COALESCE(cantidad_salida, 0)
                ELSE 0
            END AS costo_salida,

            CASE
                WHEN tipo_is = 'EGRESO'
                    AND modulo = 'VentaDetalle'
                THEN (
                    COALESCE(precio, 0) - COALESCE(cu, 0)
                ) * COALESCE(cantidad_salida, 0)
                ELSE 0
            END AS ganancia_bruta
        ");

        if ($fechaIni) {
            $query->where('fecha', '>=', $fechaIni);
        }

        if ($fechaFin) {
            $query->where('fecha', '<=', $fechaFin);
        }

        if ($almacenId) {
            $query->where('almacen_id', $almacenId);
        }

        if ($productoId) {
            $query->where('producto_id', $productoId);
        }

        if ($userId) {
            $query->where('user_id', $userId);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('detalle', 'LIKE', "%{$search}%")
                    ->orWhere('modulo', 'LIKE', "%{$search}%")
                    ->orWhere('tipo_registro', 'LIKE', "%{$search}%")
                    ->orWhere('registro_id', 'LIKE', "%{$search}%");
            });
        }

        $kardex = $query
            ->orderBy('fecha')
            ->orderBy('id')
            ->get();

        /*
    |--------------------------------------------------------------------------
    | 6. Totales
    |--------------------------------------------------------------------------
    */

        $totalIngresos = (float) $kardex->sum('cantidad_ingreso');

        $totalSalidas = (float) $kardex->sum('cantidad_salida');

        $montoIngresos = (float) $kardex->sum('monto_ingreso');

        $montoSalidas = (float) $kardex->sum('monto_salida');

        $costoSalidas = (float) $kardex->sum('costo_salida');

        $gananciaBruta = (float) $kardex->sum('ganancia_bruta');

        $saldoFinal = null;

        if ($productoId && $almacenId) {
            $saldoFinal = (float) ($kardex->last()?->cantidad_saldo ?? 0);
        }

        /*
    |--------------------------------------------------------------------------
    | 7. Información general del reporte
    |--------------------------------------------------------------------------
    */

        $configuracion = Configuracion::first();
        $nombreSistema = $configuracion ? $configuracion->razon_social : config('app.name', 'Sistema de Inventarios');

        $usuarioGenerador = Auth::user();

        $generadoPor = $usuarioGenerador?->full_name
            ?: $usuarioGenerador?->usuario
            ?: 'USUARIO DESCONOCIDO';

        $fechaGeneracion = now()->format('d/m/Y H:i:s');

        // Obtener nombres de los filtros seleccionados.

        $almacenSeleccionado = $almacenId
            ? Almacen::find($almacenId)?->nombre
            : null;

        $productoSeleccionado = $productoId
            ? Producto::find($productoId)?->nombre
            : null;

        $usuarioSeleccionado = $userId
            ? User::find($userId)?->full_name
            : null;

        $filtrosAplicados = [
            'PERIODO' => $periodo,
            'ALMACÉN' => $almacenSeleccionado ?: 'Todos',
            'PRODUCTO' => $productoSeleccionado ?: 'Todos',
            'USUARIO DE MOVIMIENTOS' => $usuarioSeleccionado ?: 'Todos',
            'BÚSQUEDA' => $search !== '' ? $search : 'Sin búsqueda',
        ];

        /*
    |--------------------------------------------------------------------------
    | 8. Funciones auxiliares
    |--------------------------------------------------------------------------
    */

        $nombreUsuario = function ($user) {
            if (!$user) {
                return 'SIN USUARIO';
            }

            return $user->full_name
                ?: trim(
                    ($user->nombre ?? '') . ' ' .
                        ($user->paterno ?? '') . ' ' .
                        ($user->materno ?? '')
                );
        };

        $obtenerValor = function ($item, $key) use ($nombreUsuario) {

            return match ($key) {

                'fecha' => $item->fecha
                    ? Carbon::parse($item->fecha)->format('d/m/Y H:i')
                    : '',

                'usuario' => $nombreUsuario($item->user),

                'almacen' => collect([
                    $item->almacen?->nombre,
                    $item->sucursal?->nombre,
                ])->filter()->implode(' - ') ?: '',

                'codigo' => $item->producto?->codigo ?? '',

                'producto' => $item->producto?->nombre ?? '',

                'tipo_registro' => $item->tipo_registro ?? '',

                'detalle' => $item->detalle ?? '',

                'cantidad_ingreso' => (float) ($item->cantidad_ingreso ?? 0),

                'cantidad_salida' => (float) ($item->cantidad_salida ?? 0),

                'cantidad_saldo' => (float) ($item->cantidad_saldo ?? 0),

                'cu' => (float) ($item->cu ?? 0),

                'precio' => (float) ($item->precio ?? 0),

                'costo_salida' => (float) ($item->costo_salida ?? 0),

                'monto_ingreso' => (float) ($item->monto_ingreso ?? 0),

                'monto_salida' => (float) ($item->monto_salida ?? 0),

                'ganancia_bruta' => (float) ($item->ganancia_bruta ?? 0),

                default => '',
            };
        };

        $columnasNumericas = [
            'cantidad_ingreso',
            'cantidad_salida',
            'cantidad_saldo',
            'cu',
            'precio',
            'costo_salida',
            'monto_ingreso',
            'monto_salida',
            'ganancia_bruta',
        ];

        $obtenerTotal = function ($key) use (
            $totalIngresos,
            $totalSalidas,
            $costoSalidas,
            $montoIngresos,
            $montoSalidas,
            $gananciaBruta
        ) {
            return match ($key) {
                'cantidad_ingreso' => $totalIngresos,
                'cantidad_salida' => $totalSalidas,
                'costo_salida' => $costoSalidas,
                'monto_ingreso' => $montoIngresos,
                'monto_salida' => $montoSalidas,
                'ganancia_bruta' => $gananciaBruta,
                default => null,
            };
        };

        $nombreArchivo = 'kardex_' . now()->format('Ymd_His');

        /*
    |--------------------------------------------------------------------------
    | 9. Generar PDF
    |--------------------------------------------------------------------------
    */


        if ($formato === 'pdf') {

            $pdf = new \TCPDF('L', 'mm', 'A3', true, 'UTF-8', false);

            $pdf->SetCreator($nombreSistema);
            $pdf->SetAuthor($generadoPor);
            $pdf->SetTitle('Reporte de Kardex de productos');

            $pdf->SetMargins(5, 8, 5);
            $pdf->SetHeaderMargin(0);
            $pdf->SetFooterMargin(0);

            $pdf->SetAutoPageBreak(true, 8);

            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(false);

            $pdf->SetFont('helvetica', '', 7);

            $pdf->AddPage();

            $numero = fn($valor) => number_format(
                (float) $valor,
                2,
                '.',
                ','
            );

            $texto = fn($valor) => htmlspecialchars(
                (string) $valor,
                ENT_QUOTES | ENT_SUBSTITUTE,
                'UTF-8'
            );

            /*
    /*
|--------------------------------------------------------------------------
| 1. Calcular anchos dinámicos de columnas
|--------------------------------------------------------------------------
*/

            $margenes = $pdf->getMargins();

            $anchoDisponible = $pdf->getPageWidth()
                - $margenes['left']
                - $margenes['right'];

            // Pesos relativos de cada columna.
            $pesos = [
                'nro'               => 4,
                'fecha'             => 10,
                'usuario'           => 13,
                'almacen'           => 13,
                'codigo'            => 9,
                'producto'          => 20,
                'tipo_registro'     => 12,
                'detalle'           => 22,
                'cantidad_ingreso'  => 9,
                'cantidad_salida'   => 9,
                'cantidad_saldo'    => 9,
                'cu'                => 10,
                'precio'            => 10,
                'costo_salida'      => 10,
                'monto_ingreso'     => 11,
                'monto_salida'      => 11,
                'ganancia_bruta'    => 11,
            ];

            // La columna NRO. siempre se muestra.
            $clavesTodas = array_merge(
                ['nro'],
                array_keys($columnas)
            );

            // Obtener únicamente los pesos de las columnas visibles.
            $pesosVisibles = [];

            foreach ($clavesTodas as $key) {
                $pesosVisibles[$key] = $pesos[$key] ?? 10;
            }

            $pesoTotal = array_sum($pesosVisibles);

            // Convertir los pesos a porcentajes.
            $anchosPorcentaje = [];

            foreach ($pesosVisibles as $key => $peso) {
                $anchosPorcentaje[$key] = ($peso / $pesoTotal) * 100;
            }

            // Corregir la diferencia decimal para que la suma sea exactamente 100%.
            $diferencia = 100 - array_sum($anchosPorcentaje);

            $ultimaColumna = array_key_last($anchosPorcentaje);

            if ($ultimaColumna !== null) {
                $anchosPorcentaje[$ultimaColumna] += $diferencia;
            }

            // Formato compatible con TCPDF.
            $anchoColumna = function ($key) use ($anchosPorcentaje) {
                return number_format(
                    $anchosPorcentaje[$key],
                    4,
                    '.',
                    ''
                ) . '%';
            };
            /*
    |--------------------------------------------------------------------------
    | 2. Estilos y encabezado general
    |--------------------------------------------------------------------------
    */

            $html = '
    <style>
        .titulo {
            font-size: 15px;
            font-weight: bold;
            text-align: center;
        }

        .subtitulo {
            font-size: 11px;
            font-weight: bold;
            text-align: center;
        }

        .informacion {
            font-size: 8px;
        }

        .resumen {
            font-size: 8px;
        }
    </style>

    <table cellpadding="3">
        <tr>
            <td align="center">
                <span class="titulo">'
                . $texto(strtoupper($nombreSistema)) .
                '</span>
            </td>
        </tr>
        <tr>
            <td align="center">
                <span class="subtitulo">
                    REPORTE DE KARDEX DE PRODUCTOS
                </span>
            </td>
        </tr>
    </table>

    <br>

    <table border="1" cellpadding="4" class="informacion">
        <tr>
            <td width="50%">
                <b>PERIODO:</b> '
                . $texto($filtrosAplicados['PERIODO']) . '
            </td>
            <td width="50%">
                <b>GENERADO:</b> '
                . $texto($fechaGeneracion) . '
            </td>
        </tr>
        <tr>
            <td width="50%">
                <b>ALMACÉN:</b> '
                . $texto($filtrosAplicados['ALMACÉN']) . '
            </td>
            <td width="50%">
                <b>PRODUCTO:</b> '
                . $texto($filtrosAplicados['PRODUCTO']) . '
            </td>
        </tr>
        <tr>
            <td width="50%">
                <b>USUARIO DE MOVIMIENTOS:</b> '
                . $texto($filtrosAplicados['USUARIO DE MOVIMIENTOS']) . '
            </td>
            <td width="50%">
                <b>GENERADO POR:</b> '
                . $texto($generadoPor) . '
            </td>
        </tr>
        <tr>
            <td colspan="2">
                <b>BÚSQUEDA:</b> '
                . $texto($filtrosAplicados['BÚSQUEDA']) . '
            </td>
        </tr>
    </table>

    <br>

    <table border="1" cellpadding="5" class="resumen">
        <tr style="background-color:#eeeeee;">
            <td width="20%"><b>TOTAL INGRESOS</b></td>
            <td width="20%"><b>TOTAL SALIDAS</b></td>
            <td width="20%"><b>COSTO INVENTARIO</b></td>
            <td width="20%"><b>MONTO VENTAS</b></td>
            <td width="20%"><b>GANANCIA BRUTA</b></td>
        </tr>
        <tr>
            <td>' . $numero($totalIngresos) . '</td>
            <td>' . $numero($totalSalidas) . '</td>
            <td>' . $numero($costoSalidas) . '</td>
            <td>' . $numero($montoSalidas) . '</td>
            <td>' . $numero($gananciaBruta) . '</td>
        </tr>
    </table>

    <br>
    ';
            /*
|--------------------------------------------------------------------------
| 3. Construir tabla con anchos fijos
|--------------------------------------------------------------------------
*/


            $html .= '
<table
    border="1"
    cellpadding="3"
    cellspacing="0"
    width="100%"
    style="border-collapse: collapse;"
>
    <thead>
        <tr style="background-color:#343a40;color:#ffffff;">
            <th
                width="' . $anchoColumna('nro') . '"
                align="center"
                valign="middle"
            >
                <b>NRO.</b>
            </th>
';

            foreach ($columnas as $key => $titulo) {
                $html .= '
            <th
                width="' . $anchoColumna($key) . '"
                align="center"
                valign="middle"
            >
                <b>' . $texto($titulo) . '</b>
            </th>
';
            }

            $html .= '
        </tr>
    </thead>
    <tbody>
';

            /*
|--------------------------------------------------------------------------
| 4. Datos del Kardex
|--------------------------------------------------------------------------
*/

            foreach ($kardex as $index => $item) {

                $html .= '
        <tr>
            <td
                width="' . $anchoColumna('nro') . '"
                align="center"
                valign="middle"
            >
                ' . ($index + 1) . '
            </td>
';

                foreach (array_keys($columnas) as $key) {

                    $valor = $obtenerValor($item, $key);

                    if (in_array($key, $columnasNumericas, true)) {
                        $valor = $numero($valor);
                        $alineacion = 'right';
                    } else {
                        $valor = $texto($valor);
                        $alineacion = 'left';
                    }

                    $html .= '
            <td
                width="' . $anchoColumna($key) . '"
                align="' . $alineacion . '"
                valign="middle"
            >
                ' . $valor . '
            </td>
';
                }

                $html .= '
        </tr>
';
            }


            /*
|--------------------------------------------------------------------------
| 5. Fila de totales
|--------------------------------------------------------------------------
*/

            $html .= '
        <tr style="background-color:#eeeeee;font-weight:bold;">
            <td
                width="' . $anchoColumna('nro') . '"
                align="center"
                valign="middle"
            >
                -
            </td>
';

            foreach (array_keys($columnas) as $key) {

                $total = $obtenerTotal($key);

                $alineacion = in_array(
                    $key,
                    $columnasNumericas,
                    true
                )
                    ? 'right'
                    : 'left';

                $valor = $total !== null
                    ? $numero($total)
                    : '';

                $html .= '
            <td
                width="' . $anchoColumna($key) . '"
                align="' . $alineacion . '"
                valign="middle"
            >
                <b>' . $valor . '</b>
            </td>
';
            }

            $html .= '
        </tr>
    </tbody>
</table>
';
            /*
    |--------------------------------------------------------------------------
    | 6. Saldo final
    |--------------------------------------------------------------------------
    */

            if ($saldoFinal !== null) {

                $html .= '
            <br>
            <b>SALDO FINAL:</b> '
                    . $numero($saldoFinal) . '
        ';
            }

            /*
    |--------------------------------------------------------------------------
    | 7. Generar PDF
    |--------------------------------------------------------------------------
    */

            $pdf->writeHTML(
                $html,
                true,
                false,
                true,
                false,
                ''
            );

            $contenido = $pdf->Output(
                $nombreArchivo . '.pdf',
                'S'
            );

            return response($contenido, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . $nombreArchivo . '.pdf"',
            ]);
        }


        /*
    |--------------------------------------------------------------------------
    | 10. Generar Excel
    |--------------------------------------------------------------------------
    */

        $spreadsheet = new Spreadsheet();

        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setTitle('Kardex');

        $ultimaColumna = Coordinate::stringFromColumnIndex(
            count($columnas) + 1
        );

        /*
    |--------------------------------------------------------------------------
    | Encabezado general
    |--------------------------------------------------------------------------
    */

        $sheet->mergeCells("A1:{$ultimaColumna}1");

        $sheet->setCellValue(
            'A1',
            strtoupper($nombreSistema)
        );

        $sheet->mergeCells("A2:{$ultimaColumna}2");

        $sheet->setCellValue(
            'A2',
            'REPORTE DE KARDEX DE PRODUCTOS'
        );

        $sheet->mergeCells("A3:{$ultimaColumna}3");

        $sheet->setCellValue(
            'A3',
            'Generado por: ' . $generadoPor .
                ' | Fecha: ' . $fechaGeneracion
        );

        /*
    |--------------------------------------------------------------------------
    | Filtros aplicados
    |--------------------------------------------------------------------------
    */

        $sheet->setCellValue('A5', 'PERIODO:');
        $sheet->setCellValue('B5', $filtrosAplicados['PERIODO']);

        $sheet->setCellValue('A6', 'ALMACÉN:');
        $sheet->setCellValue('B6', $filtrosAplicados['ALMACÉN']);

        $sheet->setCellValue('A7', 'PRODUCTO:');
        $sheet->setCellValue('B7', $filtrosAplicados['PRODUCTO']);

        $sheet->setCellValue('A8', 'USUARIO MOVIMIENTOS:');
        $sheet->setCellValue('B8', $filtrosAplicados['USUARIO DE MOVIMIENTOS']);

        $sheet->setCellValue('A9', 'BÚSQUEDA:');
        $sheet->setCellValue('B9', $filtrosAplicados['BÚSQUEDA']);

        /*
    |--------------------------------------------------------------------------
    | Resumen
    |--------------------------------------------------------------------------
    */

        $sheet->setCellValue('D5', 'RESUMEN DEL REPORTE');

        $sheet->setCellValue('D6', 'TOTAL INGRESOS');
        $sheet->setCellValue('E6', $totalIngresos);

        $sheet->setCellValue('D7', 'TOTAL SALIDAS');
        $sheet->setCellValue('E7', $totalSalidas);

        $sheet->setCellValue('D8', 'COSTO INVENTARIO');
        $sheet->setCellValue('E8', $costoSalidas);

        $sheet->setCellValue('D9', 'MONTO VENTAS');
        $sheet->setCellValue('E9', $montoSalidas);

        $sheet->setCellValue('D10', 'GANANCIA BRUTA');
        $sheet->setCellValue('E10', $gananciaBruta);

        /*
    |--------------------------------------------------------------------------
    | Encabezados dinámicos
    |--------------------------------------------------------------------------
    */

        $filaEncabezado = 17;

        $encabezados = array_merge(
            ['NRO.'],
            array_values($columnas)
        );

        foreach ($encabezados as $index => $titulo) {

            $columnaExcel = Coordinate::stringFromColumnIndex(
                $index + 1
            );

            $sheet->setCellValue(
                $columnaExcel . $filaEncabezado,
                $titulo
            );
        }

        /*
    |--------------------------------------------------------------------------
    | Filas de datos
    |--------------------------------------------------------------------------
    */

        $fila = $filaEncabezado + 1;

        foreach ($kardex as $index => $item) {

            $sheet->setCellValue(
                'A' . $fila,
                $index + 1
            );

            $columnaIndex = 2;

            foreach (array_keys($columnas) as $key) {

                $columnaExcel = Coordinate::stringFromColumnIndex(
                    $columnaIndex
                );

                $valor = $obtenerValor($item, $key);

                $sheet->setCellValue(
                    $columnaExcel . $fila,
                    $valor
                );

                $columnaIndex++;
            }

            $fila++;
        }

        $ultimaFilaDatos = $fila - 1;

        /*
    |--------------------------------------------------------------------------
    | Fila de totales
    |--------------------------------------------------------------------------
    */

        $filaTotal = $fila;

        $sheet->setCellValue(
            'A' . $filaTotal,
            'TOTALES'
        );

        foreach (array_keys($columnas) as $index => $key) {

            $columnaExcel = Coordinate::stringFromColumnIndex(
                $index + 2
            );

            $total = $obtenerTotal($key);

            if ($total !== null) {

                $sheet->setCellValue(
                    $columnaExcel . $filaTotal,
                    $total
                );
            }
        }

        /*
    |--------------------------------------------------------------------------
    | Estilos del encabezado
    |--------------------------------------------------------------------------
    */

        $sheet->getStyle("A1:{$ultimaColumna}1")
            ->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 16,
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);

        $sheet->getStyle("A2:{$ultimaColumna}2")
            ->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 13,
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);

        $sheet->getStyle("A3:{$ultimaColumna}3")
            ->applyFromArray([
                'font' => [
                    'italic' => true,
                    'size' => 10,
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
            ]);

        /*
    |--------------------------------------------------------------------------
    | Estilos de filtros
    |--------------------------------------------------------------------------
    */

        $sheet->getStyle('A5:A9')
            ->getFont()
            ->setBold(true);

        $sheet->getStyle('D5:D10')
            ->getFont()
            ->setBold(true);

        $sheet->getStyle('D5:E5')
            ->applyFromArray([
                'font' => [
                    'bold' => true,
                    'color' => [
                        'rgb' => 'FFFFFF',
                    ],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => [
                        'rgb' => '343A40',
                    ],
                ],
            ]);

        $sheet->getStyle('E6:E10')
            ->getNumberFormat()
            ->setFormatCode('#,##0.00;[Red]-#,##0.00');

        /*
    |--------------------------------------------------------------------------
    | Estilos de encabezados dinámicos
    |--------------------------------------------------------------------------
    */

        $sheet->getStyle(
            "A{$filaEncabezado}:{$ultimaColumna}{$filaEncabezado}"
        )->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => [
                    'rgb' => 'FFFFFF',
                ],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => [
                    'rgb' => '343A40',
                ],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                ],
            ],
        ]);

        /*
    |--------------------------------------------------------------------------
    | Bordes de las filas de datos
    |--------------------------------------------------------------------------
    */

        if ($ultimaFilaDatos >= $filaEncabezado + 1) {

            $sheet->getStyle(
                'A' . ($filaEncabezado + 1) .
                    ":{$ultimaColumna}{$ultimaFilaDatos}"
            )->applyFromArray([
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                    ],
                ],
                'alignment' => [
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);
        }

        /*
    |--------------------------------------------------------------------------
    | Formato numérico
    |--------------------------------------------------------------------------
    */

        foreach (array_keys($columnas) as $index => $key) {

            $columnaExcel = Coordinate::stringFromColumnIndex(
                $index + 2
            );

            if (in_array($key, $columnasNumericas, true)) {

                $rango = $columnaExcel .
                    ($filaEncabezado + 1) .
                    ':' .
                    $columnaExcel .
                    $filaTotal;

                $sheet->getStyle($rango)
                    ->getNumberFormat()
                    ->setFormatCode('#,##0.00;[Red]-#,##0.00');

                $sheet->getStyle($rango)
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }
        }

        /*
    |--------------------------------------------------------------------------
    | Estilo de la fila de totales
    |--------------------------------------------------------------------------
    */

        $sheet->getStyle(
            "A{$filaTotal}:{$ultimaColumna}{$filaTotal}"
        )->applyFromArray([
            'font' => [
                'bold' => true,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => [
                    'rgb' => 'E8E8E8',
                ],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                ],
            ],
        ]);

        /*
    |--------------------------------------------------------------------------
    | Anchos personalizados de columnas
    |--------------------------------------------------------------------------
    */

        $anchosExcel = [
            'fecha'             => 20,
            'usuario'           => 25,
            'almacen'           => 25,
            'codigo'            => 15,
            'producto'          => 35,
            'tipo_registro'     => 20,
            'detalle'           => 40,
            'cantidad_ingreso'  => 15,
            'cantidad_salida'   => 15,
            'cantidad_saldo'    => 15,
            'cu'                => 16,
            'precio'            => 16,
            'costo_salida'      => 18,
            'monto_ingreso'     => 18,
            'monto_salida'      => 18,
            'ganancia_bruta'    => 18,
        ];

        $sheet->getColumnDimension('A')->setWidth(8);

        foreach (array_keys($columnas) as $index => $key) {

            $columnaExcel = Coordinate::stringFromColumnIndex(
                $index + 2
            );

            $ancho = $anchosExcel[$key] ?? 18;

            $sheet->getColumnDimension($columnaExcel)
                ->setWidth($ancho);
        }

        /*
    |--------------------------------------------------------------------------
    | Ajuste de texto y alineación
    |--------------------------------------------------------------------------
    */

        $sheet->getStyle(
            "A{$filaEncabezado}:{$ultimaColumna}{$filaTotal}"
        )->getAlignment()->setVertical(
            Alignment::VERTICAL_CENTER
        );

        $sheet->getStyle(
            "A{$filaEncabezado}:{$ultimaColumna}{$filaTotal}"
        )->getAlignment()->setWrapText(true);

        $sheet->getRowDimension($filaEncabezado)
            ->setRowHeight(35);

        /*
    |--------------------------------------------------------------------------
    | Altura de filas
    |--------------------------------------------------------------------------
    */

        if ($ultimaFilaDatos >= $filaEncabezado + 1) {

            for (
                $i = $filaEncabezado + 1;
                $i <= $ultimaFilaDatos;
                $i++
            ) {
                $sheet->getRowDimension($i)->setRowHeight(25);
            }
        }

        /*
    |--------------------------------------------------------------------------
    | Filtros y panel congelado
    |--------------------------------------------------------------------------
    */

        $sheet->freezePane('B18');

        if ($ultimaFilaDatos >= $filaEncabezado + 1) {

            $sheet->setAutoFilter(
                "A{$filaEncabezado}:{$ultimaColumna}{$ultimaFilaDatos}"
            );
        }

        /*
    |--------------------------------------------------------------------------
    | Configuración de impresión
    |--------------------------------------------------------------------------
    */

        $sheet->getPageSetup()
            ->setOrientation(
                \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE
            );

        $sheet->getPageSetup()
            ->setPaperSize(
                \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A3
            );

        $sheet->getPageSetup()->setFitToWidth(1);

        $sheet->getPageSetup()->setFitToHeight(0);

        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(
            $filaEncabezado,
            $filaEncabezado
        );

        /*
    |--------------------------------------------------------------------------
    | Descargar Excel
    |--------------------------------------------------------------------------
    */

        /*
|--------------------------------------------------------------------------
| Descargar Excel
|--------------------------------------------------------------------------
*/

        $writer = new Xlsx($spreadsheet);

        $tempFile = storage_path(
            'app/' . $nombreArchivo . '.xlsx'
        );

        $writer->save($tempFile);

        $spreadsheet->disconnectWorksheets();

        return response()->download(
            $tempFile,
            $nombreArchivo . '.xlsx',
            [
                'Content-Type' =>
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]
        )->deleteFileAfterSend(true);
    }
}
