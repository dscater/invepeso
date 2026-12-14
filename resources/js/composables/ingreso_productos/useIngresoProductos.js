import { useForm } from "@inertiajs/vue3";
import { onMounted, ref } from "vue";
import { useDate } from "../useDate";

export const useIngresoProductos = () => {
    const initialState = {
        id: 0,
        codigo: "",
        sucursal_id: "",
        almacen_id: "",
        tipo_ingreso_id: "",
        proveedor_id: "",
        descripcion: "",
        total: "",
        cancelado_efectivo: 0,
        cancelado_qr: 0,
        total_cancelado: 0,
        saldo: "",
        tipo_compra: "",
        fecha: useDate().getFechaActual(),
        hora: useDate().getHoraActual(),
        fecha_registro: "",
        user_id: "",
        status: "",
        ingreso_detalles: [],
        ingreso_detalles_pendientes: [],
        ingreso_recepcions: [],
        eliminados_recepcions: [],
        eliminados: [],
        _method: "POST",
    };

    const form = useForm({ ...initialState });

    const setIngresoProducto = (item = null) => {
        form.clearErrors();
        form.reset();
        Object.assign(form, item);
        form._method = "PUT";
    };

    const limpiarIngresoProducto = () => {
        form.clearErrors();
        form.reset();
        form.defaults({ ...initialState });
    };

    onMounted(() => {});

    return {
        form,
        setIngresoProducto,
        limpiarIngresoProducto,
    };
};
