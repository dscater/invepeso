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
        type: [Number, String],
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
    return limpiarNumero(valor).toLocaleString("en-US", {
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

    valorVisible.value = String(limpiarNumero(model.value));

    requestAnimationFrame(() => {
        event.target.select();
    });
};

const salir = () => {
    let numero = limpiarNumero(valorVisible.value);

    numero = Math.max(numero, Number(props.min));

    numero = Number(numero.toFixed(2));

    model.value = numero;

    valorVisible.value = formatear(numero);

    enfocado.value = false;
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
