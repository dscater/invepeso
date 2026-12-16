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
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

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
            ->with([
                'user:id,nombre,paterno,materno',
                'almacen',
                'sucursal',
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
        $resumen = (clone $query)
            ->reorder()
            ->selectRaw('
            modulo,
            COUNT(*) as movimientos,
            SUM(cantidad_ingreso) as total_ingreso,
            SUM(cantidad_salida) as total_salida,
            SUM(monto_ingreso) as monto_ingreso,
            SUM(monto_salida) as monto_salida
        ')
            ->groupBy('modulo')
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
        set_time_limit(-1);

        // =====================================================
        // 1. OBTENER FILTROS
        // =====================================================

        $fecha_ini = $request->fecha_ini;
        $fecha_fin = $request->fecha_fin;
        $almacen_id = $request->almacen_id;
        $producto_id = $request->producto_id;
        $user_id = $request->user_id;
        $search = $request->search;
        $formato = $request->formato;

        // =====================================================
        // 2. CONSULTA BASE
        // =====================================================

        $query = KardexProducto::with([
            'producto',
            'almacen',
            'user',
        ]);

        // Fechas: incluye el día completo cuando fecha es DATETIME.
        if ($fecha_ini) {
            $query->where(
                'fecha',
                '>=',
                Carbon::parse($fecha_ini)->startOfDay()
            );
        }

        if ($fecha_fin) {
            $query->where(
                'fecha',
                '<=',
                Carbon::parse($fecha_fin)->endOfDay()
            );
        }

        if ($almacen_id) {
            $query->where('almacen_id', $almacen_id);
        }

        if ($producto_id) {
            $query->where('producto_id', $producto_id);
        }

        if ($user_id) {
            $query->where('user_id', $user_id);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('detalle', 'LIKE', "%{$search}%")
                    ->orWhere('modulo', 'LIKE', "%{$search}%")
                    ->orWhere('tipo_registro', 'LIKE', "%{$search}%")
                    ->orWhere('registro_id', 'LIKE', "%{$search}%");
            });
        }

        // =====================================================
        // 3. OBTENER REGISTROS
        // =====================================================

        $kardex = $query
            ->orderBy('fecha', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        // =====================================================
        // 4. RESUMEN GLOBAL
        // =====================================================

        $totalMovimientos = $kardex->count();

        $totalIngreso = $kardex->sum('cantidad_ingreso');
        $totalSalida = $kardex->sum('cantidad_salida');

        $montoIngreso = $kardex->sum('monto_ingreso');
        $montoSalida = $kardex->sum('monto_salida');

        // El saldo acumulado solo tiene sentido para un producto
        // dentro de un almacén específico.
        $saldoFinal = null;
        $montoSaldoFinal = null;

        if ($producto_id && $almacen_id && $kardex->isNotEmpty()) {
            $ultimoMovimiento = $kardex->last();

            $saldoFinal = $ultimoMovimiento->cantidad_saldo;
            $montoSaldoFinal = $ultimoMovimiento->monto_saldo;
        }

        // =====================================================
        // 5. DATOS GENERALES DEL REPORTE
        // =====================================================

        $nombreSistema = $this->configuracion->nombre_sistema
            ?? 'Sistema de Inventario';

        $periodo = 'Todos los registros';

        if ($fecha_ini && $fecha_fin) {
            $periodo = Carbon::parse($fecha_ini)->format('d/m/Y')
                . ' al '
                . Carbon::parse($fecha_fin)->format('d/m/Y');
        } elseif ($fecha_ini) {
            $periodo = 'Desde '
                . Carbon::parse($fecha_ini)->format('d/m/Y');
        } elseif ($fecha_fin) {
            $periodo = 'Hasta '
                . Carbon::parse($fecha_fin)->format('d/m/Y');
        }

        $nombreAlmacen = $almacen_id
            ? optional($kardex->first()?->almacen)->nombre ?? 'Almacén seleccionado'
            : 'Todos';

        $nombreProducto = $producto_id
            ? optional($kardex->first()?->producto)->nombre ?? 'Producto seleccionado'
            : 'Todos';

        $nombreUsuario = $user_id
            ? (
                $kardex->first()?->user?->full_name
                ?? $kardex->first()?->user?->name
                ?? $kardex->first()?->user?->nombre
                ?? 'Usuario seleccionado'
            )
            : 'Todos';

        // Función para obtener el nombre del usuario.
        $obtenerUsuario = function ($usuario) {
            return $usuario?->full_name
                ?? $usuario?->name
                ?? $usuario?->nombre
                ?? 'Usuario no registrado';
        };


        // =====================================================
        // 6. REPORTE PDF
        // =====================================================

        if ($formato == 'pdf') {

            $pdf = new ReporteServiceTcpdf();

            $pdf->SetCreator(config('app.name'));
            $pdf->SetAuthor(config('app.name'));
            $pdf->SetTitle('Kardex de productos');
            $pdf->SetSubject('Reporte de movimientos de inventario');

            $pdf->SetMargins(7, 7, 7);
            $pdf->SetHeaderMargin(0);
            $pdf->SetFooterMargin(7);

            // Controlamos manualmente los saltos de página.
            $pdf->SetAutoPageBreak(false, 7);

            $pdf->SetPrintHeader(false);
            $pdf->SetPrintFooter(false);

            $pdf->AddPage('L', 'A3');

            $anchoPagina = $pdf->getPageWidth();
            $margenIzquierdo = 7;
            $margenDerecho = 7;

            $anchoUtil = $anchoPagina - $margenIzquierdo - $margenDerecho;

            $pdf->SetTextColor(40, 40, 40);

            // =========================================================
            // 5. FUNCIONES AUXILIARES
            // =========================================================

            $texto = function ($valor) {
                return trim((string) ($valor ?? ''));
            };

            $numero = function ($valor, $decimales = 2) {
                return number_format((float) ($valor ?? 0), $decimales, '.', ',');
            };
            // =========================================================
            // 6. ENCABEZADO DEL REPORTE
            // =========================================================

            $dibujarEncabezado = function () use (
                $pdf,
                $anchoUtil,
                $margenIzquierdo,
                $fecha_ini,
                $fecha_fin,
                $nombreAlmacen,
                $nombreProducto,
                $user_id,
                $nombreUsuario,
                $search,
                $totalMovimientos,
                $totalIngreso,
                $totalSalida,
                $montoIngreso,
                $montoSalida,
                $saldoFinal,
                $montoSaldoFinal,
                $numero
            ) {
                $pdf->SetXY($margenIzquierdo, 8);

                $pdf->SetFont('helvetica', 'B', 16);
                $pdf->SetTextColor(35, 45, 60);

                $pdf->Cell(
                    $anchoUtil,
                    9,
                    'REPORTE DE KARDEX DE PRODUCTOS',
                    0,
                    1,
                    'C'
                );

                $pdf->SetFont('helvetica', '', 8);
                $pdf->SetTextColor(100, 100, 100);

                $pdf->Cell(
                    $anchoUtil,
                    5,
                    'Fecha de generación: ' . now()->format('d/m/Y H:i'),
                    0,
                    1,
                    'C'
                );

                // -----------------------------------------------------
                // FILTROS
                // -----------------------------------------------------

                $pdf->Ln(2);

                $pdf->SetFont('helvetica', 'B', 8);
                $pdf->SetTextColor(50, 50, 50);

                $pdf->Cell(20, 6, 'PERIODO:', 0, 0, 'L');

                $pdf->SetFont('helvetica', '', 8);

                $periodo = 'Todos';

                if ($fecha_ini || $fecha_fin) {
                    $periodo = ($fecha_ini
                        ? Carbon::parse($fecha_ini)->format('d/m/Y')
                        : 'Inicio') . ' - ' .
                        ($fecha_fin
                            ? Carbon::parse($fecha_fin)->format('d/m/Y')
                            : 'Actualidad');
                }

                $pdf->Cell(65, 6, $periodo, 0, 0, 'L');

                $pdf->SetFont('helvetica', 'B', 8);
                $pdf->Cell(20, 6, 'ALMACÉN:', 0, 0, 'L');

                $pdf->SetFont('helvetica', '', 8);
                $pdf->Cell(55, 6, $nombreAlmacen ?: 'Todos', 0, 0, 'L');

                $pdf->SetFont('helvetica', 'B', 8);
                $pdf->Cell(20, 6, 'PRODUCTO:', 0, 0, 'L');

                $pdf->SetFont('helvetica', '', 8);
                $pdf->Cell(45, 6, $nombreProducto ?: 'Todos', 0, 0, 'L');

                $pdf->SetFont('helvetica', 'B', 8);
                $pdf->Cell(15, 6, 'USUARIO:', 0, 0, 'L');

                $pdf->SetFont('helvetica', '', 8);
                $pdf->Cell(35, 6, $nombreUsuario ?: 'Todos', 0, 1, 'L');

                if ($search !== '') {
                    $pdf->SetFont('helvetica', 'B', 8);
                    $pdf->Cell(20, 5, 'BÚSQUEDA:', 0, 0, 'L');

                    $pdf->SetFont('helvetica', '', 8);
                    $pdf->Cell($anchoUtil - 20, 5, $search, 0, 1, 'L');
                }

                $pdf->Ln(3);

                // -----------------------------------------------------
                // TARJETAS DE RESUMEN
                // -----------------------------------------------------

                $gap = 3;
                $cardWidth = ($anchoUtil - ($gap * 3)) / 4;
                $cardHeight = 17;

                $cards = [
                    [
                        'titulo' => 'MOVIMIENTOS',
                        'valor' => number_format($totalMovimientos),
                    ],
                    [
                        'titulo' => 'CANTIDAD INGRESADA',
                        'valor' => $numero($totalIngreso),
                    ],
                    [
                        'titulo' => 'CANTIDAD SALIDA',
                        'valor' => $numero($totalSalida),
                    ],
                    [
                        'titulo' => 'MONTO INGRESOS',
                        'valor' => $numero($montoIngreso),
                    ],
                ];

                $x = $margenIzquierdo;
                $y = $pdf->GetY();

                foreach ($cards as $card) {
                    $pdf->SetFillColor(245, 247, 250);
                    $pdf->SetDrawColor(220, 225, 232);

                    $pdf->RoundedRect(
                        $x,
                        $y,
                        $cardWidth,
                        $cardHeight,
                        2,
                        '1111',
                        'DF'
                    );

                    $pdf->SetXY($x + 2, $y + 2);

                    $pdf->SetFont('helvetica', 'B', 7);
                    $pdf->SetTextColor(100, 110, 120);

                    $pdf->Cell(
                        $cardWidth - 4,
                        4,
                        $card['titulo'],
                        0,
                        1,
                        'C'
                    );

                    $pdf->SetX($x + 2);

                    $pdf->SetFont('helvetica', 'B', 12);
                    $pdf->SetTextColor(35, 45, 60);

                    $pdf->Cell(
                        $cardWidth - 4,
                        7,
                        $card['valor'],
                        0,
                        0,
                        'C'
                    );

                    $x += $cardWidth + $gap;
                }

                $pdf->SetY($y + $cardHeight + 3);

                // -----------------------------------------------------
                // SALDO FINAL
                // -----------------------------------------------------

                $pdf->SetFont('helvetica', 'B', 8);
                $pdf->SetTextColor(50, 50, 50);

                if ($saldoFinal !== null) {
                    $pdf->Cell(
                        $anchoUtil / 2,
                        6,
                        'SALDO FINAL: ' . $numero($saldoFinal),
                        0,
                        0,
                        'L'
                    );

                    $pdf->Cell(
                        $anchoUtil / 2,
                        6,
                        'VALOR DEL SALDO: ' . $numero($montoSaldoFinal),
                        0,
                        1,
                        'L'
                    );
                } else {
                    $pdf->Cell(
                        $anchoUtil,
                        6,
                        'SALDO FINAL: Seleccione un producto y un almacén para consultar el saldo final.',
                        0,
                        1,
                        'L'
                    );
                }

                $pdf->Ln(3);
            };

            // =========================================================
            // 7. COLUMNAS DE LA TABLA
            // =========================================================

            /*
     * Los valores son proporciones.
     * Se convierten automáticamente a milímetros para que
     * la suma de todas las columnas sea igual al ancho útil.
     */

            $proporciones = [
                8,  // Nro
                17, // Fecha
                24, // Almacén
                35, // Producto
                48, // Detalle
                18, // Módulo
                18, // Tipo
                28, // Usuario
                19, // Ingreso
                19, // Salida
                19, // Saldo
                24, // Monto ingreso
                24, // Monto salida
                24, // Monto saldo
            ];

            $sumaProporciones = array_sum($proporciones);

            $anchos = [];

            foreach ($proporciones as $proporcion) {
                $anchos[] = ($anchoUtil * $proporcion) / $sumaProporciones;
            }

            $titulos = [
                'NRO.',
                'FECHA',
                'ALMACÉN',
                'PRODUCTO',
                'DETALLE',
                'MÓDULO',
                'TIPO',
                'USUARIO',
                'INGRESO',
                'SALIDA',
                'SALDO',
                'MONTO INGRESO',
                'MONTO SALIDA',
                'MONTO SALDO',
            ];

            // =========================================================
            // 8. DIBUJAR ENCABEZADO DE TABLA
            // =========================================================

            $dibujarTabla = function () use (
                $pdf,
                $titulos,
                $anchos,
                $margenIzquierdo
            ) {
                $pdf->SetX($margenIzquierdo);

                $pdf->SetFillColor(42, 55, 75);
                $pdf->SetTextColor(255, 255, 255);
                $pdf->SetDrawColor(255, 255, 255);

                $pdf->SetFont('helvetica', 'B', 7);

                foreach ($titulos as $i => $titulo) {
                    $pdf->Cell(
                        $anchos[$i],
                        9,
                        $titulo,
                        1,
                        0,
                        'C',
                        true
                    );
                }

                $pdf->Ln();

                $pdf->SetTextColor(40, 40, 40);
            };

            // =========================================================
            // 9. DIBUJAR ENCABEZADO Y TABLA
            // =========================================================

            $dibujarEncabezado();
            $dibujarTabla();

            // =========================================================
            // 10. RECORRER REGISTROS
            // =========================================================

            $contador = 0;

            foreach ($kardex as $item) {

                $contador++;

                // -----------------------------------------------------
                // PREPARAR DATOS
                // -----------------------------------------------------

                $fila = [
                    (string) $contador,

                    $item->fecha
                        ? Carbon::parse($item->fecha)->format('d/m/Y H:i')
                        : '',

                    $texto($item->almacen?->nombre),

                    $texto($item->producto?->nombre),

                    $texto($item->detalle),

                    $texto($item->modulo),

                    $texto($item->tipo_registro),

                    $nombreUsuario,

                    $numero($item->cantidad_ingreso),

                    $numero($item->cantidad_salida),

                    $numero($item->cantidad_saldo),

                    $numero($item->monto_ingreso),

                    $numero($item->monto_salida),

                    $numero($item->monto_saldo),
                ];

                // -----------------------------------------------------
                // CALCULAR ALTURA DE FILA
                // -----------------------------------------------------

                $pdf->SetFont('helvetica', '', 7);

                $alturaFila = 7;

                foreach ($fila as $i => $valor) {

                    $altoTexto = $pdf->getStringHeight(
                        $anchos[$i] - 2,
                        $valor,
                        false,
                        true,
                        '',
                        1
                    );

                    $alturaFila = max($alturaFila, $altoTexto + 2);
                }

                // -----------------------------------------------------
                // SALTO DE PÁGINA
                // -----------------------------------------------------

                $limiteInferior = $pdf->getPageHeight() - 10;

                if ($pdf->GetY() + $alturaFila > $limiteInferior) {

                    $pdf->AddPage('L', 'A3');

                    $dibujarEncabezado();
                    $dibujarTabla();
                }

                // -----------------------------------------------------
                // DIBUJAR FILA
                // -----------------------------------------------------

                $x = $margenIzquierdo;
                $y = $pdf->GetY();

                // Alternar colores de filas.
                if ($contador % 2 === 0) {
                    $pdf->SetFillColor(245, 247, 250);
                } else {
                    $pdf->SetFillColor(255, 255, 255);
                }

                $pdf->SetDrawColor(215, 220, 225);
                $pdf->SetTextColor(45, 45, 45);
                $pdf->SetFont('helvetica', '', 7);

                foreach ($fila as $i => $valor) {

                    $alineacion = 'L';

                    // Columnas numéricas.
                    if ($i >= 8) {
                        $alineacion = 'R';
                    }

                    // Nro.
                    if ($i === 0) {
                        $alineacion = 'C';
                    }

                    /*
             * Producto y detalle pueden ocupar varias líneas.
             * Las demás columnas se dibujan con MultiCell para
             * mantener alineadas todas las celdas de la fila.
             */

                    $pdf->MultiCell(
                        $anchos[$i],
                        $alturaFila,
                        $valor,
                        1,
                        $alineacion,
                        true,
                        0,
                        $x,
                        $y,
                        true,
                        0,
                        false,
                        true,
                        $alturaFila,
                        'M'
                    );

                    $x += $anchos[$i];
                }

                // Posicionar el cursor al inicio de la siguiente fila.
                $pdf->SetXY(
                    $margenIzquierdo,
                    $y + $alturaFila
                );
            }

            // =========================================================
            // 11. MENSAJE CUANDO NO EXISTEN REGISTROS
            // =========================================================

            if ($kardex->isEmpty()) {

                $pdf->SetFont('helvetica', '', 10);
                $pdf->SetTextColor(120, 120, 120);

                $pdf->Cell(
                    $anchoUtil,
                    15,
                    'No se encontraron movimientos para los filtros seleccionados.',
                    1,
                    1,
                    'C'
                );
            }

            // =========================================================
            // 12. SALIDA PDF
            // =========================================================

            $nombreArchivo = 'kardex_productos_' . now()->format('Ymd_His') . '.pdf';

            return response($pdf->Output($nombreArchivo, 'S'), 200)
                ->header('Content-Type', 'application/pdf')
                ->header(
                    'Content-Disposition',
                    'inline; filename="' . $nombreArchivo . '"'
                );
        }

        // =====================================================
        // 7. REPORTE EXCEL
        // =====================================================

        $spreadsheet = new Spreadsheet();

        $spreadsheet->getProperties()
            ->setCreator('ADMIN')
            ->setLastModifiedBy('Administración')
            ->setTitle('Reporte Kardex de Productos')
            ->setSubject('Kardex de Productos')
            ->setDescription('Reporte de movimientos de inventario')
            ->setKeywords('Kardex, Inventario, Productos')
            ->setCategory('Reportes');

        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Kardex Productos');

        $spreadsheet->getDefaultStyle()
            ->getFont()
            ->setName('Arial')
            ->setSize(9);

        // -----------------------------------------------------
        // ESTILOS
        // -----------------------------------------------------

        $estiloTitulo = [
            'font' => [
                'bold' => true,
                'size' => 14,
                'color' => ['rgb' => '243B53'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ];

        $estiloSubtitulo = [
            'font' => [
                'bold' => true,
                'size' => 11,
                'color' => ['rgb' => '334155'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ];

        $estiloEtiqueta = [
            'font' => [
                'bold' => true,
                'size' => 9,
                'color' => ['rgb' => '64748B'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ];

        $estiloValor = [
            'font' => [
                'bold' => true,
                'size' => 12,
                'color' => ['rgb' => '243B53'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'EEF2F7'],
            ],
            'borders' => [
                'outline' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'DCE3EB'],
                ],
            ],
        ];

        $estiloEncabezado = [
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size' => 9,
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '243B53'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
            ],
        ];

        $estiloCuerpo = [
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'bottom' => [
                    'borderStyle' => Border::BORDER_HAIR,
                    'color' => ['rgb' => 'DCE3EB'],
                ],
            ],
        ];

        // -----------------------------------------------------
        // LOGO
        // -----------------------------------------------------

        $rutaLogo = public_path(
            '/imgs/' . ($this->configuracion->logo ?? '')
        );

        if (!empty($this->configuracion->logo) && file_exists($rutaLogo)) {

            $drawing = new Drawing();

            $drawing->setName('logo');
            $drawing->setDescription('Logo del sistema');
            $drawing->setPath($rutaLogo);
            $drawing->setCoordinates('A1');
            $drawing->setOffsetX(5);
            $drawing->setOffsetY(3);
            $drawing->setHeight(55);
            $drawing->setWorksheet($sheet);
        }

        // -----------------------------------------------------
        // TÍTULOS
        // -----------------------------------------------------

        $sheet->mergeCells('A2:N2');
        $sheet->setCellValue('A2', $nombreSistema);
        $sheet->getStyle('A2:N2')->applyFromArray($estiloTitulo);
        $sheet->getRowDimension(2)->setRowHeight(25);

        $sheet->mergeCells('A3:N3');
        $sheet->setCellValue('A3', 'REPORTE KARDEX DE PRODUCTOS');
        $sheet->getStyle('A3:N3')->applyFromArray($estiloSubtitulo);
        $sheet->getRowDimension(3)->setRowHeight(22);

        // -----------------------------------------------------
        // PERIODO
        // -----------------------------------------------------

        $sheet->mergeCells('A5:B5');
        $sheet->setCellValue('A5', 'PERIODO:');
        $sheet->getStyle('A5:B5')->applyFromArray($estiloEtiqueta);

        $sheet->mergeCells('C5:N5');
        $sheet->setCellValue('C5', $periodo);

        $sheet->getStyle('C5:N5')->applyFromArray([
            'font' => [
                'bold' => true,
                'size' => 10,
                'color' => ['rgb' => '243B53'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
        ]);

        $sheet->getRowDimension(5)->setRowHeight(21);

        // -----------------------------------------------------
        // FILTROS APLICADOS
        // -----------------------------------------------------

        $sheet->mergeCells('A6:B6');
        $sheet->setCellValue('A6', 'ALMACÉN:');

        $sheet->mergeCells('C6:E6');
        $sheet->setCellValue('C6', $nombreAlmacen);

        $sheet->mergeCells('F6:G6');
        $sheet->setCellValue('F6', 'PRODUCTO:');

        $sheet->mergeCells('H6:J6');
        $sheet->setCellValue('H6', $nombreProducto);

        $sheet->mergeCells('K6:L6');
        $sheet->setCellValue('K6', 'USUARIO:');

        $sheet->mergeCells('M6:N6');
        $sheet->setCellValue('M6', $nombreUsuario);

        foreach (['A6:B6', 'F6:G6', 'K6:L6'] as $rango) {
            $sheet->getStyle($rango)->applyFromArray($estiloEtiqueta);
        }

        foreach (['C6:E6', 'H6:J6', 'M6:N6'] as $rango) {
            $sheet->getStyle($rango)->getAlignment()
                ->setVertical(Alignment::VERTICAL_CENTER)
                ->setWrapText(true);
        }

        $sheet->getRowDimension(6)->setRowHeight(28);

        // -----------------------------------------------------
        // INDICADORES
        // -----------------------------------------------------

        // Cada indicador tiene un bloque de columnas combinado.
        $indicadoresExcel = [
            [
                'rango' => 'A8:B8',
                'valorRango' => 'A9:B9',
                'titulo' => 'MOVIMIENTOS',
                'valor' => $totalMovimientos,
            ],
            [
                'rango' => 'C8:D8',
                'valorRango' => 'C9:D9',
                'titulo' => 'CANTIDAD INGRESO',
                'valor' => (float) $totalIngreso,
            ],
            [
                'rango' => 'E8:F8',
                'valorRango' => 'E9:F9',
                'titulo' => 'CANTIDAD SALIDA',
                'valor' => (float) $totalSalida,
            ],
            [
                'rango' => 'G8:H8',
                'valorRango' => 'G9:H9',
                'titulo' => 'SALDO FINAL',
                'valor' => $saldoFinal !== null
                    ? (float) $saldoFinal
                    : 'Ver por producto',
            ],
            [
                'rango' => 'I8:J8',
                'valorRango' => 'I9:J9',
                'titulo' => 'MONTO INGRESO',
                'valor' => (float) $montoIngreso,
            ],
            [
                'rango' => 'K8:N8',
                'valorRango' => 'K9:N9',
                'titulo' => 'MONTO SALIDA',
                'valor' => (float) $montoSalida,
            ],
        ];

        foreach ($indicadoresExcel as $indicador) {

            $sheet->mergeCells($indicador['rango']);
            $sheet->mergeCells($indicador['valorRango']);

            $sheet->setCellValue(
                explode(':', $indicador['rango'])[0],
                $indicador['titulo']
            );

            $sheet->setCellValue(
                explode(':', $indicador['valorRango'])[0],
                $indicador['valor']
            );

            $sheet->getStyle($indicador['rango'])->applyFromArray([
                'font' => [
                    'bold' => true,
                    'size' => 8,
                    'color' => ['rgb' => '64748B'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                ],
            ]);

            $sheet->getStyle($indicador['valorRango'])
                ->applyFromArray($estiloValor);
        }

        $sheet->getRowDimension(8)->setRowHeight(20);
        $sheet->getRowDimension(9)->setRowHeight(27);

        // -----------------------------------------------------
        // ENCABEZADOS DE LA TABLA
        // -----------------------------------------------------

        $fila = 11;

        $encabezados = [
            'NRO.',
            'FECHA',
            'ALMACÉN',
            'PRODUCTO',
            'DETALLE',
            'MÓDULO',
            'TIPO',
            'USUARIO',
            'CANT. INGRESO',
            'CANT. SALIDA',
            'CANT. SALDO',
            'MONTO INGRESO',
            'MONTO SALIDA',
            'MONTO SALDO',
        ];

        foreach ($encabezados as $index => $encabezado) {
            $columna = Coordinate::stringFromColumnIndex($index + 1);
            $sheet->setCellValue($columna . $fila, $encabezado);
        }

        $sheet->getStyle('A11:N11')
            ->applyFromArray($estiloEncabezado);

        $sheet->getRowDimension(11)->setRowHeight(30);

        // -----------------------------------------------------
        // REGISTROS
        // -----------------------------------------------------

        $fila = 12;

        foreach ($kardex as $key => $item) {

            $producto = $item->producto?->nombre
                ?? 'Producto #' . $item->producto_id;

            $almacen = $item->almacen?->nombre
                ?? 'Sin almacén';

            $usuario = $obtenerUsuario($item->usuario);

            $fecha = $item->fecha
                ? Carbon::parse($item->fecha)->format('d/m/Y H:i')
                : '';

            $datos = [
                $key + 1,
                $fecha,
                $almacen,
                $producto,
                $item->detalle ?? '',
                $item->modulo ?? '',
                $item->tipo_registro ?? '',
                $usuario,
                (float) ($item->cantidad_ingreso ?? 0),
                (float) ($item->cantidad_salida ?? 0),
                (float) ($item->cantidad_saldo ?? 0),
                (float) ($item->monto_ingreso ?? 0),
                (float) ($item->monto_salida ?? 0),
                (float) ($item->monto_saldo ?? 0),
            ];

            foreach ($datos as $index => $dato) {
                $columna = Coordinate::stringFromColumnIndex($index + 1);
                $sheet->setCellValue($columna . $fila, $dato);
            }

            $sheet->getStyle('A' . $fila . ':N' . $fila)
                ->applyFromArray($estiloCuerpo);

            // Filas alternadas.
            if ($key % 2 == 1) {
                $sheet->getStyle('A' . $fila . ':N' . $fila)
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setRGB('F8FAFC');
            }

            $sheet->getRowDimension($fila)->setRowHeight(24);

            $fila++;
        }

        // Si no hay registros.
        if ($kardex->isEmpty()) {
            $sheet->mergeCells('A12:N12');
            $sheet->setCellValue(
                'A12',
                'No existen movimientos para los filtros seleccionados.'
            );

            $sheet->getStyle('A12:N12')->getAlignment()
                ->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $fila = 13;
        }

        // -----------------------------------------------------
        // ANCHOS DE COLUMNAS
        // -----------------------------------------------------

        $anchos = [
            'A' => 7,
            'B' => 19,
            'C' => 21,
            'D' => 27,
            'E' => 38,
            'F' => 15,
            'G' => 17,
            'H' => 24,
            'I' => 16,
            'J' => 16,
            'K' => 16,
            'L' => 18,
            'M' => 18,
            'N' => 18,
        ];

        foreach ($anchos as $columna => $ancho) {
            $sheet->getColumnDimension($columna)->setWidth($ancho);
        }

        // Formato numérico de cantidades e importes.
        if ($fila > 12) {
            $sheet->getStyle('I12:N' . ($fila - 1))
                ->getNumberFormat()
                ->setFormatCode('#,##0.00;[Red]-#,##0.00;0.00');
        }

        // Alineación de columnas numéricas.
        $sheet->getStyle('A12:A' . max(12, $fila - 1))
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->getStyle('I12:N' . max(12, $fila - 1))
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        // -----------------------------------------------------
        // CONFIGURACIÓN DE IMPRESIÓN
        // -----------------------------------------------------

        $sheet->freezePane('A12');

        if ($fila > 12) {
            $sheet->setAutoFilter('A11:N' . ($fila - 1));
        }

        $sheet->getPageSetup()->setOrientation(
            \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::ORIENTATION_LANDSCAPE
        );

        $sheet->getPageSetup()->setPaperSize(
            \PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A3
        );

        $sheet->getPageSetup()->setFitToWidth(1);
        $sheet->getPageSetup()->setFitToHeight(0);
        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(11, 11);

        $sheet->getPageMargins()->setTop(0.5);
        $sheet->getPageMargins()->setRight(0.2);
        $sheet->getPageMargins()->setLeft(0.2);
        $sheet->getPageMargins()->setBottom(0.5);

        $sheet->getPageSetup()->setPrintArea('A1:N' . ($fila - 1));

        // -----------------------------------------------------
        // DESCARGA
        // -----------------------------------------------------

        return response()->streamDownload(
            function () use ($spreadsheet) {
                $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
                $writer->save('php://output');
            },
            'kardex_' . date('Ymd_His') . '.xlsx',
            [
                'Content-Type' =>
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]
        );
    }
}
