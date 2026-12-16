<script setup>
// TOAST
import { toast } from "vue3-toastify";
import "vue3-toastify/dist/index.css";
import { watch, ref, computed, onMounted, nextTick } from "vue";
import MiPaginacion from "@/Components/MiPaginacion.vue";
import InputMonto from "@/Components/InputMonto.vue";
import { useFormater } from "@/composables/useFormater";
const props = defineProps({
    form: {
        type: Object,
    },
    almacens: {
        type: Array,
        default: () => [],
    },
    categorias: {
        type: Array,
        default: () => [],
    },
    marcas: {
        type: Array,
        default: () => [],
    },
    proveedors: {
        type: Array,
        default: () => [],
    },
    tipo_ingresos: {
        type: Array,
        default: () => [],
    },
});

const { getFormatoMoneda } = useFormater();

const enviando = ref(false);
const form = props.form;

const textBtn = computed(() => {
    if (enviando.value) {
        return `<i class="fa fa-spin fa-spinner"></i> Enviando...`;
    }
    if (form.id == 0) {
        return `<i class="fa fa-save"></i> Registrar Orden de Compra`;
    }
    return `<i class="fa fa-edit"></i> Actualizar Orden de Compra`;
});

const enviarFormulario = () => {
    enviando.value = true;
    form.almacen_id = almacen_id.value;
    let url =
        form.id == 0
            ? route("ingreso_productos.store")
            : route("ingreso_productos.update", form.id);

    form.post(url, {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: (response) => {
            console.log("correcto");
            const success =
                response.props.flash.success ?? "Proceso realizado con éxito";

            const url_blank = response.props.url_blank ?? null;
            Swal.fire({
                icon: "success",
                title: "Correcto",
                html: `<strong>${success}</strong>`,
                confirmButtonText: `Aceptar`,
                customClass: {
                    confirmButton: "btn-alert-success",
                },
            });

            if (url_blank) {
                window.open(url_blank, "_blank");
            }

            cargarProductos();
            emits("envio-formulario");
        },
        onError: (err, code) => {
            console.log(code ?? "");
            if (Object.keys(form.errors).length > 0) {
                const errores = Object.values(form.errors)
                    .map((error) => `<li>${error}</li>`)
                    .join("");

                Swal.fire({
                    icon: "error",
                    title: "Errores de validación",
                    html: `
                <p>Existen errores en el formulario:</p>
                <ul style="text-align:left;">
                    ${errores}
                </ul>
            `,
                    confirmButtonText: "Aceptar",
                    customClass: {
                        confirmButton: "btn-error",
                    },
                });
            } else {
                Swal.fire({
                    icon: "error",
                    title: "Error",
                    text: "Ocurrió un error inesperado, contacte con el administrador.",
                    confirmButtonText: "Aceptar",
                    customClass: {
                        confirmButton: "btn-error",
                    },
                });
            }
        },
        onFinish: () => {
            enviando.value = false;
        },
    });
};

const emits = defineEmits(["envio-formulario"]);

// const listAlmacens = ref([]);
// const listTipoIngresos = ref([]);
const tipo_ingreso_id_default = ref("");
// const listProveedors = ref([]);
// const listCategorias = ref([]);
// const listMarcas = ref([]);
const listProductoAlmacens = ref([]);
const loadingLista = ref(true);
const almacen_id = ref("");
const categoria_id = ref("todos");
const marca_id = ref("todos");
const nombreProducto = ref("");
const currentPage = ref(1);
const perPage = ref(24);
const total_registros = ref(0);
const cambioDePagina = async (value) => {
    loadingLista.value = true;
    currentPage.value = value;
    cargarProductos();
};
const cargarProductos = async () => {
    loadingLista.value = true;
    try {
        const res = await axios.get(route("producto_sucursals.paginado"), {
            params: {
                perPage: perPage.value,
                page: currentPage.value,
                almacen_id: almacen_id.value,
                categoria_id: categoria_id.value,
                marca_id: marca_id.value,
                nombreProducto: nombreProducto.value,
                activo: 1,
            },
        });
        listProductoAlmacens.value = res.data.data.map((item) => ({
            ...item,
            cantidad: 1,
            costo: item.precio_compra,
            tipo_ingreso_id: tipo_ingreso_id_default.value,
        }));
        total_registros.value = res.data.total;
    } catch (e) {
        console.log(e);
    } finally {
        loadingLista.value = false;
    }
};

