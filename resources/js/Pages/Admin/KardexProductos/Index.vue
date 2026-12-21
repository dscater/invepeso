<script setup>
import Content from "@/Components/Content.vue";
import { Head, Link, router } from "@inertiajs/vue3";
import {
    ref,
    computed,
    onBeforeUnmount,
    watch,
    onMounted,
    onUnmounted,
} from "vue";
import { useDate } from "@/composables/useDate";
import { useFormater } from "@/composables/useFormater";
import axios from "axios";

const props = defineProps({
    kardex: {
        type: Object,
        default: () => ({
            data: [],
            links: [],
            current_page: 1,
            last_page: 1,
            total: 0,
            from: 0,
            to: 0,
        }),
    },
    resumen: {
        type: Array,
        default: () => [],
    },
    almacens: {
        type: Array,
        default: () => [],
    },
    usuarios: {
        type: Array,
        default: () => [],
    },
    usuarios: {
        type: Array,
        default: () => [],
    },
    search: {
        type: String,
        default: "",
    },
    almacen_id: {
        type: String,
        default: "",
    },
    producto_id: {
        type: String,
        default: "",
    },
    fecha_ini: {
        type: String,
        default: "",
    },
    fecha_fin: {
        type: String,
        default: "",
    },
    user_id: {
        type: String,
        default: "",
    },
    page: {
        type: String,
        default: "",
    },
});

// =============================================
// COLUMNAS DE MOVIMIENTOS
// =============================================

const columnasDisponibles = [
    { key: "fecha", label: "Fecha", visible: true },
    { key: "usuario", label: "Usuario", visible: true },
    { key: "almacen", label: "Almacén", visible: true },
    { key: "codigo", label: "Código", visible: true },
    { key: "producto", label: "Producto", visible: true },
    { key: "tipo_registro", label: "Tipo de movimiento", visible: true },
    { key: "detalle", label: "Documento / Detalle", visible: true },
    { key: "cantidad_ingreso", label: "Ingreso", visible: true },
    { key: "cantidad_salida", label: "Salida", visible: true },
    { key: "cantidad_saldo", label: "Saldo", visible: true },
    { key: "precio", label: "Precio unitario", visible: true },
    { key: "cu", label: "Costo unitario", visible: true },
    { key: "costo_salida", label: "Costo total", visible: true },
    { key: "monto_ingreso", label: "Monto ingreso", visible: true },
    { key: "monto_salida", label: "Monto salida", visible: true },
    { key: "ganancia_bruta", label: "Ganancia bruta", visible: true },
];

const columnasSeleccionadas = ref(
    columnasDisponibles.map((columna) => columna.key),
);

const columnasVisibles = computed(() =>
    columnasDisponibles.filter((columna) =>
        columnasSeleccionadas.value.includes(columna.key),
    ),
);

const alternarColumna = (key) => {
    if (columnasSeleccionadas.value.includes(key)) {
        columnasSeleccionadas.value = columnasSeleccionadas.value.filter(
            (item) => item !== key,
        );
    } else {
        columnasSeleccionadas.value = [...columnasSeleccionadas.value, key];
    }
};

const seleccionarTodasColumnas = () => {
    columnasSeleccionadas.value = columnasDisponibles.map(
        (columna) => columna.key,
    );
};

const seleccionarColumnasPredeterminadas = () => {
    columnasSeleccionadas.value = [
        "fecha",
        "usuario",
        "almacen",
        "codigo",
        "producto",
        "tipo_registro",
        "detalle",
        "cantidad_ingreso",
        "cantidad_salida",
        "cantidad_saldo",
        "cu",
        "precio",
        "costo_salida",
        "monto_ingreso",
        "monto_salida",
        "ganancia_bruta",
    ];
};
// Obtener el valor de una columna
const obtenerValorColumna = (item, key) => {
    const valores = {
        fecha: formatoFecha(item.fecha),
        usuario: nombreUsuario(item),
        almacen:
            [item.almacen?.nombre, item.sucursal?.nombre]
                .filter(Boolean)
                .join(" - ") || "-",
        codigo: item.producto?.codigo ?? "-",
        producto: item.producto?.nombre ?? "-",
        tipo_registro: item.tipo_registro ?? "-",
        detalle: item.detalle ?? "-",
        cantidad_ingreso: getFormatoMoneda(item.cantidad_ingreso),
        cantidad_salida: getFormatoMoneda(item.cantidad_salida),
        cantidad_saldo: getFormatoMoneda(item.cantidad_saldo),

        cu: getFormatoMoneda(item.cu),
        precio: getFormatoMoneda(item.precio),
        costo_salida: getFormatoMoneda(item.costo_salida),

        monto_ingreso: getFormatoMoneda(item.monto_ingreso),
        monto_salida: getFormatoMoneda(item.monto_salida),
        ganancia_bruta: getFormatoMoneda(item.ganancia_bruta),
    };

    return valores[key] ?? "-";
};

