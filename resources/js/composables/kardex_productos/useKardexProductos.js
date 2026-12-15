import { useForm } from "@inertiajs/vue3";
import { onMounted, ref } from "vue";

export const useKardexProductos = () => {
    const initialState = {
        id: 0,
        sucursal_id: "",
        almacen_id: "",
        ingreso_detalle_id: "",
        tipo_registro: "",
        registro_id: "",
        modulo: "",
        producto_id: "",
        detalle: "",
        precio: "",
        tipo_is: "",
        cantidad_ingreso: "",
        cantidad_salida: "",
        cantidad_saldo: "",
        cu: "",
        monto_ingreso: "",
        monto_salida: "",
        monto_saldo: "",
        fecha: "",
        status: "",
        _method: "POST",
    };

    const form = useForm({ ...initialState });

    const setKardexProducto = (item = null) => {
        form.clearErrors();
        form.reset();
        Object.assign(form, item);
        form._method = "PUT";
    };

    const limpiarKardexProducto = () => {
        form.clearErrors();
        form.reset();
        form.defaults({ ...initialState });
    };

    onMounted(() => {});

    return {
        form,
        setKardexProducto,
        limpiarKardexProducto,
    };
};
