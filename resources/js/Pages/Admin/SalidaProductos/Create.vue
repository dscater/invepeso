<script setup>
import Content from "@/Components/Content.vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import { useSalidaProductos } from "@/composables/salida_productos/useSalidaProductos";
import Formulario from "./Formulario.vue";
const { props: props_page } = usePage();
const props = defineProps({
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
    tipo_salidas: {
        type: Array,
        default: () => [],
    },
});
const { setSalidaProducto, limpiarSalidaProducto, form } = useSalidaProductos();
</script>
<template>
    <Head title="Bajas/Ajustes de Productos"></Head>
    <Content>
        <template #header>
            <div class="row">
                <div class="col-sm-6">
                    <h3 class="m-0">
                        <i class="fa fa-minus-circle"></i> Bajas/Ajustes de
                        Productos
                    </h3>
                </div>
                <!-- /.col -->
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-end">
                        <li class="breadcrumb-item">
                            <Link :href="route('inicio')">Inicio</Link>
                        </li>
                        <li class="breadcrumb-item">
                            <Link :href="route('salida_productos.index')"
                                >Bajas/Ajustes de Productos</Link
                            >
                        </li>
                        <li class="breadcrumb-item active">Nuevo</li>
                    </ol>
                </div>
                <!-- /.col -->
            </div>
            <!-- /.row -->
        </template>
        <div class="row">
            <div class="col-md-12">
                <Formulario
                    :form="form"
                    :almacens="almacens"
                    :categorias="categorias"
                    :marcas="marcas"
                    :tipo_salidas="tipo_salidas"
                    @envio-formulario="limpiarSalidaProducto"
                ></Formulario>
            </div>
        </div>
    </Content>
</template>