// =============================================
// FECHAS
// =============================================

const getFechaAtual = () => {
    const today = new Date();
    const year = today.getFullYear();
    const month = String(today.getMonth() + 1).padStart(2, "0");
    const day = String(today.getDate()).padStart(2, "0");

    return `${year}-${month}-${day}`;
};

// =============================================
// FILTROS
// =============================================
const multiSearch = ref({
    search: props.search ?? "",
    almacen_id: props.almacen_id ?? "",
    producto_id: props.producto_id ?? "",
    fecha_ini: props.fecha_ini ?? getFechaAtual(),
    fecha_fin: props.fecha_fin ?? getFechaAtual(),
    user_id: props.user_id ?? "",
});

const cargando = ref(false);

let temporizador = null;

// =============================================
// BÚSQUEDA REMOTA DE PRODUCTOS
// =============================================

const listProductos = ref([]);
const cargandoProductos = ref(false);

let temporizadorProductos = null;
let ultimaBusqueda = 0;

const buscarProductos = (texto) => {
    clearTimeout(temporizadorProductos);

    const busqueda = texto?.trim() ?? "";
    const peticion = ++ultimaBusqueda;

    if (busqueda.length < 2) {
        listProductos.value = [];
        cargandoProductos.value = false;
        return;
    }

    temporizadorProductos = setTimeout(async () => {
        cargandoProductos.value = true;

        try {
            const response = await axios.get("/admin/productos/buscar", {
                params: {
                    q: busqueda,
                },
            });

            if (peticion === ultimaBusqueda) {
                listProductos.value = response.data;
            }
        } catch (error) {
            if (peticion === ultimaBusqueda) {
                listProductos.value = [];
                console.error(error);
            }
        } finally {
            if (peticion === ultimaBusqueda) {
                cargandoProductos.value = false;
            }
        }
    }, 300);
};

// =============================================
// CONSULTAR KARDEX
// =============================================

const consultarKardex = (page = 1) => {
    router.get(
        route("kardex_productos.index"),
        {
            ...multiSearch.value,
            page,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,

            onStart: () => {
                cargando.value = true;
            },

            onFinish: () => {
                cargando.value = false;
            },
        },
    );
};

// Aplicar filtros
const actualizarResumen = () => {
    consultarKardex(1);
};

// Búsqueda con espera para evitar muchas peticiones
const buscarMovimiento = () => {
    clearTimeout(temporizador);

    temporizador = setTimeout(() => {
        consultarKardex(1);
    }, 400);
};

// Limpiar filtros
const limpiarFiltros = () => {
    multiSearch.value = {
        fecha_ini: getFechaAtual(),
        fecha_fin: getFechaAtual(),
        user_id: "",
        almacen_id: "",
        producto_id: "",
        search: "",
    };

    listProductos.value = [];

    consultarKardex(1);
};

// =============================================
// PAGINACIÓN
// =============================================

const cambiarPagina = (url) => {
    if (!url || cargando.value) return;

    router.visit(url, {
        preserveState: true,
        preserveScroll: true,

        onStart: () => {
            cargando.value = true;
        },

        onFinish: () => {
            cargando.value = false;
        },
    });
};

// =============================================
// FORMATEAR DATOS
// =============================================
const { formatoFecha } = useDate();
const { getFormatoMoneda } = useFormater();

const nombreUsuario = (item) => {
    return (
        item.user?.full_name ??
        item.user?.name ??
        item.user?.nombre ??
        "Usuario no registrado"
    );
};

// =============================================
// RESUMEN GENERAL
// =============================================

const totalIngresos = computed(() => {
    return props.resumen.reduce(
        (total, item) => total + Number(item.total_ingreso ?? 0),
        0,
    );
});

const totalSalidas = computed(() => {
    return props.resumen.reduce(
        (total, item) => total + Number(item.total_salida ?? 0),
        0,
    );
});

