<script setup>
// TOAST
import { toast } from "vue3-toastify";
import "vue3-toastify/dist/index.css";
import { router } from "@inertiajs/vue3";
import { watch, ref, computed, onMounted, nextTick } from "vue";
import FormularioCliente from "../Clientes/FormularioCliente.vue";
import { useClientes } from "@/composables/clientes/useClientes";
import MiPaginacion from "@/Components/MiPaginacion.vue";
import ListaPorCliente from "../ClienteProductos/ListaPorCliente.vue";
import InputMonto from "@/Components/InputMonto.vue";
import { useFormater } from "@/composables/useFormater.js";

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
    tipo_ventas: {
        type: Array,
        default: () => [],
    },
    tipo_pagos: {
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
        return `<i class="fa fa-save"></i> Registrar Venta`;
    }
    return `<i class="fa fa-edit"></i> Actualizar Venta`;
});

const txtBtnCancelar = computed(() => {
    if (form.id == 0) {
        return `<i class="fa fa-times"></i> Cancelar Venta`;
    }
    return `<i class="fa fa-times"></i> Cancelar Actualización`;
});

const cancelarVenta = () => {
    const message =
        form.id == 0
            ? `Se cancelará la NUEVA VENTA`
            : `Se cancelará la ACTUALIZACIÓN DE LA VENTA ${form.codigo_venta}`;

    Swal.fire({
        // icon: "question",
        title: "¿Cancelar regitro?",
        html: `${message}`,
        showCancelButton: true,
        confirmButtonText: "Si, Cancelar",
        cancelButtonText: "No, cancelar",
        denyButtonText: `No, cancelar`,
        customClass: {
            confirmButton: "btn-danger",
        },
    }).then(async (result) => {
        /* Read more about isConfirmed, isDenied below */
        if (result.isConfirmed) {
            if (form.id != 0) {
                router.get(route("ventas.index"));
            } else {
                form.reset();
                cargarProductos();
            }
        }
    });
};

