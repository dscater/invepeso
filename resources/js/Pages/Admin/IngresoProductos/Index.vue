<script setup>
import Content from "@/Components/Content.vue";
import MiTableSkeleton from "@/Components/MiTableSkeleton.vue";
import MiTable from "@/Components/MiTable.vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import { useIngresoProductos } from "@/composables/ingreso_productos/useIngresoProductos";
import { useAxios } from "@/composables/axios/useAxios";
import { ref, onMounted, onBeforeMount } from "vue";
import Formulario from "./Formulario.vue";
const { props: props_page } = usePage();
const props = defineProps({
    almacens: {
        type: Array,
        default: () => [],
    },
    proveedors: {
        type: Array,
        default: () => [],
    },
});
const { setIngresoProducto, limpiarIngresoProducto, form } =
    useIngresoProductos();
const { axiosDelete } = useAxios();

const miTable = ref(null);
const headers = [
    {
        label: "CÓDIGO",
        key: "codigo",
        sortable: true,
        width: "4%",
    },
    {
        label: "ALMACÉN-SUCURSAL",
        key: "ubicacion",
        sortable: true,
    },
    {
        label: "PROVEEDOR",
        key: "proveedor.nombre",
        sortable: true,
    },
    {
        label: "TIPO DE INGRESO",
        key: "tipo_ingreso.nombre",
        sortable: true,
    },
    {
        label: "TOTAL BS.",
        key: "total",
        sortable: true,
    },
    {
        label: "SALDO BS.",
        key: "saldo",
        sortable: true,
    },
    {
        label: "VERIFICADO / FALTANTES",
        key: "estado",
        sortable: true,
    },
    {
        label: "FECHA ORDEN COMPRA",
        key: "fecha",
        sortable: true,
    },
    {
        label: "FECHA REGISTRO",
        key: "fecha_registro",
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
    fecha_ini: "",
    fecha_fin: "",
    almacen_id: "",
    proveedor_id: "",
    filtro: [],
});

const muestra_formulario = ref(false);

const agregarRegistro = () => {
    limpiarIngresoProducto();
    muestra_formulario.value = true;
};

const updateDatatable = async () => {
    if (miTable.value) {
        await miTable.value.cargarDatos();
        limpiarIngresoProducto();
        muestra_formulario.value = false;
    }
};

