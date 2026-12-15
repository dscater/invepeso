<script setup>
import Content from "@/Components/Content.vue";
import MiTableSkeleton from "@/Components/MiTableSkeleton.vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import { useKardexProductos } from "@/composables/kardex_productos/useKardexProductos";
import { useAxios } from "@/composables/axios/useAxios";
import { ref, onMounted, onBeforeMount } from "vue";
const { props: props_page } = usePage();

const props = defineProps({
    almacens: {
        type: Array,
        default: () => [],
    },
    usuarios: {
        type: Array,
        default: () => [],
    },
});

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
                params: { q: busqueda },
            });

            // Ignorar respuestas de búsquedas anteriores.
            if (peticion === ultimaBusqueda) {
                listProductos.value = response.data;
            }
        } catch (error) {
            if (peticion === ultimaBusqueda) {
                listProductos.value = [];
                console.error("Error al buscar productos:", error);
            }
        } finally {
            if (peticion === ultimaBusqueda) {
                cargandoProductos.value = false;
            }
        }
    }, 300);
};

const resumen = ref({});

const cargarResumen = async () => {
    try {
        const res = await axios.get(route("kardex_productos.resumen"), {
            params: multiSearch.value,
        });
        resumen.value = res.data.resumen;
    } catch (e) {
        console.log(e);
    } finally {
    }
};

onBeforeMount(() => {
    // cargarResumen();
});

const actualizarResumen = () => {
    // cargarResumen();
};

const { setKardexProducto, limpiarKardexProducto, form } = useKardexProductos();
const { axiosDelete } = useAxios();

const getFechaAtual = () => {
    const today = new Date();
    const year = today.getFullYear();
    const month = String(today.getMonth() + 1).padStart(2, "0");
    const day = String(today.getDate()).padStart(2, "0");
    return `${year}-${month}-${day}`;
};
const multiSearch = ref({
    search: "",
    almacen_id: "",
    producto_id: "",
    fecha_ini: getFechaAtual(),
    fecha_fin: getFechaAtual(),
    user_id: "",
    filtro: [],
});
</script>
<template>
    <Head title="Movimiento diario"></Head>
    <Content>
        <template #header>
            <div class="row">
                <div class="col-sm-6">
                    <h3 class="m-0">
                        <i class="fa fa-table"></i> Movimiento diario
                    </h3>
                </div>
                <!-- /.col -->
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item">
                            <Link :href="route('inicio')">Inicio</Link>
                        </li>
                        <li class="breadcrumb-item active">
                            Movimiento diario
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
                        <div class="row g-1">
                            <div class="col-6">
                                <span class="text-muted text-xs">Desde</span>
                                <input
                                    type="date"
                                    class="form-control"
                                    v-model="multiSearch.fecha_ini"
                                    @keyup="actualizarResumen"
                                    @change="actualizarResumen"
                                />
                            </div>
                            <div class="col-6">
                                <span class="text-muted text-xs">Hasta</span>
                                <input
                                    type="date"
                                    class="form-control"
                                    v-model="multiSearch.fecha_fin"
                                    @keyup="actualizarResumen"
                                    @change="actualizarResumen"
                                />
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <span class="text-muted text-xs">Usuario</span>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fa fa-users"></i>
                            </span>
                            <div class="form-control border-0 p-0">
                                <el-select
                                    v-model="multiSearch.user_id"
                                    class="el-select-input-group-right"
                                    no-data-text="Sin datos"
                                    no-match-text="Sin resultados"
                                    placeholder="Todos los usuarios"
                                    filterable
                                    clearable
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
                                        :label="`${item.full_name}`"
                                    ></el-option>
                                </el-select>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <span class="text-muted text-xs">Almacén</span>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fa fa-warehouse"></i>
                            </span>
                            <div class="form-control border-0 p-0">
                                <el-select
                                    v-model="multiSearch.almacen_id"
                                    class="el-select-input-group-right"
                                    no-data-text="Sin datos"
                                    no-match-text="Sin resultados"
                                    placeholder="Todos los almacenes"
                                    filterable
                                    clearable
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
                                        :label="`${item.nombre} - ${item.sucursal.nombre}`"
                                    ></el-option>
                                </el-select>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <span class="text-muted text-xs">Producto</span>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="fa fa-box"></i>
                            </span>
                            <div class="form-control border-0 p-0">
                                <el-select
                                    v-model="multiSearch.producto_id"
                                    class="el-select-input-group-left"
                                    no-data-text="Sin datos"
                                    no-match-text="Sin resultados"
                                    loading-text="Buscando..."
                                    placeholder="Escribe el código o nombre"
                                    filterable
                                    remote
                                    clearable
                                    :remote-method="buscarProductos"
                                    :loading="cargandoProductos"
                                    :reserve-keyword="true"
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
                </div>
            </div>
            <div class="col-12">
                <div class="alert alert-warning">
                    <i class="fa fa-info"></i> En desarrollo...
                </div>
            </div>
        </div>
    </Content>
</template>