const enviarFormulario = () => {
    enviando.value = true;
    form.almacen_id = almacen_id.value;
    let url =
        form.id == 0 ? route("ventas.store") : route("ventas.update", form.id);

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
// const listTipoVentas = ref([]);
// const listTipoPagos = ref([]);
const tipo_venta_id_default = ref("");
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
            precio_venta: item.precio,
            stock_aux: item.stock_total,
            tipo_venta_id: tipo_venta_id_default.value,
        }));

        if (form.id != 0 && almacen_id.value != form.almacen_id) {
            const ids = form.venta_detalles
                .filter((detalle) => detalle.id)
                .map((detalle) => detalle.id);

            form.eliminados = [...form.eliminados, ...ids];

            form.venta_detalles = [];
        }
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
            const response = await axios.get(route("clientes.buscar"), {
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

const obtenerPrecioClienteProducto = (producto_id) => {
    const cliente_producto = listClienteProductos.value.filter(
        (item) => item.producto_id == producto_id,
    )[0];
    if (cliente_producto) {
        return Number(parseFloat(cliente_producto.precio));
    }
    return -1;
};

const reasignarPreciosPorClienteProductos = () => {
    const porcentaje = form.porcentaje_descuento;
    form.venta_detalles.map((elem) => {
        let cliente_producto_precio = obtenerPrecioClienteProducto(
            elem.producto_id,
        );
        if (cliente_producto_precio > -1) {
            elem.precio = cliente_producto_precio;
        }

        const con_descuento = elem.precio - elem.descuento_uni;
        elem.porcen_dt = porcentaje;
        elem.descuento_total = con_descuento * (porcentaje / 100);
        elem.total_uni = elem.cantidad * con_descuento;
        elem.total_uni = parseFloat(elem.total_uni).toFixed(2);

        // TOTAL PARA CALCULAR GANANCIA BRUTA
        elem.precio_final = con_descuento - elem.descuento_total;
        elem.total = elem.cantidad * elem.precio_final;
    });
    toast.success("Precios reasignados por cliente", {
        autoClose: 220,
    });
};

const agregarProductoVenta = async (item) => {
    const stock_total = Number(item.stock_total);
    let precio = Number(item.precio_venta);
    let cliente_producto_precio = obtenerPrecioClienteProducto(item.id);
    if (cliente_producto_precio > -1) {
        precio = cliente_producto_precio;
    }
    const cantidad = Number(item.cantidad);

    if (!stock_total || stock_total < cantidad) {
        toast.error("Stock insuficiente para agregar el producto");
        return;
    }
    if (!precio || precio <= 0) {
        toast.error("Debe ingresar un precio valido");
        return;
    }

    if (!cantidad || cantidad <= 0) {
        toast.error("Debe ingresar una cantidad valido");
        return;
    }

    // if (!tipo_venta_id || tipo_venta_id == "") {
    //     toast.error("Debe seleccionar un tipo de venta");
    //     return;
    // }

    try {
        const resp = await axios.get(route("productos.show", item.id));
        const producto = resp.data;
        const subtotal = cantidad * precio;

        const indexExiste = form.venta_detalles.findIndex(
            (elem) => elem.producto_id == producto.id,
        );
        // console.log(indexExiste);
        // if (indexExiste < 0) {
        // no existe
        form.venta_detalles.push({
            id: 0,
            venta_id: "",
            producto: producto,
            producto_id: producto.id,
            cantidad: cantidad,
            precio: precio,
            descuento_uni: 0,
            porcen_du: 0,
            descuento_total: 0,
            porcen_dt: 0,
            precio_final: precio,
            total: subtotal.toFixed(2),
            total_uni: subtotal.toFixed(2),
        });
        // } else {
        //     // existe
        //     const cantidadFila = form.venta_detalles[indexExiste].cantidad;
        //     const nuevaCantidad =
        //         parseFloat(cantidad) + parseFloat(cantidadFila);
        //     const total_uni =
        //         nuevaCantidad *
        //         (precio -
        //             parseFloat(form.venta_detalles[indexExiste].descuento_uni));
        //     const total =
        //         nuevaCantidad *
        //         (precio -
        //             (parseFloat(
        //                 form.venta_detalles[indexExiste].descuento_uni,
        //             ) +
        //                 parseFloat(
        //                     form.venta_detalles[indexExiste].descuento_total,
        //                 )));

        //     form.venta_detalles[indexExiste].cantidad = nuevaCantidad;
        //     form.venta_detalles[indexExiste].total = total.toFixed(2);
        //     form.venta_detalles[indexExiste].total_uni = total_uni.toFixed(2);
        // }
        // console.log(item);
        item.cantidad = 1;
        toast.success("Producto Agregado!!!", {
            autoClose: 250,
        });
        item.stock_total = stock_total - cantidad;
    } catch (e) {
        console.log(e);
        toast.error(
            "Ocurrió un error al intentar agregar el producto; intente nuevamente",
        );
    }
};

const aplicarDescuentosTotal = () => {
    const descuento = Number(form.descuento ?? 0);
    form.venta_detalles.map((elem) => {
        elem.descuento_total = 0;
        elem.porcen_dt = 0;
    });
    if (descuento > 0) {
        let porcentaje = (form.total * 100) / form.subtotal;
        porcentaje = 100 - porcentaje;
        porcentaje = porcentaje.toFixed(2);
        porcentaje = parseFloat(porcentaje);
        form.porcentaje_descuento = porcentaje;
        form.venta_detalles.map((elem) => {
            const con_descuento = elem.precio - elem.descuento_uni;
            elem.porcen_dt = porcentaje;
            elem.descuento_total = con_descuento * (porcentaje / 100);
            elem.total_uni = elem.cantidad * con_descuento;
            elem.total_uni = parseFloat(elem.total_uni).toFixed(2);

            // TOTAL PARA CALCULAR GANANCIA BRUTA
            elem.precio_final = con_descuento - elem.descuento_total;
            console.log(elem.precio_final);
            elem.total = elem.cantidad * elem.precio_final;
        });
    }
};

const detectarCambioFila = (item, index) => {
    const cant = Number(item.cantidad);
    const precio = Number(item.precio);
    const descuento_uni = Number(item.descuento_uni ?? 0);
    const descuento_total = Number(item.descuento_total ?? 0);
    if (!cant || !precio) {
        return;
    }
    const total_uni = cant * (precio - parseFloat(descuento_uni));
    const total =
        cant *
        (precio - (parseFloat(descuento_uni) + parseFloat(descuento_total)));
    form.venta_detalles[index].total_uni = total_uni.toFixed(2);
    form.venta_detalles[index].total = total.toFixed(2);
    recalcularStockActualCambioDetalle(item.producto_id, cant, index);
};

const quitarFila = (item, index) => {
    const id = item.id;
    if (id != 0) {
        form.eliminados.push(id);
    }

    sumarDetalleEliminado(
        item.producto_id,
        Number(form.venta_detalles[index].cantidad),
    );
    form.venta_detalles.splice(index, 1);
    toast.success("Se quitó el producto!!!", {
        autoClose: 250,
    });
};

const sumarDetalleEliminado = (producto_id, cantidad) => {
    const item_almacen_origen = listProductoAlmacens.value.find(
        (elem) => elem.id == producto_id,
    );
    item_almacen_origen.stock_total =
        Number(item_almacen_origen.stock_total) + Number(cantidad);
};

const recalcularStockActualCambioDetalle = (
    producto_id,
    cantidad,
    index = null,
) => {
    const item_almacen_origen = listProductoAlmacens.value.find(
        (elem) => elem.id == producto_id,
    );

    if (index !== null) {
        if (cantidad > item_almacen_origen.stock_aux) {
            toast.error("Stock insuficiente para la cantidad ingresada");
            form.venta_detalles[index].cantidad = item_almacen_origen.stock_aux;
            return;
        }
    }
    item_almacen_origen.stock_total =
        Number(item_almacen_origen.stock_aux) - Number(cantidad);
};

const subTotalVenta = computed(() => {
    if (!form?.venta_detalles) return 0;
    return form.venta_detalles.reduce((acc, item) => {
        return acc + parseFloat(item.total_uni || 0);
    }, 0);
});

const totalVenta = computed(() => {
    if (!form?.venta_detalles) return 0;
    const subtotal = form.venta_detalles.reduce((acc, item) => {
        return acc + parseFloat(item.total_uni || 0);
    }, 0);

    const descuento = parseFloat(form.descuento) || 0;
    return subtotal - descuento;
});
const saldoVenta = computed(() => {
    const cancelado =
        (parseFloat(form.cancelado_efectivo) || 0) +
        (parseFloat(form.cancelado_qr) || 0);
    return (parseFloat(form.total) || 0) - cancelado;
});

watch([subTotalVenta, totalVenta, saldoVenta], () => {
    form.tipo_pago = "";
    if (form.cancelado > 0) {
        form.tipo_pago = "EFECTIVO";
    }
    form.subtotal = subTotalVenta.value.toFixed(2);
    form.total = totalVenta.value.toFixed(2);
    form.saldo = saldoVenta.value.toFixed(2);
});

const cambiarTipoVenta = () => {
    form.total_cancelado = form.total;
    if (form.tipo_venta == "CRÉDITO") {
        form.total_cancelado = 0;
    }
};

// CLIENTE
const muestra_form_cliente = ref(false);
const { setCliente, limpiarCliente, form: formCliente } = useClientes();
const cerrarFormCliente = () => {
    limpiarCliente();
    muestra_form_cliente.value = false;
};

const actualizarClientes = (cliente) => {
    listClientes.value.push(cliente);
    form.cliente_id = cliente.id;
    muestra_form_cliente.value = false;
    limpiarCliente();
};

const nuevoCliente = () => {
    limpiarCliente();
    muestra_form_cliente.value = true;
};

const listClienteProductos = ref([]);
const muestra_cliente_productos = ref(false);
const buscarClienteProductos = () => {
    listClienteProductos.value = [];
    if (form.cliente_id) {
        axios
            .get(route("cliente_productos.listado"), {
                params: {
                    cliente_id: form.cliente_id,
                },
            })
            .then((response) => {
                listClienteProductos.value = response.data.cliente_productos;
                if (listClienteProductos.value.length > 0)
                    reasignarPreciosPorClienteProductos();
            });
    }
};

onMounted(() => {
    // edit
    if (form.id != 0) {
        almacen_id.value = form.almacen_id;
        cargarProductos();
        buscarClientes(form.cliente.nombre);
        form.venta_detalles = form.venta_detalles.map((elem) => {
            return {
                ...elem,
                cantidad_aux: elem.cantidad,
                precio_aux: elem.precio,
            };
        });
    }
});
</script>

<template>
    <form @submit.prevent="enviarFormulario">
        <FormularioCliente
            v-if="muestra_form_cliente"
            :form="formCliente"
            :muestra_formulario="muestra_form_cliente"
            @envio-formulario="actualizarClientes"
            @cerrar-formulario="cerrarFormCliente"
        />

        <div class="row g-3">
            <!-- ================================================= -->
            <!-- CATÁLOGO DE PRODUCTOS                              -->
            <!-- ================================================= -->
            <div class="col-lg-7">
                <div class="card shadow-sm border-0">
                    <!-- CABECERA -->
                    <div class="card-header bg-white py-3">
                        <div
                            class="d-flex justify-content-between align-items-center"
                        >
                            <div>
                                <h5 class="mb-1 fw-bold">
                                    <i
                                        class="fa fa-boxes text-success me-2"
                                    ></i>
                                    Catálogo de productos
                                </h5>
                                <small class="text-muted">
                                    Selecciona los productos que deseas agregar
                                    a la venta.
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
                            <div class="col-12">
                                <label class="form-label fw-semibold small">
                                    <i
                                        class="fa fa-warehouse text-muted me-1"
                                    ></i>
                                    Almacén de salida
                                </label>

                                <el-select
                                    v-model="almacen_id"
                                    class="w-100"
                                    placeholder="Seleccionar almacén"
                                    filterable
                                    no-data-text="Sin datos"
                                    no-match-text="Sin resultados"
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

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">
                                    Categoría
                                </label>
                                <el-select
                                    v-model="categoria_id"
                                    class="w-100"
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

                            <div class="col-md-4">
                                <label class="form-label small fw-semibold">
                                    Marca
                                </label>
                                <el-select
                                    v-model="marca_id"
                                    class="w-100"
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

                    <!-- LISTADO DE PRODUCTOS -->
                    <div
                        class="card-body bgGrayLight"
                        style="max-height: 65vh; overflow-y: auto"
                    >
                        <!-- SIN ALMACÉN -->
                        <div
                            v-if="!almacen_id"
                            class="text-center text-muted py-5"
                        >
                            <i class="fa fa-warehouse fs-1 mb-3"></i>
                            <h6>Selecciona un almacén</h6>
                            <small>
                                Primero debes seleccionar el almacén de salida.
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

                        <!-- SIN RESULTADOS -->
                        <div
                            v-else-if="listProductoAlmacens.length === 0"
                            class="text-center text-muted py-5"
                        >
                            <i class="fa fa-box-open fs-1 mb-3"></i>
                            <h6>No se encontraron productos</h6>
                            <small>
                                Intenta cambiar los filtros de búsqueda.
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
                                                    <i
                                                        class="fa fa-tag me-1"
                                                    ></i>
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
                                                    <i
                                                        class="fa fa-copyright me-1"
                                                    ></i>
                                                    Marca
                                                </small>
                                                <span class="small fw-semibold">
                                                    {{ item.marca?.nombre }}
                                                </span>
                                            </div>
                                        </div>

                                        <hr class="my-2" />

                                        <!-- CANTIDAD Y PRECIO -->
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
                                                />
                                            </div>

                                            <div class="col-8">
                                                <label
                                                    class="form-label small fw-semibold mb-1"
                                                >
                                                    Precio unitario
                                                </label>

                                                <div
                                                    class="input-group input-group-sm"
                                                >
                                                    <span
                                                        class="input-group-text"
                                                    >
                                                        Bs.
                                                    </span>

                                                    <select
                                                        class="form-select"
                                                        v-model="
                                                            item.precio_venta
                                                        "
                                                    >
                                                        <option
                                                            v-if="
                                                                parseFloat(
                                                                    item.precio,
                                                                ) > 0
                                                            "
                                                            :value="item.precio"
                                                        >
                                                            {{ item.precio }}
                                                        </option>

                                                        <option
                                                            v-if="
                                                                parseFloat(
                                                                    item.precio2,
                                                                ) > 0
                                                            "
                                                            :value="
                                                                item.precio2
                                                            "
                                                        >
                                                            {{ item.precio2 }}
                                                        </option>

                                                        <option
                                                            v-if="
                                                                parseFloat(
                                                                    item.precio3,
                                                                ) > 0
                                                            "
                                                            :value="
                                                                item.precio3
                                                            "
                                                        >
                                                            {{ item.precio3 }}
                                                        </option>

                                                        <option
                                                            v-if="
                                                                parseFloat(
                                                                    item.precio4,
                                                                ) > 0
                                                            "
                                                            :value="
                                                                item.precio4
                                                            "
                                                        >
                                                            {{ item.precio4 }}
                                                        </option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- AGREGAR -->
                                        <button
                                            type="button"
                                            class="btn btn-primary btn-sm w-100 mt-3"
                                            :disabled="
                                                Number(item.stock_total) <= 0
                                            "
                                            @click.prevent="
                                                agregarProductoVenta(item)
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

            <!-- ================================================= -->
            <!-- DATOS DE LA VENTA                                  -->
            <!-- ================================================= -->
            <div class="col-lg-5">
                <div class="card shadow-sm border-0">
                    <!-- CABECERA -->
                    <div class="card-header bg-success text-white py-3">
                        <div
                            class="d-flex justify-content-between align-items-center"
                        >
                            <div>
                                <h5 class="mb-1 text-white fw-bold">
                                    <i
                                        class="fa fa-file-invoice-dollar me-2"
                                    ></i>
                                    {{
                                        form.id == 0
                                            ? "Nueva venta"
                                            : "Editar venta"
                                    }}
                                </h5>

                                <small class="text-white">
                                    {{
                                        form.id == 0
                                            ? "Registro de una nueva operación"
                                            : `Código: ${form.codigo_venta}`
                                    }}
                                </small>
                            </div>

                            <span class="badge bg-white text-success fs-6">
                                <i class="fa fa-shopping-basket me-1"></i>
                                {{ form.venta_detalles.length }}
                            </span>
                        </div>
                    </div>

                    <div
                        class="card-body"
                        style="max-height: 70vh; overflow-y: auto"
                    >
                        <!-- ===================================== -->
                        <!-- INFORMACIÓN GENERAL                   -->
                        <!-- ===================================== -->
                        <div
                            class="d-flex align-items-center border-bottom pb-2 mb-3"
                        >
                            <i class="fa fa-info-circle text-success me-2"></i>
                            <h6 class="mb-0 fw-bold">Información general</h6>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-12">
                                <label class="form-label small fw-semibold">
                                    Código de venta
                                    <span class="text-muted fw-normal">
                                        (Opcional)
                                    </span>
                                </label>
                                <input
                                    type="text"
                                    class="form-control form-control-sm"
                                    placeholder="Generación automática"
                                    v-model="form.codigo_venta"
                                />
                            </div>

                            <div class="col-6">
                                <label
                                    class="form-label small fw-semibold required"
                                >
                                    Fecha
                                </label>
                                <input
                                    type="date"
                                    class="form-control form-control-sm"
                                    v-model="form.fecha"
                                />
                            </div>

                            <div class="col-6">
                                <label
                                    class="form-label small fw-semibold required"
                                >
                                    Hora
                                </label>
                                <input
                                    type="time"
                                    class="form-control form-control-sm"
                                    v-model="form.hora"
                                />
                            </div>
                        </div>

                        <!-- ===================================== -->
                        <!-- CLIENTE                                -->
                        <!-- ===================================== -->
                        <div
                            class="d-flex align-items-center border-bottom pb-2 mb-3"
                        >
                            <i class="fa fa-user text-success me-2"></i>
                            <h6 class="mb-0 fw-bold">
                                Información del cliente
                            </h6>
                        </div>

                        <div class="input-group mb-2">
                            <div class="flex-grow-1">
                                <el-select
                                    v-model="form.cliente_id"
                                    class="w-100"
                                    placeholder="Buscar cliente por nombre o documento"
                                    filterable
                                    remote
                                    clearable
                                    size="large"
                                    :remote-method="buscarClientes"
                                    :loading="cargandoClientes"
                                    :reserve-keyword="true"
                                    no-data-text="Sin datos"
                                    no-match-text="Sin resultados"
                                    loading-text="Buscando..."
                                    @change="buscarClienteProductos"
                                >
                                    <el-option
                                        v-for="item in listClientes"
                                        :key="item.id"
                                        :value="item.id"
                                        :label="`${item.nombre} - ${item.tipo_documento?.nombre ?? ''}: ${item.nro_documento}`"
                                    />
                                </el-select>
                            </div>

                            <button
                                type="button"
                                class="btn btn-primary"
                                title="Nuevo cliente"
                                @click.prevent="nuevoCliente"
                            >
                                <i class="fa fa-plus"></i>
                            </button>
                        </div>

                        <small
                            v-if="form.errors?.cliente_id"
                            class="text-danger d-block mb-2"
                        >
                            {{ form.errors.cliente_id }}
                        </small>

                        <!-- PRECIOS ESPECIALES -->
                        <div
                            v-if="listClienteProductos.length > 0"
                            class="alert alert-info py-2 mb-3"
                        >
                            <div
                                class="d-flex justify-content-between align-items-center"
                            >
                                <div>
                                    <div class="fw-bold">
                                        <i class="fa fa-tags me-1"></i>
                                        Precios especiales
                                    </div>
                                    <small>
                                        {{ listClienteProductos.length }}
                                        productos asignados
                                    </small>
                                </div>

                                <div class="d-flex gap-1">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-light border"
                                        @click="
                                            muestra_cliente_productos = true
                                        "
                                        title="Ver productos"
                                    >
                                        <i class="fa fa-eye"></i>
                                    </button>

                                    <button
                                        type="button"
                                        class="btn btn-sm btn-info text-white"
                                        @click="
                                            reasignarPreciosPorClienteProductos
                                        "
                                        title="Aplicar precios"
                                    >
                                        <i class="fa fa-sync me-1"></i>
                                        Aplicar
                                    </button>
                                </div>
                            </div>

                            <ListaPorCliente
                                v-if="muestra_cliente_productos"
                                :muestra_formulario="muestra_cliente_productos"
                                :cliente_productos="listClienteProductos"
                                @cerrar-formulario="
                                    muestra_cliente_productos = false
                                "
                            />
                        </div>

                        <!-- ===================================== -->
                        <!-- DETALLE DE PRODUCTOS                  -->
                        <!-- ===================================== -->
                        <div
                            class="d-flex align-items-center border-bottom pb-2 mb-3"
                        >
                            <i
                                class="fa fa-shopping-cart text-success me-2"
                            ></i>
                            <h6 class="mb-0 fw-bold">Productos de la venta</h6>

                            <span class="badge bgActivo ms-auto">
                                {{ form.venta_detalles.length }} ítems
                            </span>
                        </div>

                        <!-- SIN PRODUCTOS -->
                        <div
                            v-if="form.venta_detalles.length === 0"
                            class="text-center text-muted border rounded p-4 mb-3"
                        >
                            <i class="fa fa-shopping-basket fs-2 mb-2"></i>
                            <div class="fw-semibold">
                                No hay productos agregados
                            </div>
                            <small>
                                Selecciona productos del catálogo para comenzar.
                            </small>
                        </div>

                        <!-- LISTADO -->
                        <div v-else>
                            <div
                                class="card shadow-none border mb-2"
                                v-for="(item, index) in form.venta_detalles"
                                :key="item.id || item.producto_id"
                            >
                                <div class="card-body p-2">
                                    <div
                                        class="d-flex justify-content-between align-items-start mb-2"
                                    >
                                        <div>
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
                                            @click="quitarFila(item, index)"
                                        >
                                            <i class="fa fa-trash-alt"></i>
                                        </button>
                                    </div>

                                    <div class="row g-2">
                                        <div class="col-4">
                                            <label class="small text-muted">
                                                Cantidad
                                            </label>
                                            <input
                                                type="number"
                                                class="form-control form-control-sm text-center"
                                                min="1"
                                                v-model="item.cantidad"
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
                                            <label class="small text-muted">
                                                Precio (Bs.)
                                            </label>
                                            <InputMonto
                                                class="form-control form-control-sm text-end"
                                                min="0"
                                                step="0.01"
                                                v-model="item.precio"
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
                                            <label class="small text-muted">
                                                Subtotal
                                            </label>
                                            <div
                                                class="form-control form-control-sm bg-light text-success fw-bold text-end"
                                            >
                                                {{
                                                    getFormatoMoneda(
                                                        item.total_uni || 0,
                                                    )
                                                }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ===================================== -->
                        <!-- TIPO DE VENTA                         -->
                        <!-- ===================================== -->
                        <div
                            class="d-flex align-items-center border-bottom pb-2 mb-3 mt-3"
                        >
                            <i class="fa fa-handshake text-success me-2"></i>
                            <h6 class="mb-0 fw-bold">Modalidad de venta</h6>
                        </div>

                        <el-radio-group
                            v-model="form.tipo_venta"
                            @change="cambiarTipoVenta"
                        >
                            <el-radio-button
                                v-for="item in tipo_ventas"
                                :key="item.value"
                                :value="item.value"
                            >
                                <i :class="item.icon" class="me-1"></i>
                                {{ item.label }}
                            </el-radio-button>
                        </el-radio-group>

                        <!-- ===================================== -->
                        <!-- RESUMEN ECONÓMICO                     -->
                        <!-- ===================================== -->
                        <div
                            class="d-flex align-items-center border-bottom pb-2 mb-3 mt-3"
                        >
                            <i class="fa fa-calculator text-success me-2"></i>
                            <h6 class="mb-0 fw-bold">Resumen de la venta</h6>
                        </div>

                        <div class="bg-light border rounded p-3">
                            <div
                                class="d-flex justify-content-between align-items-center mb-2"
                            >
                                <span class="text-muted"> Subtotal </span>
                                <strong>
                                    Bs. {{ getFormatoMoneda(subTotalVenta) }}
                                </strong>
                            </div>

                            <div
                                class="d-flex justify-content-between align-items-center gap-2 mb-2"
                            >
                                <label class="mb-0"> Descuento (Bs.) </label>

                                <InputMonto
                                    class="form-control form-control-sm text-end"
                                    style="max-width: 120px"
                                    v-model="form.descuento"
                                    min="0"
                                    step="0.01"
                                    @keyup="aplicarDescuentosTotal"
                                />
                            </div>

                            <hr class="my-2" />

                            <div class="bgActivo2 rounded p-3">
                                <div
                                    class="d-flex justify-content-between align-items-center"
                                >
                                    <span class="fw-bold text-success">
                                        TOTAL A PAGAR
                                    </span>

                                    <strong class="fs-4 text-success">
                                        Bs. {{ getFormatoMoneda(totalVenta) }}
                                    </strong>
                                </div>
                            </div>
                        </div>

                        <!-- ===================================== -->
                        <!-- PAGOS                                 -->
                        <!-- ===================================== -->
                        <div
                            class="d-flex align-items-center border-bottom pb-2 mb-3 mt-3"
                        >
                            <i class="fa fa-wallet text-success me-2"></i>
                            <h6 class="mb-0 fw-bold">Registro de pagos</h6>
                        </div>

                        <div class="border rounded p-3">
                            <!-- EFECTIVO -->
                            <div class="row align-items-center mb-3">
                                <div class="col-5">
                                    <span class="fw-semibold">
                                        <i
                                            class="fa fa-money-bill-wave text-success me-1"
                                        ></i>
                                        Efectivo
                                    </span>
                                </div>

                                <div class="col-7">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">
                                            Bs.
                                        </span>
                                        <InputMonto
                                            type="number"
                                            class="form-control text-end"
                                            min="0"
                                            step="0.01"
                                            v-model="form.cancelado_efectivo"
                                        />
                                    </div>
                                </div>
                            </div>

                            <!-- QR -->
                            <div class="row align-items-center mb-3">
                                <div class="col-5">
                                    <span class="fw-semibold">
                                        <i
                                            class="fa fa-qrcode text-primary me-1"
                                        ></i>
                                        Pago QR
                                    </span>
                                </div>

                                <div class="col-7">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">
                                            Bs.
                                        </span>
                                        <InputMonto
                                            type="number"
                                            class="form-control text-end"
                                            min="0"
                                            step="0.01"
                                            v-model="form.cancelado_qr"
                                        />
                                    </div>
                                </div>
                            </div>

                            <!-- SALDO -->
                            <div class="bgInactivo2 rounded p-3">
                                <div
                                    class="d-flex justify-content-between align-items-center"
                                >
                                    <span class="fw-bold text-danger">
                                        <i class="fa fa-coins me-1"></i>
                                        Saldo pendiente
                                    </span>

                                    <strong class="fs-5 text-danger">
                                        Bs. {{ getFormatoMoneda(saldoVenta) }}
                                    </strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ========================================= -->
                    <!-- BOTONES                                   -->
                    <!-- ========================================= -->
                    <div class="card-footer bg-white p-3">
                        <button
                            type="button"
                            class="btn btn-primary w-100 fw-bold py-2"
                            :disabled="enviando"
                            @click.prevent="enviarFormulario"
                            v-html="textBtn"
                        ></button>

                        <button
                            type="button"
                            class="btn btn-light border text-danger w-100 mt-2"
                            @click="cancelarVenta"
                            v-html="txtBtnCancelar"
                        ></button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</template>