const eliminarIngresoProducto = (item) => {
    Swal.fire({
        title: "¿Quierés eliminar este registro?",
        html: `<strong>${item.codigo}</strong><br/><i class="fa fa-warehouse"></i> ${item.almacen.nombre} - ${item.sucursal.nombre}<br/><i class="fa fa-truck"></i> ${item.proveedor.nombre}`,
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
            let respuesta = await axiosDelete(
                route("ingreso_productos.destroy", item.id),
            );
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
</script>
<template>
    <Head title="Historial de Compras"></Head>
    <Content>
        <template #header>
            <div class="row">
                <div class="col-sm-6">
                    <h3 class="m-0">
                        <i class="fa fa-boxes"></i> Historial de Compras
                    </h3>
                </div>
                <!-- /.col -->
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item">
                            <Link :href="route('inicio')">Inicio</Link>
                        </li>
                        <li class="breadcrumb-item active">
                            Historial de Compras
                        </li>
                    </ol>
                </div>
                <!-- /.col -->
            </div>
            <!-- /.row -->
        </template>
        <div class="row">
            <div class="col-md-12">
                <div class="row g-1">
                    <div class="col-md-3">
                        <Link
                            v-if="
                                props_page.auth?.user.permisos == '*' ||
                                props_page.auth?.user.permisos.includes(
                                    'ingreso_productos.create',
                                )
                            "
                            :href="route('ingreso_productos.create')"
                            class="btn btn-primary text-sm"
                        >
                            <i class="fa fa-plus"></i> Nueva Compra
                        </Link>
                    </div>
                    <div class="col-md-9 my-1">
                        <div class="row justify-content-end g-1">
                            <div class="col-md-3">
                                <label class="text-xs">Proveedor</label>
                                <el-select
                                    v-model="multiSearch.proveedor_id"
                                    no-data-text="Sin datos"
                                    no-match-text="Sin resultados"
                                    placeholder="Todos"
                                    filterable
                                    clearable
                                >
                                    <el-option
                                        value=""
                                        label="Todos"
                                    ></el-option>
                                    <el-option
                                        v-for="item in proveedors"
                                        :key="item.id"
                                        :value="item.id"
                                        :label="`${item.nombre}`"
                                    ></el-option>
                                </el-select>
                            </div>
                            <div class="col-md-3">
                                <label class="text-xs">Almacén</label>
                                <el-select
                                    v-model="multiSearch.almacen_id"
                                    no-data-text="Sin datos"
                                    no-match-text="Sin resultados"
                                    placeholder="Todos"
                                    filterable
                                    clearable
                                >
                                    <el-option
                                        value=""
                                        label="Todos"
                                    ></el-option>
                                    <el-option
                                        v-for="item in almacens"
                                        :key="item.id"
                                        :value="item.id"
                                        :label="`${item.nombre} ${item.sucursal ? ' - ' + item.sucursal.nombre : ''}`"
                                    ></el-option>
                                </el-select>
                            </div>
                            <div class="col-md-6">
                                <label class="text-xs">Fecha </label>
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
                            :url="route('ingreso_productos.paginado')"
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
                                <span class=""
                                    >{{ item.fecha }}
                                    {{ item.hora ?? "" }}</span
                                >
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
                            <template #total="{ item }">
                                <span class="badge text-sm bg-success">{{
                                    item.total
                                }}</span>
                            </template>
                            <template #saldo="{ item }">
                                <span class="badge text-sm bg-danger">{{
                                    item.saldo
                                }}</span>
                            </template>
                            <template #estado="{ item }">
                                <div
                                    class="text-sm badge"
                                    :class="{
                                        'bg-success':
                                            item.estado_ingreso == 'VERIFICADO',
                                        'bg-dark-gray':
                                            item.estado_ingreso != 'VERIFICADO',
                                    }"
                                >
                                    {{ item.estado_ingreso }}
                                </div>
                                <br />
                                <div
                                    class="badge text-sm"
                                    v-if="
                                        item.estado_ingreso == 'VERIFICADO' &&
                                        (item.estado_faltantes == 'PENDIENTE' ||
                                            item.estado_faltantes == 'COMPLETO')
                                    "
                                    :class="{
                                        'bg-warning':
                                            item.estado_faltantes ==
                                            'PENDIENTE',
                                        bgActivo:
                                            item.estado_faltantes == 'COMPLETO',
                                    }"
                                >
                                    {{
                                        item.estado_faltantes == "PENDIENTE"
                                            ? "FALTANTES PENDIENTES"
                                            : "FALTANTES COMPLETO"
                                    }}
                                </div>
                            </template>
                            <template #accion="{ item }">
                                <template
                                    v-if="
                                        item.estado_ingreso == 'VERIFICADO' &&
                                        (props_page.auth?.user.permisos ==
                                            '*' ||
                                            props_page.auth?.user.permisos.includes(
                                                'ingreso_productos.index',
                                            ))
                                    "
                                >
                                    <el-tooltip
                                        class="box-item"
                                        effect="dark"
                                        content="Recepción de Productos"
                                        placement="left-start"
                                    >
                                        <a
                                            class="btn btn-info"
                                            :href="
                                                route(
                                                    'ingreso_productos.verificar_pdf',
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
                                            'ingreso_productos.index',
                                        )
                                    "
                                >
                                    <el-tooltip
                                        class="box-item"
                                        effect="dark"
                                        content="Orden de Pdf"
                                        placement="left-start"
                                    >
                                        <a
                                            class="btn btn-primary"
                                            :href="
                                                route(
                                                    'ingreso_productos.pdf',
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
                                            'ingreso_productos.index',
                                        )
                                    "
                                >
                                    <el-tooltip
                                        class="box-item"
                                        effect="dark"
                                        content="Pagos por Compra"
                                        placement="left-start"
                                    >
                                        <a
                                            class="btn btn-default bgPrecargado"
                                            :href="
                                                route(
                                                    'ingreso_productos.pdf_pagos',
                                                    item.id,
                                                )
                                            "
                                            target="_blank"
                                        >
                                            <i class="fa fa-file-pdf"></i> </a
                                    ></el-tooltip>
                                </template>
                                <template
                                    v-if="
                                        props_page.auth?.user.permisos == '*' ||
                                        props_page.auth?.user.permisos.includes(
                                            'ingreso_productos.edit',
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
                                            :disabled="true"
                                            class="btn btn-warning"
                                            :href="
                                                route(
                                                    'ingreso_productos.edit',
                                                    item.id,
                                                )
                                            "
                                        >
                                            <i class="fa fa-pen"></i></Link
                                    ></el-tooltip>
                                </template>

                                <template
                                    v-if="
                                        props_page.auth?.user.permisos == '*' ||
                                        props_page.auth?.user.permisos.includes(
                                            'ingreso_productos.destroy',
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
                                            @click="
                                                eliminarIngresoProducto(item)
                                            "
                                        >
                                            <i
                                                class="fa fa-trash-alt"
                                            ></i></button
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
