<script setup>
import Content from "@/Components/Content.vue";
import MiTableSkeleton from "@/Components/MiTableSkeleton.vue";
import MiTable from "@/Components/MiTable.vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import { useVentas } from "@/composables/ventas/useVentas";
import { useAxios } from "@/composables/axios/useAxios";
import { onBeforeMount, ref } from "vue";
import Formulario from "./Formulario.vue";
import { useDate } from "@/composables/useDate.js";
const props = defineProps({
    tipo_ventas: {
        type: Array,
        default: () => [],
    },
});
const { props: props_page } = usePage();

const { setVenta, limpiarVenta, form } = useVentas();
const { axiosDelete } = useAxios();

const miTable = ref(null);
const headers = [
    {
        label: "Código",
        key: "codigo_venta",
        sortable: true,
        width: "4%",
    },
    {
        label: "ALMACÉN-SUCURSAL",
        key: "ubicacion",
        sortable: true,
    },
    {
        label: "CLIENTE",
        key: "cliente",
        sortable: true,
    },
    {
        label: "TOTAL BS.",
        key: "total",
        sortable: true,
    },
    {
        label: "TIPO DE VENTA",
        key: "tipo_venta",
        sortable: true,
    },
    {
        label: "TIPO DE PAGO",
        key: "tipo_pago",
        sortable: true,
    },
    {
        label: "SALDO BS.",
        key: "saldo",
        sortable: true,
    },
    {
        label: "FECHA VENTA",
        key: "fecha",
        sortable: true,
    },
    {
        label: "FECHA REGISTRO",
        key: "fecha_registro",
        sortable: true,
    },
    {
        label: "RESPONSABLE",
        key: "user",
        sortable: true,
    },
    {
        label: "ACCIÓN",
        key: "accion",
        fixed: "right",
        width: "4%",
    },
];

const multiSearch = ref({
    search: "",
    fecha_ini: useDate().getFechaActual(),
    fecha_fin: useDate().getFechaActual(),
    cliente_id: "",
    tipo_venta: "",
    filtro: [],
});

const listClientes = ref([]);
const cargandoClientes = ref(false);

let temporizadorClientes = null;
let ultimaBusqueda = 0;

const buscarClientes = (texto) => {
    clearTimeout(temporizadorClientes);

    const busqueda = texto?.trim() ?? "";
    const peticion = ++ultimaBusqueda;

    if (busqueda.length < 2) {
        listClientes.value = [];
        cargandoClientes.value = false;
        return;
    }

    temporizadorClientes = setTimeout(async () => {
        cargandoClientes.value = true;

        try {
            const response = await axios.get("/admin/clientes/buscar", {
                params: { q: busqueda },
            });

            // Ignorar respuestas de búsquedas anteriores.
            if (peticion === ultimaBusqueda) {
                listClientes.value = response.data;
            }
        } catch (error) {
            if (peticion === ultimaBusqueda) {
                listClientes.value = [];
                console.error("Error al buscar clientes:", error);
            }
        } finally {
            if (peticion === ultimaBusqueda) {
                cargandoClientes.value = false;
            }
        }
    }, 300);
};

const muestra_formulario = ref(false);

const agregarRegistro = () => {
    limpiarVenta();
    muestra_formulario.value = true;
};

const updateDatatable = async () => {
    if (miTable.value) {
        await miTable.value.cargarDatos();
        limpiarVenta();
        muestra_formulario.value = false;
    }
};

const eliminarVenta = (item) => {
    Swal.fire({
        // icon: "question",
        title: "¿Quierés eliminar/anular este registro?",
        html: `<strong>${item.codigo_venta}</strong>`,
        showCancelButton: true,
        confirmButtonText: "Si, eliminar",
        cancelButtonText: "No, cancelar",
        denyButtonText: `No, cancelar`,
        customClass: {
            confirmButton: "btn-danger",
        },
    }).then(async (result) => {
        /* Read more about isConfirmed, isDenied below */
        if (result.isConfirmed) {
            let respuesta = await axiosDelete(route("ventas.destroy", item.id));
            if (respuesta && respuesta.sw) {
                updateDatatable();
            }
        }
    });
};

const tablaLista = ref(false);
const tablaError = ref(false);

function tablaPreparada() {
    tablaLista.value = true;
    tablaError.value = false;
}

function tablaConError() {
    tablaError.value = true;
}

const resumen = ref({
    total_cancelado: 0,
    total_saldo: 0,
    total_efectivo: 0,
    total_qr: 0,
});

