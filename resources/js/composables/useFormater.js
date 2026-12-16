export const useFormater = () => {
    const getFormatoMoneda = (valor) => {
        return new Intl.NumberFormat("en-US", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        }).format(valor ?? 0);
    };

    return {
        getFormatoMoneda,
    };
};