const montoIngresos = computed(() => {
    return props.resumen.reduce(
        (total, item) => total + Number(item.monto_ingreso ?? 0),
        0,
    );
});

const montoSalidas = computed(() => {
    return props.resumen.reduce(
        (total, item) => total + Number(item.monto_salida ?? 0),
        0,
    );
});

const costoSalidas = computed(() => {
    return props.resumen.reduce(
        (total, item) => total + Number(item.costo_salida ?? 0),
        0,
    );
});

const totalMovimientos = computed(() => {
    return props.resumen.reduce(
        (total, item) => total + Number(item.movimientos ?? 0),
        0,
    );
});

const gananciaBruta = computed(() => {
    return props.resumen.reduce(
        (total, item) => total + Number(item.ganancia_bruta ?? 0),
        0,
    );
});

const generarReporte = (formato) => {
    if (!columnasSeleccionadas.value.length) {
        Swal.fire(
            "Atención",
            "Debes seleccionar al menos una columna para generar el reporte.",
            "warning",
        );

        return;
    }

    const filtros = {
        ...multiSearch.value,
        formato,
        columnas: columnasSeleccionadas.value,
    };

    const url = route("kardex_productos.reporte", filtros);

    window.open(url, "_blank");
};

const reportePDF = () => generarReporte("pdf");

const reporteExcel = () => generarReporte("excel");

onBeforeUnmount(() => {
    clearTimeout(temporizador);
    clearTimeout(temporizadorProductos);
});

onMounted(() => {
    document
        .getElementsByTagName("body")[0]
        .classList.add("sidebar-mini", "sidebar-collapse");
});

onUnmounted(() => {
    document
        .getElementsByTagName("body")[0]
        .classList.remove("sidebar-mini", "sidebar-collapse");
});
</script>

