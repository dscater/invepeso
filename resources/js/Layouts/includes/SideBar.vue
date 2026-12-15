<script setup>
import { onMounted, onUnmounted, ref, nextTick, reactive } from "vue";
import { router, Link } from "@inertiajs/vue3";
import ItemMenu from "@/Components/ItemMenu.vue";
import { useSideBar } from "@/composables/useSidebar.js";
import { useAuthStore } from "@/stores/authStore";
import { useConfiguracionStore } from "@/stores/configuracion/configuracionStore";
const { closeSidebar, toggleSubMenuELem } = useSideBar();
const configuracionStore = useConfiguracionStore();
const authStore = useAuthStore();

const props = defineProps({
    usuario: {
        type: Object,
        required: true,
    },
    permisos: {
        type: [Array, String],
        required: true,
    },
});

const route_current = ref("");

const toggleSubMenu = (menu) => {
    openMenus[menu] = !openMenus[menu];
};

const sincronizarMenus = () => {
    Object.keys(openMenus).forEach((key) => {
        openMenus[key] = false;
    });

    if (
        route_current.value == "usuarios.index" ||
        route_current.value == "roles.index" ||
        route_current.value == "roles.edit"
    ) {
        openMenus.usuarios = true;
    }

    if (
        route_current.value == "proformas.index" ||
        route_current.value == "proformas.create" ||
        route_current.value == "proformas.edit"
    ) {
        openMenus.proformas = true;
    }

    if (
        route_current.value == "movimiento_cajas.index" ||
        route_current.value == "movimiento_cajas.create" ||
        route_current.value == "ingreso_productos.pagos" ||
        route_current.value == "ventas.cobros"
    ) {
        openMenus.movimiento_cajas = true;
    }

    if (
        route_current.value == "productos.index" ||
        route_current.value == "categorias.index" ||
        route_current.value == "marcas.index" ||
        route_current.value == "unidad_medidas.index"
    ) {
        openMenus.productos = true;
    }

    if (
        route_current.value == "ingreso_productos.index" ||
        route_current.value == "salida_productos.index" ||
        route_current.value == "ingreso_productos.create" ||
        route_current.value == "ingreso_productos.edit" ||
        route_current.value == "ingreso_productos.verificacion_ingresos" ||
        route_current.value == "ingreso_productos.verificacion_create" ||
        route_current.value == "ingreso_productos.verificacion_edit" ||
        route_current.value == "ingreso_productos.faltantes_ingresos" ||
        route_current.value == "ingreso_productos.faltantes_create" ||
        route_current.value == "ingreso_productos.faltantes_edit" ||
        route_current.value == "salida_productos.create" ||
        route_current.value == "salida_productos.edit" ||
        route_current.value == "traspasos.index" ||
        route_current.value == "traspasos.create" ||
        route_current.value == "traspasos.edit"
    ) {
        openMenus.producto_sucursals = true;
    }

    if (
        route_current.value == "reportes.usuarios" ||
        route_current.value == "reportes.clientes" ||
        route_current.value == "reportes.proveedors" ||
        route_current.value == "reportes.productos" ||
        route_current.value == "reportes.stock_productos" ||
        route_current.value == "reportes.kardex_productos" ||
        route_current.value == "reportes.ingreso_bruto_productos" ||
        route_current.value == "reportes.orden_compras" ||
        route_current.value == "reportes.salida_productos" ||
        route_current.value == "reportes.ventas" ||
        route_current.value == "reportes.venta_detalles" ||
        route_current.value == "reportes.proformas" ||
        route_current.value == "reportes.recepcions" ||
        route_current.value == "reportes.faltantes" ||
        route_current.value == "reportes.pago_compras" ||
        route_current.value == "reportes.compras_credito" ||
        route_current.value == "reportes.cobro_creditos" ||
        route_current.value == "reportes.ventas_creditos" ||
        route_current.value == "reportes.movimiento_cajas"
    ) {
        openMenus.reportes = true;
    }
};

const openMenus = reactive({
    usuarios: false,
    enfermedads: false,
    reportes: false,
});

// se obtiene le metodo llamado removeNavigateListener para eliminar el listener de navegación cuando el componente se desmonte
const removeNavigateListener = router.on("navigate", () => {
    route_current.value = route().current();
    sincronizarMenus();
    closeSidebar();
});