const detectarCambioSelect = () => {
    currentPage.value = 1;
    cargarProductos();
};

const intervalNombre = ref(null);
const filtrarNombres = () => {
    clearInterval(intervalNombre.value);
    intervalNombre.value = setTimeout(() => {
        cargarProductos();
    }, 370);
};

const cargarListas = () => {};

const agregarProductoCompra = async (item) => {
    const costo = Number(item.costo);
    const cantidad = Number(item.cantidad);
    const tipo_ingreso_id = item.tipo_ingreso_id;

    if (!costo || costo <= 0) {
        toast.error("Debe ingresar un costo valido");
        return;
    }

    if (!cantidad || cantidad <= 0) {
        toast.error("Debe ingresar una cantidad valido");
        return;
    }

    // if (!tipo_ingreso_id || tipo_ingreso_id == "") {
    //     toast.error("Debe seleccionar un tipo de ingreso");
    //     return;
    // }

    try {
        const resp = await axios.get(route("productos.show", item.id));
        const producto = resp.data;
        const subtotal = cantidad * costo;

        const indexExiste = form.ingreso_detalles.findIndex(
            (elem) => elem.producto_id == producto.id,
        );
        // console.log(indexExiste);
        if (indexExiste < 0) {
            // no existe
            form.ingreso_detalles.push({
                id: 0,
                ingreso_producto_id: "",
                tipo_ingreso_id: tipo_ingreso_id,
                producto: producto,
                producto_id: producto.id,
                cantidad: cantidad,
                costo: costo,
                subtotal: subtotal.toFixed(2),
            });
        } else {
            // existe
            const cantidadFila = form.ingreso_detalles[indexExiste].cantidad;
            const nuevaCantidad =
                parseFloat(cantidad) + parseFloat(cantidadFila);
            const subtotal = nuevaCantidad * costo;

            form.ingreso_detalles[indexExiste].cantidad = nuevaCantidad;
            form.ingreso_detalles[indexExiste].subtotal = subtotal.toFixed(2);
        }
        // console.log(item);
        item.cantidad = 1;
        toast.success("Producto Agregado!!!", {
            autoClose: 200,
        });
    } catch (e) {
        console.log(e);
        toast.error(
            "Ocurrió un error al intentar agregar el producto; intente nuevamente",
        );
    }
};

const detectarCambioFila = (item, index) => {
    const cant = Number(item.cantidad);
    const costo = Number(item.costo);
    if (!cant || !costo) {
        return;
    }

    const subtotal = cant * costo;
    form.ingreso_detalles[index].subtotal = subtotal.toFixed(2);
};

const quitarFila = (item, index) => {
    const id = item.id;
    if (id != 0) {
        form.eliminados.push(id);
    }

    form.ingreso_detalles.splice(index, 1);
    toast.success("Se quitó el producto!!!");
};

const totalCompra = computed(() => {
    if (!form?.ingreso_detalles) return 0;
    return form.ingreso_detalles.reduce((acc, item) => {
        return acc + parseFloat(item.subtotal || 0);
    }, 0);
});
const saldoCompra = computed(() => {
    const cancelado =
        (parseFloat(form.cancelado_efectivo) || 0) +
        (parseFloat(form.cancelado_qr) || 0);
    return (parseFloat(form.total) || 0) - cancelado;
});

watch([totalCompra, saldoCompra], () => {
    form.total = totalCompra.value.toFixed(2);
    form.saldo = saldoCompra.value.toFixed(2);
});

onMounted(() => {
    // edit
    if (form.id != 0) {
        almacen_id.value = form.almacen_id;
        cargarProductos();
        form.ingreso_detalles = form.ingreso_detalles.map((elem) => {
            return { ...elem, cantidad_aux: elem.cantidad };
        });
    }
});
</script>