<template>
    <Head title="Movimiento diario" />

    <Content>
        <template #header>
            <div class="dashboard-heading mb-0">
                <div class="dashboard-heading-text">
                    <div class="dashboard-title-icon">
                        <i class="fa fa-table"></i>
                    </div>
                    <div>
                        <h3 class="dashboard-main-title">Movimiento diario</h3>
                        <p class="dashboard-main-subtitle">
                            Consulta y seguimiento de movimientos de inventario
                        </p>
                    </div>
                </div>

                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb mb-0 small">
                        <li class="breadcrumb-item">
                            <Link :href="route('inicio')">Inicio</Link>
                        </li>
                        <li class="breadcrumb-item active">
                            Movimiento diario
                        </li>
                    </ol>
                </nav>
            </div>
        </template>

        <div class="kardex-page">
            <!-- FILTROS -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body p-3">
                    <div
                        class="d-flex align-items-center justify-content-between mb-3"
                    >
                        <div class="d-flex align-items-center gap-2">
                            <div class="section-icon">
                                <i class="fas fa-filter"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 fw-semibold">Filtros</h6>
                                <small class="text-muted">
                                    Personaliza los resultados de búsqueda
                                </small>
                            </div>
                        </div>

                        <button
                            type="button"
                            class="btn btn-sm btn-light border"
                            @click="limpiarFiltros"
                        >
                            <i class="fas fa-undo-alt me-1"></i>
                            Limpiar
                        </button>
                    </div>

                    <div class="row g-3">
                        <div class="col-xl-3 col-md-6">
                            <label class="form-label">Fecha inicial</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white">
                                    <i
                                        class="far fa-calendar-alt text-muted"
                                    ></i>
                                </span>
                                <input
                                    type="date"
                                    class="form-control"
                                    v-model="multiSearch.fecha_ini"
                                    @change="actualizarResumen"
                                />
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6">
                            <label class="form-label">Fecha final</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white">
                                    <i
                                        class="far fa-calendar-alt text-muted"
                                    ></i>
                                </span>
                                <input
                                    type="date"
                                    class="form-control"
                                    v-model="multiSearch.fecha_fin"
                                    @change="actualizarResumen"
                                />
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6">
                            <label class="form-label">Usuario</label>
                            <div class="input-group">
                                <span class="input-group-text bg-white">
                                    <i class="fas fa-user text-muted"></i>
                                </span>
                                <div class="form-control p-0 border-0">
                                    <el-select
                                        v-model="multiSearch.user_id"
                                        placeholder="Todos los usuarios"
                                        filterable
                                        clearable
                                        size="large"
                                        class="w-100 clean-select el-select-input-group-right"
                                        @change="actualizarResumen"
                                    >
                                        <el-option
                                            value=""
                                            label="Todos los usuarios"
                                        />

                                        <el-option
                                            v-for="item in usuarios"
                                            :key="item.id"
                                            :value="item.id"
                                            :label="item.full_name"
                                        />
                                    </el-select>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-3 col-md-6">
                            <label class="form-label">Almacén</label>

                            <div class="input-group">
                                <span class="input-group-text bg-white">
                                    <i class="fas fa-warehouse text-muted"></i>
                                </span>
                                <div class="form-control p-0 border-0">
                                    <el-select
                                        v-model="multiSearch.almacen_id"
                                        placeholder="Todos los almacenes"
                                        filterable
                                        clearable
                                        size="large"
                                        class="w-100 clean-select el-select-input-group-right"
                                        @change="actualizarResumen"
                                    >
                                        <el-option
                                            value=""
                                            label="Todos los almacenes"
                                        />

                                        <el-option
                                            v-for="item in almacens"
                                            :key="item.id"
                                            :value="item.id"
                                            :label="`${item.nombre} - ${item.sucursal?.nombre ?? ''}`"
                                        />
                                    </el-select>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-5 col-md-6">
                            <label class="form-label">Producto</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white">
                                    <i class="fas fa-box text-muted"></i>
                                </span>
                                <div class="form-control p-0 border-0">
                                    <el-select
                                        v-model="multiSearch.producto_id"
                                        placeholder="Buscar por código o nombre"
                                        filterable
                                        remote
                                        clearable
                                        size="large"
                                        class="w-100 clean-select el-select-input-group-right"
                                        :remote-method="buscarProductos"
                                        :loading="cargandoProductos"
                                        @change="actualizarResumen"
                                    >
                                        <el-option
                                            v-for="item in listProductos"
                                            :key="item.id"
                                            :value="item.id"
                                            :label="`${item.codigo} - ${item.nombre}`"
                                        />
                                    </el-select>
                                </div>
                            </div>
                        </div>

                        <div class="col-xl-7 col-md-6">
                            <label class="form-label">Búsqueda general</label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-white">
                                    <i class="fas fa-search text-muted"></i>
                                </span>
                                <input
                                    type="text"
                                    class="form-control"
                                    v-model="multiSearch.search"
                                    placeholder="Buscar por detalle, módulo o documento..."
                                    @input="buscarMovimiento"
                                    @keyup.enter="consultarKardex(1)"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- INDICADORES -->
            <div class="row g-3 mb-3">
                <div class="col-xl-3 col-sm-6">
                    <div class="summary-card">
                        <div class="summary-icon icon-blue">
                            <i class="fas fa-exchange-alt"></i>
                        </div>
                        <div class="summary-content">
                            <span>Total movimientos</span>
                            <h5>{{ totalMovimientos }}</h5>
                            <small>Registros encontrados</small>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="summary-card">
                        <div class="summary-icon icon-green">
                            <i class="fas fa-arrow-down"></i>
                        </div>
                        <div class="summary-content">
                            <span>Total ingresos</span>
                            <h5>{{ getFormatoMoneda(totalIngresos) }}</h5>
                            <small>Cantidades ingresadas</small>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="summary-card">
                        <div class="summary-icon icon-red">
                            <i class="fas fa-arrow-up"></i>
                        </div>
                        <div class="summary-content">
                            <span>Total salidas</span>
                            <h5>{{ getFormatoMoneda(totalSalidas) }}</h5>
                            <small>Cantidades despachadas</small>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-sm-6">
                    <div class="summary-card">
                        <div class="summary-icon icon-purple">
                            <i class="fas fa-coins"></i>
                        </div>
                        <div class="summary-content">
                            <span>Movimiento neto</span>
                            <h5>
                                Bs.
                                {{
                                    getFormatoMoneda(
                                        montoIngresos - montoSalidas,
                                    )
                                }}
                            </h5>
                            <small>Ingresos menos salidas</small>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6">
                    <div class="summary-card">
                        <div class="summary-icon icon-purple">
                            <i class="fas fa-boxes"></i>
                        </div>

                        <div class="summary-content">
                            <span>Costo de inventario vendido</span>
                            <h5>Bs. {{ getFormatoMoneda(costoSalidas) }}</h5>
                            <small>Costo de los productos vendidos</small>
                        </div>
                    </div>
                </div>
                <div class="col-xl-3 col-sm-6">
                    <div class="summary-card">
                        <div class="summary-icon icon-green">
                            <i class="fas fa-chart-line"></i>
                        </div>

                        <div class="summary-content">
                            <span>Ganancia bruta</span>
                            <h5>Bs. {{ getFormatoMoneda(gananciaBruta) }}</h5>
                            <small>Rentabilidad de ventas</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RESUMEN POR MÓDULO -->
            <div class="card border-0 shadow-sm mb-3" v-if="resumen.length">
                <div class="card-header bg-white border-0 px-3 pt-3 pb-2">
                    <div class="d-flex align-items-center gap-2">
                        <div class="section-icon">
                            <i class="fas fa-chart-pie"></i>
                        </div>
                        <div>
                            <h6 class="mb-0 fw-semibold">Resumen por módulo</h6>
                            <small class="text-muted">
                                Distribución de movimientos
                            </small>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-sm clean-table mb-0">
                        <thead>
                            <tr>
                                <th>Módulo</th>
                                <th class="text-center">Movimientos</th>
                                <th class="text-end">Ingresos</th>
                                <th class="text-end">Salidas</th>
                                <th class="text-end">Monto ingreso</th>
                                <th class="text-end">Monto salida</th>
                                <th class="text-end">Costo inventario</th>
                                <th class="text-end">Ganancia bruta</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr v-for="item in resumen" :key="item.modulo">
                                <td>
                                    <span class="module-label">
                                        {{ item.tipo_registro }}
                                    </span>
                                </td>
                                <td class="text-center">
                                    {{ item.movimientos }}
                                </td>
                                <td class="text-end text-success fw-medium">
                                    {{ getFormatoMoneda(item.total_ingreso) }}
                                </td>
                                <td class="text-end text-danger fw-medium">
                                    {{ getFormatoMoneda(item.total_salida) }}
                                </td>
                                <td class="text-end">
                                    {{ getFormatoMoneda(item.monto_ingreso) }}
                                </td>
                                <td class="text-end">
                                    {{ getFormatoMoneda(item.monto_salida) }}
                                </td>
                                <td class="text-end">
                                    {{ getFormatoMoneda(item.costo_salida) }}
                                </td>
                                <td class="text-end text-success fw-medium">
                                    {{ getFormatoMoneda(item.ganancia_bruta) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- DETALLE KARDEX -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-0 p-3">
                    <div
                        class="d-flex justify-content-between align-items-center flex-wrap gap-3"
                    >
                        <!-- TÍTULO -->
                        <div class="d-flex align-items-center gap-2">
                            <div class="section-icon">
                                <i class="fas fa-list-alt"></i>
                            </div>
                            <div>
                                <h6 class="mb-0 fw-semibold">
                                    Movimientos de inventario
                                </h6>
                                <small class="text-muted">
                                    Detalle de operaciones registradas
                                </small>
                            </div>
                        </div>

                        <!-- ACCIONES Y TOTAL -->
                        <div class="d-flex align-items-center gap-3 flex-wrap">
                            <span class="small text-muted">
                                Total:
                                <span
                                    class="badge rounded-pill bg-light text-dark border ms-1"
                                >
                                    {{ kardex.total }} registros
                                </span>
                            </span>

                            <div class="vr"></div>
                            <div class="dropdown">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-secondary dropdown-toggle"
                                    data-bs-toggle="dropdown"
                                    data-bs-auto-close="outside"
                                >
                                    <i class="fas fa-columns me-1"></i>
                                    Columnas
                                    <span class="badge bg-secondary ms-1">
                                        {{ columnasSeleccionadas.length }}
                                    </span>
                                </button>

                                <div
                                    class="dropdown-menu dropdown-menu-end p-3 shadow"
                                    style="
                                        min-width: 260px;
                                        max-height: 400px;
                                        overflow-y: auto;
                                    "
                                >
                                    <div
                                        class="d-flex justify-content-between align-items-center mb-2"
                                    >
                                        <strong class="small"
                                            >Columnas visibles</strong
                                        >

                                        <button
                                            type="button"
                                            class="btn btn-link btn-sm p-0"
                                            @click="seleccionarTodasColumnas"
                                        >
                                            Todas
                                        </button>
                                    </div>

                                    <hr class="my-2" />

                                    <div
                                        v-for="columna in columnasDisponibles"
                                        :key="columna.key"
                                        class="form-check mb-2"
                                    >
                                        <input
                                            class="form-check-input"
                                            type="checkbox"
                                            :id="'columna-' + columna.key"
                                            :checked="
                                                columnasSeleccionadas.includes(
                                                    columna.key,
                                                )
                                            "
                                            @change="
                                                alternarColumna(columna.key)
                                            "
                                        />

                                        <label
                                            class="form-check-label small"
                                            :for="'columna-' + columna.key"
                                        >
                                            {{ columna.label }}
                                        </label>
                                    </div>

                                    <hr class="my-2" />

                                    <button
                                        type="button"
                                        class="btn btn-light btn-sm w-100"
                                        @click="
                                            seleccionarColumnasPredeterminadas
                                        "
                                    >
                                        Restaurar columnas
                                    </button>
                                </div>
                            </div>
                            <button
                                type="button"
                                class="btn btn-sm btn-outline-danger"
                                @click="reportePDF"
                            >
                                <i class="fas fa-file-pdf me-1"></i>
                                PDF
                            </button>

                            <button
                                type="button"
                                class="btn btn-sm btn-outline-success"
                                @click="reporteExcel"
                            >
                                <i class="fas fa-file-excel me-1"></i>
                                Excel
                            </button>
                        </div>
                    </div>
                </div>

                <!-- CARGANDO -->
                <div v-if="cargando" class="loading-overlay">
                    <div
                        class="spinner-border spinner-border-sm text-primary"
                    ></div>
                    <span>Consultando movimientos...</span>
                </div>

                <div class="table-responsive">
                    <table class="table clean-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-3">#</th>

                                <th
                                    v-for="columna in columnasVisibles"
                                    :key="columna.key"
                                >
                                    {{ columna.label }}
                                </th>
                            </tr>
                        </thead>

                        <tbody>
                            <template v-if="kardex.data.length">
                                <tr
                                    v-for="(item, index) in kardex.data"
                                    :key="item.id"
                                >
                                    <td class="ps-3 text-muted">
                                        {{ (kardex.from ?? 1) + index }}
                                    </td>

                                    <td
                                        v-for="columna in columnasVisibles"
                                        :key="columna.key"
                                        :class="{
                                            'text-end': [
                                                'cantidad_ingreso',
                                                'cantidad_salida',
                                                'cantidad_saldo',
                                                'precio',
                                                'monto_ingreso',
                                                'monto_salida',
                                                'cu',
                                                'precio',
                                                'costo_salida',
                                                'ganancia_bruta',
                                            ].includes(columna.key),

                                            'text-success fw-medium':
                                                columna.key ===
                                                'cantidad_ingreso',

                                            'text-danger fw-medium':
                                                columna.key ===
                                                'cantidad_salida',
                                        }"
                                    >
                                        {{
                                            obtenerValorColumna(
                                                item,
                                                columna.key,
                                            )
                                        }}
                                    </td>
                                </tr>
                            </template>

                            <tr v-else>
                                <td
                                    :colspan="columnasVisibles.length + 1"
                                    class="empty-state"
                                >
                                    <i class="far fa-folder-open"></i>

                                    <div class="fw-medium mt-2">
                                        No se encontraron movimientos
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- PAGINACIÓN -->
                <div
                    v-if="kardex.total"
                    class="card-footer bg-white border-0 px-3 py-3"
                >
                    <div
                        class="d-flex justify-content-between align-items-center flex-wrap gap-3"
                    >
                        <small class="text-muted">
                            Mostrando
                            <strong>{{ kardex.from }}</strong>
                            a
                            <strong>{{ kardex.to }}</strong>
                            de
                            <strong>{{ kardex.total }}</strong>
                            registros
                        </small>

                        <nav v-if="kardex.last_page > 1">
                            <ul class="pagination pagination-sm mb-0">
                                <li
                                    v-for="(link, index) in kardex.links"
                                    :key="index"
                                    class="page-item"
                                    :class="{
                                        active: link.active,
                                        disabled: !link.url || cargando,
                                    }"
                                >
                                    <button
                                        type="button"
                                        class="page-link"
                                        :disabled="!link.url || cargando"
                                        @click="cambiarPagina(link.url)"
                                        v-html="link.label"
                                    ></button>
                                </li>
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>
        </div>
    </Content>
</template>

<style scoped></style>
