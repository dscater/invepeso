<script setup>
import Content from "@/Components/Content.vue";
import MiTableSkeleton from "@/Components/MiTableSkeleton.vue";
import MiTable from "@/Components/MiTable.vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import { useTraspasos } from "@/composables/traspasos/useTraspasos";
import { useAxios } from "@/composables/axios/useAxios";
import { ref, onMounted, onBeforeMount } from "vue";
import Formulario from "./Formulario.vue";
const { props: props_page } = usePage();
const props = defineProps({
    almacens: {
        type: Array,
        default: () => [],
    },
});
const { setTraspaso, limpiarTraspaso, form } = useTraspasos();
const { axiosDelete } = useAxios();

const miTable = ref(null);
const headers = [
    {
        label: "Nro.",
        key: "id",
        sortable: true,
        width: "4%",
    },
    {
        label: "ORIGEN ALMACÉN-SUCURSAL",
        key: "ubicacion_origen",
        sortable: true,
    },
    {
        label: "DESTINO ALMACÉN-SUCURSAL",
        key: "ubicacion_destino",
        sortable: true,
    },
    {
        label: "CANTIDAD PRODUCTOS",
        key: "cantidad",
        sortable: true,
    },
    {
        label: "FECHA",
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
    filtro: [],
});

const muestra_formulario = ref(false);

const agregarRegistro = () => {
    limpiarTraspaso();
    muestra_formulario.value = true;
};

const updateDatatable = async () => {
    if (miTable.value) {
        await miTable.value.cargarDatos();
        limpiarTraspaso();
        muestra_formulario.value = false;
    }
};

const eliminarTraspaso = (item) => {
    Swal.fire({
        title: "¿Quierés eliminar este registro?",
        html: `<strong>Nro.: ${item.id}</strong><br/>${item.fecha} ${item.hora ?? ""}`,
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
                route("traspasos.destroy", item.id),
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
    <Head title="Traspaso de Productos"></Head>
    <Content>
        <template #header>
            <div class="row">
                <div class="col-sm-6">
                    <h3 class="m-0">
                        <i class="fa fa-exchange-alt"></i> Traspaso de Productos
                    </h3>
                </div>
                <!-- /.col -->
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item">
                            <Link :href="route('inicio')">Inicio</Link>
                        </li>
                        <li class="breadcrumb-item active">
                            Traspaso de Productos
                        </li>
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
                                    'traspasos.create',
                                )
                            "
                            :href="route('traspasos.create')"
                            class="btn btn-primary text-sm"
                        >
                            <i class="fa fa-plus"></i> Nuevo Traspaso
                        </Link>
                    </div>
                    <div class="col-md-8 my-1">
                        <div class="row justify-content-end">
                            <div class="col-md-6">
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
                            :url="route('traspasos.paginado')"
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
                                <span class="text-dark text-sm"
                                    >{{ item.fecha }}
                                    {{ item.hora ?? "" }}</span
                                >
                            </template>
                            <template #ubicacion_origen="{ item }">
                                <div
                                    :class="{
                                        'text-primary':
                                            item.almacen_origen.id ==
                                            multiSearch.almacen_id,
                                        'text-dark':
                                            item.almacen_origen.id !=
                                            multiSearch.almacen_id,
                                    }"
                                >
                                    <span class="text-sm">{{
                                        item.almacen_origen?.nombre
                                    }}</span>
                                    -
                                    <span class="text-sm">{{
                                        item.sucursal_origen?.nombre
                                    }}</span>
                                </div>
                            </template>
                            <template #ubicacion_destino="{ item }">
                                <div
                                    :class="{
                                        'text-primary':
                                            item.almacen_destino.id ==
                                            multiSearch.almacen_id,
                                        'text-dark':
                                            item.almacen_destino.id !=
                                            multiSearch.almacen_id,
                                    }"
                                >
                                    <span class="text-sm">{{
                                        item.almacen_destino?.nombre
                                    }}</span>
                                    -
                                    <span class="text-sm">{{
                                        item.sucursal_destino?.nombre
                                    }}</span>
                                </div>
                            </template>
                            <template #user="{ item }">
                                <span class=""
                                    >{{ item.user?.nombre }}
                                    {{ item.user?.paterno }}
                                    {{ item.user?.materno }}</span
                                >
                            </template>
                            <template #cantidad="{ item }">
                                <span class="fw-bold fs-6 badge bg-info">{{
                                    item.cantidad
                                }}</span>
                            </template>
                            <template #accion="{ item }">
                                <template
                                    v-if="
                                        props_page.auth?.user.permisos == '*' ||
                                        props_page.auth?.user.permisos.includes(
                                            'traspasos.index',
                                        )
                                    "
                                >
                                    <el-tooltip
                                        class="box-item"
                                        effect="dark"
                                        content="Pdf Traspaso"
                                        placement="left-start"
                                    >
                                        <a
                                            class="btn btn-primary"
                                            :href="
                                                route('traspasos.pdf', item.id)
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
                                            'traspasos.edit',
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
                                                route('traspasos.edit', item.id)
                                            "
                                        >
                                            <i class="fa fa-pen"></i></Link
                                    ></el-tooltip>
                                </template>
                                <template
                                    v-if="
                                        props_page.auth?.user.permisos == '*' ||
                                        props_page.auth?.user.permisos.includes(
                                            'traspasos.destroy',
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
                                            @click="eliminarTraspaso(item)"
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
