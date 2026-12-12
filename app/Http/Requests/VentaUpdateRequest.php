<?php

namespace App\Http\Requests;

use App\Rules\VentaDetalleRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class VentaUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            "codigo_venta" => "nullable",
            "almacen_id" => "required",
            "cliente_id" => "required",
            "fecha" => "required|date",
            "hora" => "required",
            "tipo_venta" => "required",
            "tipo_documento_id" => "nullable",
            "descripcion" => "nullable",
            "descuento" => "nullable|numeric|min:0",
            "porcentaje_descuento" => "nullable|numeric|min:0",
            "subtotal" => "required|numeric|min:0",
            "total" => "required|numeric|min:0",
            "saldo" => "required|numeric|min:0",
            "cancelado_efectivo" => "required|decimal:0,2|min:0",
            "cancelado_qr" => "required|decimal:0,2|min:0",
            "venta_detalles" => ["required", new VentaDetalleRule()],
            "eliminados" => "nullable",
        ];

        // if ($this->cancelado > 0) {
        //     $rules["tipo_pago"] = "required";
        // }

        return $rules;
    }

    public function messages()
    {
        return [
            "almacen_id.required" => "Debes indicar el almacén",
            "cliente_id.required" => "Debes seleccionar el cliente",
            "fecha.required" => "Debes indicar la fecha de la venta",
            "fecha.date" => "Debes indicar una fecha valida",
            "hora.required" => "Debes indicar la hora de la venta",
            "tipo_venta.required" => "Debes seleccionar el tipo de venta",
            "tipo_documento_id.required" => "Debes seleccionar el tipo de documento",
            "descripcion.required" => "Debes completar este campo",
            "cantidad.required" => "No se encontró el total de la compra",
            "tipo_pago.required" => "Debes seleccionar el tipo de pago",
            "total.required" => "El total de la venta es obligatorio",
            "saldo.required" => "El total de la venta es obligatorio",
            "saldo.numeric" => "El saldo debe ser un valor númerico",
            "saldo.min" => "El saldo no puede ser menor a :min",
            "descuento.numeric" => "El descuento debe ser un valor númerico",
            "venta_detalles.required" => "Debes agregar al menos un producto",
            "cancelado_efectivo.required" => "Debes completar el campo de cancelado en efectivo.",
            "cancelado_efectivo.decimal" => "Debes ingresar un valor númerico de hasta 2 decimales",
            "cancelado_efectivo.min" => "Debes ingresar un valor númerico no puede ser menor :min",
            "cancelado_qr.required" => "Debes completar el campo de cancelado en qr.",
            "cancelado_qr.decimal" => "Debes ingresar un valor númerico de hasta 2 decimales",
            "cancelado_qr.min" => "Debes ingresar un valor númerico no puede ser menor :min",
        ];
    }
}