const cargarResumen = async () => {
    try {
        const res = await axios.get(route("ventas.resumen"), {
            params: multiSearch.value,
        });
        resumen.value = res.data.resumen;
    } catch (e) {
        console.log(e);
    } finally {
    }
};

onBeforeMount(() => {
    cargarResumen();
});

const actualizarResumen = () => {
    cargarResumen();
};
</script>
<template>
    <Head title="Ventas"></Head>
    <Content>
        <template #header>
            <div class="row">
                <div class="col-sm-6">
                    <h3 class="m-0"><i class="fa fa-list-alt"></i> Ventas</h3>
                </div>
                <!-- /.col -->
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item">
                            <Link :href="route('inicio')">Inicio</Link>
                        </li>
                        <li class="breadcrumb-item active">Ventas</li>
                    </ol>
                </div>
                <!-- /.col -->
            </div>
            <!-- /.row -->
        </template>
        <div class="row">
            <div class="col-md-12">
                <div class="row">
                    <div class="col-md-4">
                        <Link
                            v-if="
                                props_page.auth?.user.permisos == '*' ||
                                props_page.auth?.user.permisos.includes(
                                    'ventas.create',
                                )
                            "
                            :href="route('ventas.create')"
                            class="btn btn-primary text-sm"
                        >
                            <i class="fa fa-plus"></i> Nueva Venta
                        </Link>
                        <Link
                            v-if="
                                props_page.auth?.user.permisos == '*' ||
                                props_page.auth?.user.permisos.includes(
                                    'ventas.eliminados',
                                )
                            "
                            :href="route('ventas.eliminados')"
                            class="btn btn-danger text-sm ms-1"
                        >
                            <i class="fa fa-trash-alt"></i> Eliminados/Anulados
                        </Link>
                    </div>

                    <div class="col-12">
                        <div class="row g-2">
                            <!-- TOTAL CANCELADO -->
                            <div class="col-6 col-lg-3">
                                <div
                                    class="card border-0 shadow-sm h-100 bg-success bg-opacity-10"
                                >
                                    <div class="card-body p-3">
                                        <div
                                            class="d-flex align-items-center justify-content-between mb-2"
                                        >
                                            <span
                                                class="text-success fw-semibold small"
                                            >
                                                TOTAL CANCELADO
                                            </span>
                                            <i
                                                class="fas fa-wallet text-success fs-4"
                                            ></i>
                                        </div>
                                        <h4 class="fw-bold text-success mb-1">
                                            Bs.
                                            {{
                                                Number(
                                                    resumen.total_cancelado ||
                                                        0,
                                                ).toFixed(2)
                                            }}
                                        </h4>
                                        <small class="text-success">
                                            Pagos realizados
                                        </small>
                                    </div>
                                </div>
                            </div>

                            <!-- TOTAL SALDO -->
                            <div class="col-6 col-lg-3">
                                <div
                                    class="card border-0 shadow-sm h-100"
                                    style="background-color: #fff8e7"
                                >
                                    <div class="card-body p-3">
                                        <div
                                            class="d-flex align-items-center justify-content-between mb-2"
                                        >
                                            <span
                                                class="fw-semibold small"
                                                style="color: #b7791f"
                                            >
                                                TOTAL SALDO
                                            </span>
                                            <i
                                                class="fas fa-exclamation-circle fs-4"
                                                style="color: #d69e36"
                                            ></i>
                                        </div>
                                        <h4
                                            class="fw-bold mb-1"
                                            style="color: #946c20"
                                        >
                                            Bs.
                                            {{
                                                Number(
                                                    resumen.total_saldo || 0,
                                                ).toFixed(2)
                                            }}
                                        </h4>
                                        <small style="color: #b7791f">
                                            Pendiente de pago
                                        </small>
                                    </div>
                                </div>
                            </div>

                            <!-- TOTAL EFECTIVO -->
                            <div class="col-6 col-lg-3">
                                <div
                                    class="card border-0 shadow-sm h-100 bg-primary bg-opacity-10"
                                >
                                    <div class="card-body p-3">
                                        <div
                                            class="d-flex align-items-center justify-content-between mb-2"
                                        >
                                            <span
                                                class="text-primary fw-semibold small"
                                            >
                                                TOTAL EFECTIVO
                                            </span>
                                            <i
                                                class="fas fa-money-bill-wave text-primary fs-4"
                                            ></i>
                                        </div>
                                        <h4 class="fw-bold text-primary mb-1">
                                            Bs.
                                            {{
                                                Number(
                                                    resumen.total_efectivo || 0,
                                                ).toFixed(2)
                                            }}
                                        </h4>
                                        <small class="text-primary">
                                            Pagos en efectivo
                                        </small>
                                    </div>
                                </div>
                            </div>

                            <!-- TOTAL QR -->
                            <div class="col-6 col-lg-3">
                                <div
                                    class="card border-0 shadow-sm h-100 bg-info bg-opacity-10"
                                >
                                    <div class="card-body p-3">
                                        <div
                                            class="d-flex align-items-center justify-content-between mb-2"
                                        >
                                            <span
                                                class="text-info fw-semibold small"
                                            >
                                                TOTAL QR
                                            </span>
                                            <i
                                                class="fas fa-qrcode text-info fs-4"
                                            ></i>
                                        </div>
                                        <h4 class="fw-bold text-info mb-1">
                                            Bs.
                                            {{
                                                Number(
                                                    resumen.total_qr || 0,
                                                ).toFixed(2)
                                            }}
                                        </h4>
                                        <small class="text-info">
                                            Pagos mediante QR
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-12 my-1">
                        <div class="row justify-content-end g-1">
                            <div class="col-md-3">
                                <label class="text-xs">Tipo de Venta</label>
                                <el-select
                                    v-model="multiSearch.tipo_venta"
                                    no-data-text="Sin datos"
                                    no-match-text="Sin resultados"
                                    placeholder="Todos"
                                    filtereable
                                    clearable
                                    @change="actualizarResumen"
                                >
                                    <el-option
                                        value=""
                                        label="Todos"
                                    ></el-option>
                                    <el-option
                                        v-for="item in tipo_ventas"
                                        :key="item.value"
                                        :value="item.value"
                                        :label="item.label"
                                    ></el-option>
                                </el-select>
                            </div>
                            <div class="col-md-4">
                                <label class="text-xs">Fecha de Venta </label>
                                <div class="row g-1">
                                    <div class="col-6">
                                        <input
                                            type="date"
                                            v-model="multiSearch.fecha_ini"
                                            class="form-control"
                                            @change="actualizarResumen"
                                        />
                                    </div>
                                    <div class="col-6">
                                        <input
                                            type="date"
                                            v-model="multiSearch.fecha_fin"
                                            class="form-control"
                                            @change="actualizarResumen"
                                        />
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-5">
                                <label class="text-xs"
                                    >Cliente
                                    <small class="text-muted text-xxs"
                                        >(Ingresa al menos 2 carácteres)</small
                                    ></label
                                >
                                <div class="input-group">
                                    <span class="input-group-text">
                                        <i class="fa fa-user-friends"></i>
                                    </span>
                                    <div class="form-control border-0 p-0">
                                        <el-select
                                            v-model="multiSearch.cliente_id"
                                            class="w-100 el-select-input-group-left"
                                            no-data-text="Sin datos"
                                            no-match-text="Sin resultados"
                                            loading-text="Buscando..."
                                            placeholder="Buscar cliente"
                                            filterable
                                            remote
                                            clearable
                                            :remote-method="buscarClientes"
                                            :loading="cargandoClientes"
                                            reserve-keyword
                                            @change="actualizarResumen"
                                        >
                                            <el-option
                                                v-for="cliente in listClientes"
                                                :key="cliente.id"
                                                :value="cliente.id"
                                                :label="`${cliente.nombre} ${cliente.paterno} ${cliente.materno ?? ''} - ${cliente.ci} ${cliente.ci_exp}`"
                                            />
                                        </el-select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-12">
                        <div
                            v-if="!tablaLista && !tablaError"
                            class="table-loading-overlay"
                        >
                            <MiTableSkeleton
                                theme="light"
                                responsive
                                responsive-breakpoint="900px"
                                :rows="8"
                                :columns="headers.length || 5"
                                :show-toolbar="true"
                                :show-pagination="true"
                            />
                        </div>

                        <div v-if="tablaError" class="table-error-message">
                            No se pudieron cargar los registros.
                        </div>
                        <MiTable
                            v-show="tablaLista"
                            :tableClass="'bg-white mitabla'"
                            ref="miTable"
                            :cols="headers"
                            :api="true"
                            :url="route('ventas.paginado')"
                            :numPages="5"
                            :multiSearch="multiSearch"
                            :syncOrderBy="'id'"
                            :syncOrderAsc="'DESC'"
                            table-responsive
                            :header-class="'bg__primary'"
                            fixed-header
                            @ready="tablaPreparada"
                            @load-error="tablaConError"
                        >
                            <template #fecha="{ item }">
                                <span class="text-dark text-sm">{{
                                    item.fecha_hora_t
                                }}</span>
                            </template>
                            <template #ubicacion="{ item }">
                                <span class="text-dark text-sm">{{
                                    item.almacen?.nombre
                                }}</span>
                                -
                                <span class="text-dark text-sm">{{
                                    item.sucursal?.nombre
                                }}</span>
                            </template>

                            <template #cliente="{ item }">
                                <span class="text-dark text-sm">{{
                                    item.cliente?.nombre
                                }}</span
                                ><br />
                                <span class="text-dark text-sm"
                                    >{{ item.cliente?.tipo_documento?.nombre }}
                                    {{ item.nit_ci }}</span
                                >
                            </template>
                            <template #total="{ item }">
                                <span class="fw-bold fs-6 badge bg-success">{{
                                    item.total
                                }}</span>
                            </template>
                            <template #user="{ item }">
                                <span class=""
                                    >{{ item.user?.nombre }}
                                    {{ item.user?.paterno }}
                                    {{ item.user?.materno }}</span
                                >
                            </template>
                            <template #accion="{ item }">
                                <template
                                    v-if="
                                        props_page.auth?.user.permisos == '*' ||
                                        props_page.auth?.user.permisos.includes(
                                            'ventas.index',
                                        )
                                    "
                                >
                                    <el-tooltip
                                        class="box-item"
                                        effect="dark"
                                        content="Pdf Rollo"
                                        placement="left-start"
                                    >
                                        <a
                                            class="btn btn-info"
                                            :href="
                                                route(
                                                    'ventas.pdf_rollo',
                                                    item.id,
                                                )
                                            "
                                            target="_blank"
                                        >
                                            <i class="fa fa-file-pdf"></i></a
                                    ></el-tooltip>
                                </template>
                                <template
                                    v-if="
                                        props_page.auth?.user.permisos == '*' ||
                                        props_page.auth?.user.permisos.includes(
                                            'ventas.index',
                                        )
                                    "
                                >
                                    <el-tooltip
                                        class="box-item"
                                        effect="dark"
                                        content="Pdf Carta"
                                        placement="left-start"
                                    >
                                        <a
                                            class="btn btn-primary"
                                            :href="route('ventas.pdf', item.id)"
                                            target="_blank"
                                        >
                                            <i class="fa fa-file-pdf"></i></a
                                    ></el-tooltip>
                                </template>
                                <template
                                    v-if="
                                        item.tipo_venta == 'CRÉDITO' &&
                                        (props_page.auth?.user.permisos ==
                                            '*' ||
                                            props_page.auth?.user.permisos.includes(
                                                'ventas.cobros',
                                            ))
                                    "
                                >
                                    <el-tooltip
                                        class="box-item"
                                        effect="dark"
                                        content="Pdf Cobros"
                                        placement="left-start"
                                    >
                                        <a
                                            class="btn btn-default bgPrecargado"
                                            :href="
                                                route(
                                                    'ventas.pdf_cobros',
                                                    item.id,
                                                )
                                            "
                                            target="_blank"
                                        >
                                            <i class="fa fa-file-pdf"></i></a
                                    ></el-tooltip>
                                </template>
                                <template
                                    v-if="
                                        props_page.auth?.user.permisos == '*' ||
                                        props_page.auth?.user.permisos.includes(
                                            'ventas.edit',
                                        )
                                    "
                                >
                                    <el-tooltip
                                        class="box-item"
                                        effect="dark"
                                        content="Editar"
                                        placement="left-start"
                                    >
                                        <Link
                                            class="btn btn-warning"
                                            :href="
                                                route('ventas.edit', item.id)
                                            "
                                        >
                                            <i class="fa fa-pen"></i></Link
                                    ></el-tooltip>
                                </template>
                                <template
                                    v-if="
                                        props_page.auth?.user.permisos == '*' ||
                                        props_page.auth?.user.permisos.includes(
                                            'ventas.destroy',
                                        )
                                    "
                                >
                                    <el-tooltip
                                        class="box-item"
                                        effect="dark"
                                        content="Eliminar"
                                        placement="left-start"
                                    >
                                        <button
                                            class="btn btn-danger"
                                            @click="eliminarVenta(item)"
                                        >
                                            <i class="fa fa-ban"></i></button
                                    ></el-tooltip>
                                </template>
                            </template>
                        </MiTable>
                    </div>
                </div>
            </div>
        </div>
        <Formulario
            v-if="muestra_formulario"
            :muestra_formulario="muestra_formulario"
            :form="form"
            @envio-formulario="updateDatatable"
            @cerrar-formulario="muestra_formulario = false"
        ></Formulario>
    </Content>
</template>
