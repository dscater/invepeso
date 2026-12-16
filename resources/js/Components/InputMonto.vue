<script setup>
import { ref, watch } from "vue";

const model = defineModel();

const props = defineProps({
    placeholder: {
        type: String,
        default: "0.00",
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    readonly: {
        type: Boolean,
        default: false,
    },
    min: {
        type: Number,
        default: 0,
    },
});

const enfocado = ref(false);
const valorVisible = ref("");

const limpiarNumero = (valor) => {
    if (valor === null || valor === undefined || valor === "") {
        return 0;
    }

    const numero = Number(String(valor).replace(/,/g, ""));

    return Number.isFinite(numero) ? numero : 0;
};

const formatear = (valor) => {
    const numero = limpiarNumero(valor);

    return numero.toLocaleString("en-US", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
};

watch(
    model,
    (nuevoValor) => {
        if (!enfocado.value) {
            valorVisible.value = formatear(nuevoValor);
        }
    },
    { immediate: true },
);

const actualizarValor = (event) => {
    let valor = event.target.value;

    // Permitir únicamente números y un punto decimal.
    valor = valor.replace(/[^0-9.]/g, "");

    const partes = valor.split(".");

    if (partes.length > 2) {
        valor = partes[0] + "." + partes.slice(1).join("");
    }

    valorVisible.value = valor;

    if (valor === "" || valor === ".") {
        model.value = 0;
        return;
    }

    const numero = Number(valor);

    if (Number.isFinite(numero)) {
        model.value = numero;
    }
};

const enfocar = (event) => {
    enfocado.value = true;

    // Quitar los separadores para editar.
    const numero = limpiarNumero(model.value);

    valorVisible.value = String(numero);

    requestAnimationFrame(() => {
        event.target.select();
    });
};

const salir = () => {
    enfocado.value = false;

    let numero = limpiarNumero(model.value);

    // Aplicar el mínimo permitido.
    numero = Math.max(numero, props.min);

    model.value = Number(numero.toFixed(2));
    valorVisible.value = formatear(model.value);
};
</script>

<template>
    <input
        type="text"
        inputmode="decimal"
        :value="valorVisible"
        :placeholder="placeholder"
        :disabled="disabled"
        :readonly="readonly"
        @focus="enfocar"
        @input="actualizarValor"
        @blur="salir"
        class="form-control"
    />
</template>