onMounted(() => {
    route_current.value = route().current();
    sincronizarMenus();
});

const salir = () => {
    authStore.salir();
};

onUnmounted(() => {
    removeNavigateListener();
});
</script>
<template>
    <!-- Main Sidebar Container -->
    <aside class="app-sidebar shadow bgWhite">
        <!-- Brand Logo -->
        <div class="sidebar-brand bg1">
            <a
                :href="route('inicio')"
                class="brand-link d-flex justify-content-center align-items-center py-0"
            >
                <img
                    :src="configuracionStore.oConfiguracion.url_logo"
                    alt="Logo"
                    class="rounded-circle"
                    style="max-height: 51px"
                />
                <span class="brand-text font-weight-600 ml-1 text-white">{{
                    configuracionStore.oConfiguracion.nombre_sistema
                }}</span>
            </a>
        </div>
        <!-- Sidebar -->
        <div class="sidebar-wrapper">
            <!-- Sidebar user panel (optional) -->
            <div class="user-panel mt-3 pb-2 d-flex border-bottom">
                <div class="image">
                    <img
                        :src="usuario?.url_foto"
                        class="rounded-circle elevation-2 user-image"
                        alt="User Image"
                    />
                </div>
                <div class="info">
                    <Link
                        :href="route('profile.edit')"
                        class="d-block text-decoration-none"
                    >
                        <div class="nombre">
                            {{ usuario?.nombre }} {{ usuario?.paterno }}
                            {{ usuario?.materno }}
                        </div>
                        <div class="tipo">{{ usuario?.role.nombre }}</div>
                    </Link>
                </div>
            </div>

            <!-- Sidebar Menu -->
            <nav class="mt-2">
                <ul
                    class="nav sidebar-menu flex-column"
                    data-lte-toggle="treeview"
                    role="navigation"
                    aria-label="Main navigation"
                    data-accordion="false"
                    id="navigation"
                >
                    <ItemMenu
                        :label="'Inicio'"
                        :ruta="'inicio'"
                        :icon="'fa fa-home'"
                    ></ItemMenu>
                    <li
                        class="nav-header font-weight-bold"
                        v-if="
                            permisos == '*' ||
                            permisos.includes('ventas.index') ||
                            permisos.includes('ventas.create') ||
                            permisos.includes('producto_sucursals.index') ||
                            permisos.includes(
                                'productos.actualizacionPrecios',
                            ) ||
                            permisos.includes('ingreso_productos.index') ||
                            permisos.includes('ingreso_productos.create') ||
                            permisos.includes('salida_productos.index') ||
                            permisos.includes('salida_productos.create')
                        "
                    >
                        OPERACIONES
                    </li>
                    <ItemMenu
                        v-if="
                            permisos == '*' ||
                            permisos.includes('ventas.create')
                        "
                        :label="'Nueva Venta'"
                        :ruta="'ventas.create'"
                        :icon="'fa fa-money-check-alt'"
                    ></ItemMenu>
                    <ItemMenu
                        v-if="
                            permisos == '*' || permisos.includes('ventas.index')
                        "
                        :label="'Ventas'"
                        :array-ruta-class-active="[
                            'ventas.index',
                            'ventas.edit',
                        ]"
                        :ruta="'ventas.index'"
                        :icon="'fa fa-list-alt'"
                    ></ItemMenu>
                    <li
                        class="nav-item"
                        v-if="
                            permisos == '*' ||
                            permisos.includes('proformas.index') ||
                            permisos.includes('proformas.create')
                        "
                        :class="{ 'menu-open': openMenus.proformas }"
                    >
                        <a
                            href="#"
                            class="nav-link"
                            :class="[
                                route_current == 'proformas.index' ||
                                route_current == 'proformas.create' ||
                                route_current == 'proformas.edit'
                                    ? 'active menu-is-opening menu-open'
                                    : '',
                            ]"
                            @click.prevent="toggleSubMenu('proformas')"
                        >
                            <i class="nav-icon fa fa-clipboard-list"></i>
                            <p>
                                Proformas
                                <i class="nav-arrow fa fa-chevron-right"></i>
                            </p>
                        </a>
                        <ul
                            class="nav nav-treeview"
                            role="navigation"
                            aria-label="Navigation 4"
                            :style="{
                                maxHeight: openMenus.proformas
                                    ? '500px'
                                    : '0px',
                            }"
                        >
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('proformas.index')
                                "
                                :label="'Lista de Proformas'"
                                :ruta="'proformas.index'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('proformas.create')
                                "
                                :label="'Nueva Proforma'"
                                :ruta="'proformas.create'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                        </ul>
                    </li>
                    <li
                        class="nav-item"
                        v-if="
                            permisos == '*' ||
                            permisos.includes('movimiento_cajas.index') ||
                            permisos.includes('movimiento_cajas.create') ||
                            permisos.includes('ingreso_productos.pagos') ||
                            permisos.includes('ventas.cobros')
                        "
                        :class="{ 'menu-open': openMenus.movimiento_cajas }"
                    >
                        <a
                            href="#"
                            class="nav-link"
                            :class="[
                                route_current == 'movimiento_cajas.index' ||
                                route_current == 'movimiento_cajas.create' ||
                                route_current == 'ingreso_productos.pagos' ||
                                route_current == 'ventas.cobros'
                                    ? 'active menu-is-opening menu-open'
                                    : '',
                            ]"
                            @click.prevent="toggleSubMenu('movimiento_cajas')"
                        >
                            <i class="nav-icon fa fa-cash-register"></i>
                            <p>
                                Movimiento de Cajas
                                <i class="nav-arrow fa fa-chevron-right"></i>
                            </p>
                        </a>
                        <ul
                            class="nav nav-treeview"
                            role="navigation"
                            aria-label="Navigation 4"
                            :style="{
                                maxHeight: openMenus.movimiento_cajas
                                    ? '500px'
                                    : '0px',
                            }"
                        >
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('movimiento_cajas.index')
                                "
                                :label="'Lista de Movimientos'"
                                :ruta="'movimiento_cajas.index'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('movimiento_cajas.create')
                                "
                                :label="'Registrar Movimiento'"
                                :ruta="'movimiento_cajas.create'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('ventas.cobros')
                                "
                                :label="'Cobro de Créditos'"
                                :ruta="'ventas.cobros'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('ingreso_productos.pagos')
                                "
                                :label="'Pago de Compras'"
                                :ruta="'ingreso_productos.pagos'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                        </ul>
                    </li>
                    <ItemMenu
                        v-if="
                            permisos == '*' ||
                            permisos.includes('kardex_productos.index')
                        "
                        :label="'Movimiento diario'"
                        :ruta="'kardex_productos.index'"
                        :icon="'fa fa-table'"
                    ></ItemMenu>
                    <ItemMenu
                        v-if="
                            permisos == '*' ||
                            permisos.includes('productos.actualizacionPrecios')
                        "
                        :label="'Actualización de precios'"
                        :ruta="'productos.actualizacionPrecios'"
                        :icon="'fa fa-sync'"
                    ></ItemMenu>
                    <ItemMenu
                        v-if="
                            permisos == '*' ||
                            permisos.includes('producto_sucursals.index')
                        "
                        :label="'Stock de Inventario'"
                        :ruta="'producto_sucursals.index'"
                        :icon="'fa fa-tags'"
                    ></ItemMenu>
                    <li
                        class="nav-item"
                        v-if="
                            permisos == '*' ||
                            permisos.includes('ingreso_productos.index') ||
                            permisos.includes('ingreso_productos.create') ||
                            permisos.includes(
                                'ingreso_productos.verificacion_ingresos',
                            ) ||
                            permisos.includes(
                                'ingreso_productos.faltantes_ingresos',
                            ) ||
                            permisos.includes(
                                'ingreso_productos.faltantes_create',
                            ) ||
                            permisos.includes(
                                'ingreso_productos.faltantes_edit',
                            ) ||
                            permisos.includes('salida_productos.index') ||
                            permisos.includes('salida_productos.create') ||
                            permisos.includes('traspasos.index')
                        "
                        :class="{ 'menu-open': openMenus.producto_sucursals }"
                    >
                        <a
                            href="#"
                            class="nav-link"
                            :class="[
                                route_current == 'ingreso_productos.index' ||
                                route_current == 'ingreso_productos.create' ||
                                route_current ==
                                    'ingreso_productos.verificacion_ingresos' ||
                                route_current ==
                                    'ingreso_productos.verificacion_create' ||
                                route_current ==
                                    'ingreso_productos.verificacion_edit' ||
                                route_current ==
                                    'ingreso_productos.faltantes_ingresos' ||
                                route_current ==
                                    'ingreso_productos.faltantes_create' ||
                                route_current ==
                                    'ingreso_productos.faltantes_edit' ||
                                route_current == 'salida_productos.index' ||
                                route_current == 'salida_productos.create' ||
                                route_current == 'traspasos.index' ||
                                route_current == 'traspasos.create' ||
                                route_current == 'traspasos.edit'
                                    ? 'active menu-is-opening menu-open'
                                    : '',
                            ]"
                            @click.prevent="toggleSubMenu('producto_sucursals')"
                        >
                            <i class="nav-icon fa fa-boxes"></i>
                            <p>
                                Inventario de Productos
                                <i class="nav-arrow fa fa-chevron-right"></i>
                            </p>
                        </a>
                        <ul
                            class="nav nav-treeview"
                            role="navigation"
                            aria-label="Navigation 4"
                            :style="{
                                maxHeight: openMenus.producto_sucursals
                                    ? '500px'
                                    : '0px',
                            }"
                        >
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('ingresos.create')
                                "
                                :label="'Orden de Compra'"
                                :ruta="'ingreso_productos.create'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes(
                                        'ingresos.verificacion_ingresos',
                                    )
                                "
                                :label="'Recepción de Compras'"
                                :ruta="'ingreso_productos.verificacion_ingresos'"
                                :array-ruta-class-active="[
                                    'ingreso_productos.verificacion_ingresos',
                                    'ingreso_productos.verificacion_create',
                                    'ingreso_productos.verificacion_edit',
                                ]"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes(
                                        'ingreso_productos.faltantes_ingresos',
                                    )
                                "
                                :label="'Recepción de Faltantes'"
                                :ruta="'ingreso_productos.faltantes_ingresos'"
                                :array-ruta-class-active="[
                                    'ingreso_productos.faltantes_ingresos',
                                    'ingreso_productos.faltantes_create',
                                    'ingreso_productos.faltantes_edit',
                                ]"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('traspasos.index')
                                "
                                :array-ruta-class-active="[
                                    'traspasos.index',
                                    'traspasos.create',
                                    'traspasos.edit',
                                ]"
                                :label="'Traspasos de Productos'"
                                :ruta="'traspasos.index'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('ingreso_productos.index')
                                "
                                :label="'Historial de Compras'"
                                :ruta="'ingreso_productos.index'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('salida_productos.create')
                                "
                                :label="'Bajas/Ajustes de Productos'"
                                :ruta="'salida_productos.create'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('salida_productos.index')
                                "
                                :label="'Historial de Bajas/Ajustes'"
                                :ruta="'salida_productos.index'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                        </ul>
                    </li>
                    <li
                        class="nav-header font-weight-bold"
                        v-if="
                            permisos == '*' ||
                            permisos.includes('usuarios.index') ||
                            permisos.includes('clientes.index') ||
                            permisos.includes('sucursals.index') ||
                            permisos.includes('almacens.index') ||
                            permisos.includes('productos.index') ||
                            permisos.includes('categorias.index') ||
                            permisos.includes('marcas.index') ||
                            permisos.includes('unidad_medidas.index') ||
                            permisos.includes('proveedors.index') ||
                            permisos.includes('notificacion_users.index')
                        "
                    >
                        ADMINISTRACIÓN
                    </li>
                    <ItemMenu
                        v-if="
                            permisos == '*' ||
                            permisos.includes('notificacion_users.index')
                        "
                        :label="'Notificaciones'"
                        :array-ruta-class-active="[
                            'notificacion_users.index',
                            'notificacion_users.show',
                        ]"
                        :ruta="'notificacion_users.index'"
                        :icon="'fa fa-bell'"
                    ></ItemMenu>
                    <ItemMenu
                        v-if="
                            permisos == '*' ||
                            permisos.includes('clientes.index')
                        "
                        :label="'Clientes'"
                        :array-ruta-class-active="[
                            'clientes.index',
                            'cliente_productos.index',
                        ]"
                        :ruta="'clientes.index'"
                        :icon="'fa fa-user-friends'"
                    ></ItemMenu>
                    <ItemMenu
                        v-if="
                            permisos == '*' ||
                            permisos.includes('proveedors.index')
                        "
                        :label="'Proveedores'"
                        :ruta="'proveedors.index'"
                        :icon="'fa fa-truck'"
                    ></ItemMenu>
                    <ItemMenu
                        v-if="
                            permisos == '*' ||
                            permisos.includes('sucursals.index')
                        "
                        :label="'Sucursales'"
                        :ruta="'sucursals.index'"
                        :icon="'fa fa-building'"
                    ></ItemMenu>
                    <ItemMenu
                        v-if="
                            permisos == '*' ||
                            permisos.includes('almacens.index')
                        "
                        :label="'Almacenes'"
                        :ruta="'almacens.index'"
                        :icon="'fa fa-warehouse'"
                    ></ItemMenu>
                    <li
                        class="nav-item"
                        v-if="
                            permisos == '*' ||
                            permisos.includes('productos.index') ||
                            permisos.includes('categorias.index') ||
                            permisos.includes('marcas.index') ||
                            permisos.includes('unidad_medidas.index')
                        "
                        :class="{ 'menu-open': openMenus.productos }"
                    >
                        <a
                            href="#"
                            class="nav-link"
                            :class="[
                                route_current == 'productos.index' ||
                                route_current == 'categorias.index' ||
                                route_current == 'marcas.index' ||
                                route_current == 'unidad_medidas.index'
                                    ? 'active menu-is-opening menu-open'
                                    : '',
                            ]"
                            @click.prevent="toggleSubMenu('productos')"
                        >
                            <i class="nav-icon fa fa-clipboard-list"></i>
                            <p>
                                Productos
                                <i class="nav-arrow fa fa-chevron-right"></i>
                            </p>
                        </a>
                        <ul
                            class="nav nav-treeview"
                            role="navigation"
                            aria-label="Navigation 4"
                            :style="{
                                maxHeight: openMenus.productos
                                    ? '500px'
                                    : '0px',
                            }"
                        >
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('productos.index')
                                "
                                :label="'Lista de Productos'"
                                :ruta="'productos.index'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('categorias.index')
                                "
                                :label="'Categorías'"
                                :ruta="'categorias.index'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('marcas.index')
                                "
                                :label="'Marcas'"
                                :ruta="'marcas.index'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('unidad_medidas.index')
                                "
                                :label="'Unidades de Medida'"
                                :ruta="'unidad_medidas.index'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                        </ul>
                    </li>
                    <li
                        class="nav-item"
                        v-if="
                            permisos == '*' ||
                            permisos.includes('usuarios.index') ||
                            permisos.includes('roles.index') ||
                            permisos.includes('roles.edit')
                        "
                        :class="{ 'menu-open': openMenus.usuarios }"
                    >
                        <a
                            href="#"
                            class="nav-link"
                            :class="[
                                route_current == 'usuarios.index' ||
                                route_current == 'roles.index' ||
                                route_current == 'roles.edit'
                                    ? 'active menu-is-opening menu-open'
                                    : '',
                            ]"
                            @click.prevent="toggleSubMenu('usuarios')"
                        >
                            <i class="nav-icon fa fa-users"></i>
                            <p>
                                Usuarios
                                <i class="nav-arrow fa fa-chevron-right"></i>
                            </p>
                        </a>
                        <ul
                            class="nav nav-treeview"
                            role="navigation"
                            aria-label="Navigation 4"
                            :style="{
                                maxHeight: openMenus.usuarios ? '500px' : '0px',
                            }"
                        >
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('usuarios.index')
                                "
                                :label="'Lista de Usuarios'"
                                :ruta="'usuarios.index'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('roles.index') ||
                                    permisos.includes('roles.edit')
                                "
                                :label="'Roles y Permisos'"
                                :ruta="'roles.index'"
                                :array-ruta-class-active="[
                                    'roles.index',
                                    'roles.edit',
                                ]"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                        </ul>
                    </li>
                    <li
                        class="nav-header font-weight-bold"
                        v-if="
                            permisos == '*' ||
                            permisos.includes('reportes.usuarios') ||
                            permisos.includes('reportes.clientes') ||
                            permisos.includes('reportes.proveedors') ||
                            permisos.includes('reportes.productos') ||
                            permisos.includes('reportes.stock_productos') ||
                            permisos.includes('reportes.orden_compras') ||
                            permisos.includes('reportes.salida_productos') ||
                            permisos.includes('reportes.ventas') ||
                            permisos.includes('reportes.venta_detalles') ||
                            permisos.includes('reportes.proformas') ||
                            permisos.includes('reportes.recepcions') ||
                            permisos.includes('reportes.faltantes') ||
                            permisos.includes('reportes.pago_compras') ||
                            permisos.includes('reportes.compras_credito') ||
                            permisos.includes('reportes.cobro_creditos') ||
                            permisos.includes('reportes.ventas_creditos') ||
                            permisos.includes('reportes.movimiento_cajas')
                        "
                    >
                        REPORTES
                    </li>

                    <li
                        class="nav-item"
                        v-if="
                            permisos == '*' ||
                            permisos.includes('reportes.usuarios') ||
                            permisos.includes('reportes.clientes') ||
                            permisos.includes('reportes.proveedors') ||
                            permisos.includes('reportes.productos') ||
                            permisos.includes('reportes.stock_productos') ||
                            permisos.includes('reportes.kardex_productos') ||
                            permisos.includes(
                                'reportes.ingreso_bruto_productos',
                            ) ||
                            permisos.includes('reportes.orden_compras') ||
                            permisos.includes('reportes.salida_productos') ||
                            permisos.includes('reportes.ventas') ||
                            permisos.includes('reportes.venta_detalles') ||
                            permisos.includes('reportes.proformas') ||
                            permisos.includes('reportes.recepcions') ||
                            permisos.includes('reportes.faltantes') ||
                            permisos.includes('reportes.pago_compras') ||
                            permisos.includes('reportes.compras_credito') ||
                            permisos.includes('reportes.cobro_creditos') ||
                            permisos.includes('reportes.ventas_creditos') ||
                            permisos.includes('reportes.movimiento_cajas')
                        "
                        :class="{ 'menu-open': openMenus.reportes }"
                    >
                        <a
                            href="#"
                            class="nav-link"
                            :class="[
                                route_current == 'reportes.usuarios' ||
                                route_current == 'reportes.clientes' ||
                                route_current == 'reportes.proveedors' ||
                                route_current == 'reportes.productos' ||
                                route_current == 'reportes.stock_productos' ||
                                route_current == 'reportes.kardex_productos' ||
                                route_current ==
                                    'reportes.ingreso_bruto_productos' ||
                                route_current == 'reportes.orden_compras' ||
                                route_current == 'reportes.salida_productos' ||
                                route_current == 'reportes.ventas' ||
                                route_current == 'reportes.venta_detalles' ||
                                route_current == 'reportes.proformas' ||
                                route_current == 'reportes.recepcions' ||
                                route_current == 'reportes.faltantes' ||
                                route_current == 'reportes.pago_compras' ||
                                route_current == 'reportes.compras_credito' ||
                                route_current == 'reportes.cobro_creditos' ||
                                route_current == 'reportes.ventas_creditos' ||
                                route_current == 'reportes.movimiento_cajas'
                                    ? 'active menu-is-opening menu-open'
                                    : '',
                            ]"
                            @click.prevent="toggleSubMenu('reportes')"
                        >
                            <i class="nav-icon fa fa-file-pdf"></i>
                            <p>
                                Reportes
                                <i class="nav-arrow fa fa-chevron-right"></i>
                            </p>
                        </a>
                        <ul
                            class="nav nav-treeview"
                            role="navigation"
                            aria-label="Navigation 4"
                            :style="{
                                maxHeight: openMenus.reportes
                                    ? '1000px'
                                    : '0px',
                            }"
                        >
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes(
                                        'reportes.movimiento_cajas',
                                    )
                                "
                                :label="'Movimiento de Cajas'"
                                :ruta="'reportes.movimiento_cajas'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('reportes.recepcions')
                                "
                                :label="'Recepción de Compras'"
                                :ruta="'reportes.recepcions'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('reportes.faltantes')
                                "
                                :label="'Recepción de Faltantes'"
                                :ruta="'reportes.faltantes'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('reportes.pago_compras')
                                "
                                :label="'Lista Pago de Compras'"
                                :ruta="'reportes.pago_compras'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('reportes.cobro_creditos')
                                "
                                :label="'Lista Cobro de Créditos'"
                                :ruta="'reportes.cobro_creditos'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes(
                                        'reportes.ventas_creditos',
                                    )
                                "
                                :label="'Ventas a Crédito'"
                                :ruta="'reportes.ventas_creditos'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes(
                                        'reportes.compras_credito',
                                    )
                                "
                                :label="'Compras a Crédito'"
                                :ruta="'reportes.compras_credito'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('reportes.venta_detalles')
                                "
                                :label="'Ventas Detalles'"
                                :ruta="'reportes.venta_detalles'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('reportes.ventas')
                                "
                                :label="'Listado de Ventas'"
                                :ruta="'reportes.ventas'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('reportes.proformas')
                                "
                                :label="'Listado de Proformas'"
                                :ruta="'reportes.proformas'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('reportes.orden_compras')
                                "
                                :label="'Listado de Ordenes de Compra'"
                                :ruta="'reportes.orden_compras'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes(
                                        'reportes.salida_productos',
                                    )
                                "
                                :label="'Listado de Salida de Productos'"
                                :ruta="'reportes.salida_productos'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes(
                                        'reportes.ingreso_bruto_productos',
                                    )
                                "
                                :label="'Ingreso Bruto por Productos'"
                                :ruta="'reportes.ingreso_bruto_productos'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes(
                                        'reportes.kardex_productos',
                                    )
                                "
                                :label="'Kardex de Productos'"
                                :ruta="'reportes.kardex_productos'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes(
                                        'reportes.stock_productos',
                                    )
                                "
                                :label="'Stock de Productos'"
                                :ruta="'reportes.stock_productos'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('reportes.productos')
                                "
                                :label="'Lista de Productos'"
                                :ruta="'reportes.productos'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('reportes.clientes')
                                "
                                :label="'Lista de Clientes'"
                                :ruta="'reportes.clientes'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('reportes.proveedors')
                                "
                                :label="'Lista de Proveedores'"
                                :ruta="'reportes.proveedors'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                            <ItemMenu
                                v-if="
                                    permisos == '*' ||
                                    permisos.includes('reportes.usuarios')
                                "
                                :label="'Lista de Usuarios'"
                                :ruta="'reportes.usuarios'"
                                :icon="'fa fa-angle-right'"
                            ></ItemMenu>
                        </ul>
                    </li>

                    <li class="nav-header font-weight-bold">OTROS</li>
                    <ItemMenu
                        v-if="
                            permisos == '*' ||
                            permisos.includes('tipo_ingresos.index')
                        "
                        :label="'Tipos de Ingresos'"
                        :ruta="'tipo_ingresos.index'"
                        :icon="'fa fa-list'"
                    ></ItemMenu>
                    <ItemMenu
                        v-if="
                            permisos == '*' ||
                            permisos.includes('tipo_salidas.index')
                        "
                        :label="'Tipos de Salidas'"
                        :ruta="'tipo_salidas.index'"
                        :icon="'fa fa-list'"
                    ></ItemMenu>
                    <ItemMenu
                        v-if="
                            permisos == '*' ||
                            permisos.includes('tipo_documentos.index')
                        "
                        :label="'Tipos de Documentos'"
                        :ruta="'tipo_documentos.index'"
                        :icon="'fa fa-list'"
                    ></ItemMenu>
                    <ItemMenu
                        v-if="
                            permisos == '*' ||
                            permisos.includes('configuracions.index')
                        "
                        :label="'Configuración Sistema'"
                        :ruta="'configuracions.index'"
                        :icon="'fa fa-cog'"
                    ></ItemMenu>
                    <!-- <ItemMenu
                        :label="'Perfil'"
                        :ruta="'profile.edit'"
                        :icon="'fa fa-id-card'"
                    ></ItemMenu> -->
                    <li class="nav-item">
                        <a
                            href="#"
                            class="nav-link"
                            @click.prevent="salir()"
                            ref="link"
                        >
                            <i class="nav-icon fa fa-power-off"></i>
                            <p>Salir</p>
                        </a>
                    </li>
                </ul>
            </nav>
            <!-- /.sidebar-menu -->
        </div>
        <!-- /.sidebar -->
    </aside>
</template>
<style scoped></style>