<template>
    <form @submit.prevent="enviarFormulario()">
        <div class="row g-3">
            <!-- =============================================== -->
            <!-- CATÁLOGO DE PRODUCTOS                            -->
            <!-- =============================================== -->
            <div class="col-lg-7">
                <div class="card shadow-sm border-0">
                    <!-- CABECERA -->
                    <div class="card-header bg-white py-3">
                        <div
                            class="d-flex justify-content-between align-items-center"
                        >
                            <div>
                                <h5 class="fw-bold mb-1">
                                    <i
                                        class="fa fa-boxes text-success me-2"
                                    ></i>
                                    Catálogo de productos
                                </h5>
                                <small class="text-muted">
                                    Selecciona los productos para registrar el
                                    ingreso.
                                </small>
                            </div>

                            <button
                                type="button"
                                class="btn btn-light btn-sm border"
                                @click="cargarProductos"
                                :disabled="loadingLista"
                            >
                                <i
                                    class="fa fa-sync-alt me-1"
                                    :class="{ 'fa-spin': loadingLista }"
                                ></i>
                                Actualizar
                            </button>
                        </div>
                    </div>

                    <!-- FILTROS -->
                    <div class="card-body border-bottom">
                        <div class="row g-2">
                            <!-- ALMACÉN -->
                            <div class="col-12">
                                <label class="form-label small fw-semibold">
                                    <i
                                        class="fa fa-warehouse text-muted me-1"
                                    ></i>
                                    Almacén de ingreso
                                </label>

                                <el-select
                                    v-model="almacen_id"
                                    class="w-100"
                                    no-data-text="Sin datos"
                                    no-match-text="Sin resultados"
                                    placeholder="Seleccionar almacén"
                                    filterable
                                    @change="detectarCambioSelect"
                                >
                                    <el-option
                                        v-for="item in almacens"
                                        :key="item.id"
                                        :value="item.id"
                                        :label="`${item.nombre} - ${item.sucursal.nombre}`"
                                    />
                                </el-select>

                                <small
                                    v-if="form.errors?.almacen_id"
                                    class="text-danger d-block mt-1"
                                >
                                    {{ form.errors.almacen_id }}
                                </small>
                            </div>

                            <!-- CATEGORÍA -->
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">
                                    Categoría
                                </label>

                                <el-select
                                    v-model="categoria_id"
                                    class="w-100"
                                    no-data-text="Sin datos"
                                    no-match-text="Sin resultados"
                                    filterable
                                    @change="detectarCambioSelect"
                                >
                                    <el-option
                                        value="todos"
                                        label="Todas las categorías"
                                    />
                                    <el-option
                                        v-for="item in categorias"
                                        :key="item.id"
                                        :value="item.id"
                                        :label="item.nombre"
                                    />
                                </el-select>
                            </div>

                            <!-- MARCA -->
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">
                                    Marca
                                </label>

                                <el-select
                                    v-model="marca_id"
                                    class="w-100"
                                    no-data-text="Sin datos"
                                    no-match-text="Sin resultados"
                                    filterable
                                    @change="detectarCambioSelect"
                                >
                                    <el-option
                                        value="todos"
                                        label="Todas las marcas"
                                    />
                                    <el-option
                                        v-for="item in marcas"
                                        :key="item.id"
                                        :value="item.id"
                                        :label="item.nombre"
                                    />
                                </el-select>
                            </div>

                            <!-- BUSCAR -->
                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">
                                    Buscar producto
                                </label>

                                <el-input
                                    v-model="nombreProducto"
                                    placeholder="Código o nombre"
                                    clearable
                                    @keyup="filtrarNombres"
                                    @clear="cargarProductos"
                                >
                                    <template #prefix>
                                        <i class="fa fa-search text-muted"></i>
                                    </template>
                                </el-input>
                            </div>
                        </div>
                    </div>

                    <!-- TÍTULO DEL CATÁLOGO -->
                    <div class="card-header bg-white py-2">
                        <div
                            class="d-flex justify-content-between align-items-center"
                        >
                            <span class="fw-bold">
                                <i
                                    class="fa fa-truck-loading text-success me-2"
                                ></i>
                                Productos disponibles
                            </span>
                            <span class="badge bg-light text-dark border">
                                {{ total_registros }} registros
                            </span>
                        </div>
                    </div>

                    <!-- LISTADO -->
                    <div
                        class="card-body bgGrayLight"
                        style="max-height: 63vh; overflow-y: auto"
                    >
                        <!-- SIN ALMACÉN -->
                        <div
                            v-if="!almacen_id"
                            class="text-center text-muted py-5"
                        >
                            <i class="fa fa-warehouse fs-1 mb-3"></i>
                            <h6>Selecciona un almacén</h6>
                            <small>
                                Primero debes seleccionar el almacén de ingreso.
                            </small>
                        </div>

                        <!-- CARGANDO -->
                        <div v-else-if="loadingLista" class="text-center py-5">
                            <i
                                class="fa fa-spinner fa-spin fs-1 text-primary"
                            ></i>
                            <div class="text-muted mt-2">
                                Cargando productos...
                            </div>
                        </div>

                        <!-- SIN PRODUCTOS -->
                        <div
                            v-else-if="listProductoAlmacens.length === 0"
                            class="text-center text-muted py-5"
                        >
                            <i class="fa fa-box-open fs-1 mb-3"></i>
                            <h6>No se encontraron productos</h6>
                            <small>
                                Intenta modificar los filtros de búsqueda.
                            </small>
                        </div>

                        <!-- PRODUCTOS -->
                        <div v-else class="row g-2">
                            <div
                                class="col-xl-6 col-md-6 col-12"
                                v-for="item in listProductoAlmacens"
                                :key="item.id"
                            >
                                <div class="card h-100 shadow-none border">
                                    <div class="card-body p-3">
                                        <!-- NOMBRE Y STOCK -->
                                        <div
                                            class="d-flex justify-content-between gap-2"
                                        >
                                            <div class="flex-grow-1">
                                                <h6 class="fw-bold mb-1">
                                                    {{ item.nombre }}
                                                </h6>
                                                <small class="text-muted">
                                                    {{ item.codigo }}
                                                </small>
                                            </div>

                                            <span
                                                class="badge align-self-start"
                                                :class="{
                                                    'bg-danger':
                                                        item.stock_total <
                                                        item.stock_min,
                                                    'bg-warning text-dark':
                                                        item.stock_total ==
                                                        item.stock_min,
                                                    'bg-success':
                                                        item.stock_total >
                                                        item.stock_min,
                                                }"
                                            >
                                                Stock: {{ item.stock_total }}
                                            </span>
                                        </div>

                                        <hr class="my-2" />

                                        <!-- CATEGORÍA Y MARCA -->
                                        <div class="row text-center mb-2">
                                            <div class="col-6 border-end">
                                                <small
                                                    class="text-muted d-block"
                                                >
                                                    Categoría
                                                </small>
                                                <span class="small fw-semibold">
                                                    {{ item.categoria?.nombre }}
                                                </span>
                                            </div>

                                            <div class="col-6">
                                                <small
                                                    class="text-muted d-block"
                                                >
                                                    Marca
                                                </small>
                                                <span class="small fw-semibold">
                                                    {{ item.marca?.nombre }}
                                                </span>
                                            </div>
                                        </div>

                                        <hr class="my-2" />

                                        <!-- CANTIDAD Y COSTO -->
                                        <div class="row g-2">
                                            <div class="col-5">
                                                <label
                                                    class="form-label small fw-semibold mb-1"
                                                >
                                                    Cantidad
                                                </label>

                                                <input
                                                    type="number"
                                                    class="form-control form-control-sm text-center"
                                                    v-model="item.cantidad"
                                                    min="1"
                                                />
                                            </div>

                                            <div class="col-7">
                                                <label
                                                    class="form-label small fw-semibold mb-1"
                                                >
                                                    Costo unitario
                                                </label>

                                                <div
                                                    class="input-group input-group-sm"
                                                >
                                                    <span
                                                        class="input-group-text"
                                                    >
                                                        Bs.
                                                    </span>

                                                    <InputMonto
                                                        class="form-control text-end"
                                                        v-model="item.costo"
                                                        min="0"
                                                        step="0.01"
                                                    />
                                                </div>
                                            </div>
                                        </div>

                                        <!-- AGREGAR -->
                                        <button
                                            type="button"
                                            class="btn btn-primary btn-sm w-100 mt-3"
                                            @click.prevent="
                                                agregarProductoCompra(item)
                                            "
                                        >
                                            <i class="fa fa-plus me-1"></i>
                                            Agregar producto
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- PAGINACIÓN -->
                    <div class="card-footer bg-white" v-if="almacen_id">
                        <div
                            class="d-flex justify-content-between align-items-center flex-wrap gap-2"
                        >
                            <small class="text-muted">
                                Total registros: {{ total_registros }}
                            </small>

                            <MiPaginacion
                                :pagination-class="'mb-0'"
                                :total-data="total_registros"
                                :current-page="currentPage"
                                :per-page="perPage"
                                @updatePage="cambioDePagina"
                            />
                        </div>
                    </div>
                </div>
            </div>

            <!-- =============================================== -->
            <!-- DATOS DE LA COMPRA                                -->
            <!-- =============================================== -->
            <div class="col-lg-5">
                <div class="card shadow-sm border-0">
                    <!-- CABECERA -->
                    <div class="card-header bg1 text-white py-3">
                        <div
                            class="d-flex justify-content-between align-items-center"
                        >
                            <div>
                                <h5 class="text-white fw-bold mb-1">
                                    <i class="fa fa-clipboard-check me-2"></i>
                                    Datos de la compra
                                </h5>
                                <small class="text-white">
                                    Información del ingreso y pagos.
                                </small>
                            </div>

                            <span class="badge bg-success rounded-pill fs-6">
                                <i class="fa fa-shopping-basket me-1"></i>
                                {{ form.ingreso_detalles.length }}
                            </span>
                        </div>
                    </div>

                    <!-- INFORMACIÓN GENERAL -->
                    <div class="card-body">
                        <div
                            class="d-flex align-items-center border-bottom pb-2 mb-3"
                        >
                            <i class="fa fa-info-circle text-success me-2"></i>
                            <h6 class="fw-bold mb-0">Información general</h6>
                        </div>

                        <div class="row g-2">
                            <!-- FECHA -->
                            <div class="col-6">
                                <label
                                    class="form-label small fw-semibold required"
                                >
                                    Fecha
                                </label>

                                <input
                                    type="date"
                                    v-model="form.fecha"
                                    class="form-control form-control-sm"
                                />

                                <small
                                    v-if="form.errors?.fecha"
                                    class="text-danger d-block mt-1"
                                >
                                    {{ form.errors.fecha }}
                                </small>
                            </div>

                            <!-- HORA -->
                            <div class="col-6">
                                <label class="form-label small fw-semibold">
                                    Hora
                                </label>

                                <input
                                    type="time"
                                    v-model="form.hora"
                                    class="form-control form-control-sm"
                                />

                                <small
                                    v-if="form.errors?.hora"
                                    class="text-danger d-block mt-1"
                                >
                                    {{ form.errors.hora }}
                                </small>
                            </div>

                            <!-- CÓDIGO -->
                            <div class="col-12">
                                <label
                                    class="form-label small fw-semibold required"
                                >
                                    Código de ingreso
                                </label>

                                <input
                                    v-model="form.codigo"
                                    placeholder="Código de ingreso"
                                    class="form-control form-control-sm"
                                />

                                <small
                                    v-if="form.errors?.codigo"
                                    class="text-danger d-block mt-1"
                                >
                                    {{ form.errors.codigo }}
                                </small>
                            </div>

                            <!-- PROVEEDOR -->
                            <div class="col-md-6">
                                <label
                                    class="form-label small fw-semibold required"
                                >
                                    Proveedor
                                </label>

                                <el-select
                                    v-model="form.proveedor_id"
                                    class="w-100"
                                    no-data-text="Sin datos"
                                    no-match-text="Sin resultados"
                                    placeholder="Seleccionar proveedor"
                                    filterable
                                >
                                    <el-option
                                        v-for="item in proveedors"
                                        :key="item.id"
                                        :value="item.id"
                                        :label="item.nombre"
                                    />
                                </el-select>

                                <small
                                    v-if="form.errors?.proveedor_id"
                                    class="text-danger d-block mt-1"
                                >
                                    {{ form.errors.proveedor_id }}
                                </small>
                            </div>

                            <!-- TIPO DE INGRESO -->
                            <div class="col-md-6">
                                <label
                                    class="form-label small fw-semibold required"
                                >
                                    Tipo de ingreso
                                </label>

                                <el-select
                                    v-model="form.tipo_ingreso_id"
                                    class="w-100"
                                    placeholder="Seleccionar tipo"
                                    no-data-text="Sin datos"
                                    no-match-text="Sin resultados"
                                    filterable
                                >
                                    <el-option
                                        v-for="item in tipo_ingresos"
                                        :key="item.id"
                                        :value="item.id"
                                        :label="item.nombre"
                                    />
                                </el-select>

                                <small
                                    v-if="form.errors?.tipo_ingreso_id"
                                    class="text-danger d-block mt-1"
                                >
                                    {{ form.errors.tipo_ingreso_id }}
                                </small>
                            </div>

                            <!-- DESCRIPCIÓN -->
                            <div class="col-12">
                                <label class="form-label small fw-semibold">
                                    Descripción
                                </label>

                                <el-input
                                    v-model="form.descripcion"
                                    type="textarea"
                                    :rows="2"
                                    resize="none"
                                    placeholder="Observaciones o detalles de la compra..."
                                />

                                <small
                                    v-if="form.errors?.descripcion"
                                    class="text-danger d-block mt-1"
                                >
                                    {{ form.errors.descripcion }}
                                </small>
                            </div>
                        </div>
                    </div>

                    <!-- ======================================= -->
                    <!-- DETALLE DE PRODUCTOS                    -->
                    <!-- ======================================= -->
                    <div class="card-header bg-white py-2">
                        <div
                            class="d-flex justify-content-between align-items-center"
                        >
                            <span class="fw-bold">
                                <i
                                    class="fa fa-shopping-cart text-success me-2"
                                ></i>
                                Detalle de productos
                            </span>

                            <span class="badge bgActivo">
                                {{ form.ingreso_detalles.length }} ítems
                            </span>
                        </div>
                    </div>

                    <div
                        class="card-body bgGrayLight p-2"
                        style="max-height: 45vh; overflow-y: auto"
                    >
                        <!-- SIN PRODUCTOS -->
                        <div
                            v-if="form.ingreso_detalles.length === 0"
                            class="text-center text-muted py-5"
                        >
                            <i class="fa fa-box-open fs-2 mb-2"></i>
                            <div class="fw-semibold">
                                No hay productos agregados
                            </div>
                            <small> Selecciona productos del catálogo. </small>
                        </div>

                        <!-- PRODUCTOS AGREGADOS -->
                        <div v-else>
                            <div
                                class="card shadow-none border mb-2"
                                v-for="(item, index) in form.ingreso_detalles"
                                :key="item.id || item.producto_id"
                            >
                                <div class="card-body p-2">
                                    <!-- NOMBRE Y ELIMINAR -->
                                    <div
                                        class="d-flex justify-content-between align-items-start mb-2"
                                    >
                                        <div class="flex-grow-1">
                                            <h6 class="fw-bold mb-0">
                                                {{ item.producto.nombre }}
                                            </h6>
                                            <small class="text-muted">
                                                {{ item.producto.codigo }}
                                            </small>
                                        </div>

                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-danger"
                                            title="Quitar producto"
                                            @click.prevent="
                                                quitarFila(item, index)
                                            "
                                        >
                                            <i class="fa fa-trash-alt"></i>
                                        </button>
                                    </div>

                                    <!-- CANTIDAD, COSTO Y SUBTOTAL -->
                                    <div class="row g-2">
                                        <div class="col-4">
                                            <label
                                                class="form-label small fw-semibold mb-1"
                                            >
                                                Cantidad
                                            </label>

                                            <input
                                                type="number"
                                                class="form-control form-control-sm text-center"
                                                v-model="item.cantidad"
                                                min="1"
                                                @change="
                                                    detectarCambioFila(
                                                        item,
                                                        index,
                                                    )
                                                "
                                                @keyup="
                                                    detectarCambioFila(
                                                        item,
                                                        index,
                                                    )
                                                "
                                            />
                                        </div>

                                        <div class="col-4">
                                            <label
                                                class="form-label small fw-semibold mb-1"
                                            >
                                                Costo (Bs.)
                                            </label>

                                            <InputMonto
                                                class="form-control form-control-sm text-end"
                                                v-model="item.costo"
                                                min="0"
                                                step="0.01"
                                                @change="
                                                    detectarCambioFila(
                                                        item,
                                                        index,
                                                    )
                                                "
                                                @keyup="
                                                    detectarCambioFila(
                                                        item,
                                                        index,
                                                    )
                                                "
                                            />
                                        </div>

                                        <div class="col-4">
                                            <label
                                                class="form-label small fw-semibold mb-1"
                                            >
                                                Subtotal
                                            </label>

                                            <div
                                                class="form-control form-control-sm bg-light text-success fw-bold text-end"
                                            >
                                                {{
                                                    getFormatoMoneda(
                                                        item.subtotal,
                                                    )
                                                }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ======================================= -->
                    <!-- RESUMEN Y PAGOS                         -->
                    <!-- ======================================= -->
                    <div class="card-body p-0">
                        <!-- TOTAL -->
                        <div class="bgActivo2 p-3">
                            <div
                                class="d-flex justify-content-between align-items-center"
                            >
                                <div class="fw-bold text-success">
                                    <i class="fa fa-calculator me-1"></i>
                                    TOTAL DE LA COMPRA
                                </div>

                                <strong class="fs-4 text-success">
                                    Bs. {{ getFormatoMoneda(totalCompra) }}
                                </strong>
                            </div>
                        </div>

                        <!-- EFECTIVO -->
                        <div class="bgPrimary2 p-3 border-top">
                            <div class="row align-items-center g-2">
                                <div class="col-5">
                                    <span class="fw-semibold">
                                        <i
                                            class="fa fa-money-bill-wave me-1"
                                        ></i>
                                        Efectivo
                                    </span>
                                </div>

                                <div class="col-7">
                                    <InputMonto
                                        class="form-control text-end"
                                        v-model="form.cancelado_efectivo"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- QR -->
                        <div class="bgPrimary2 p-3 border-top">
                            <div class="row align-items-center g-2">
                                <div class="col-5">
                                    <span class="fw-semibold">
                                        <i class="fa fa-qrcode me-1"></i>
                                        Pago QR
                                    </span>
                                </div>

                                <div class="col-7">
                                    <InputMonto
                                        class="form-control text-end"
                                        v-model="form.cancelado_qr"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- SALDO -->
                        <div class="bgInactivo2 p-3 border-top">
                            <div
                                class="d-flex justify-content-between align-items-center"
                            >
                                <span class="fw-bold text-danger">
                                    <i class="fa fa-coins me-1"></i>
                                    SALDO PENDIENTE
                                </span>

                                <strong class="fs-4 text-danger">
                                    Bs. {{ getFormatoMoneda(saldoCompra) }}
                                </strong>
                            </div>
                        </div>
                    </div>

                    <!-- ======================================= -->
                    <!-- BOTÓN DE REGISTRO                       -->
                    <!-- ======================================= -->
                    <div class="card-footer bg-white p-3">
                        <button
                            type="button"
                            class="btn btn-primary w-100 fw-bold py-2"
                            :disabled="enviando"
                            @click.prevent="enviarFormulario"
                            v-html="textBtn"
                        ></button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</template>
