<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class VentaCobroStoreRequest extends FormRequest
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
        return [
            "almacen_id" => "required",
            "tipo_pago" => "required",
            "monto_efectivo" => "required|numeric|min:0",
            "monto_qr" => "required|numeric|min:0",
            "fecha" => "required|date",
            "hora" => "required",
        ];
    }

    public function messages()
    {
        return [
            "almacen_id.required" => "Debes seleccionar un almacén",
            "monto_efectivo.required" => "Debes completar el campo de monto efectivo.",
            "monto_efectivo.numeric" => "Debes ingresar un valor númerico",
            "monto_efectivo.min" => "Debes ingresar un valor númerico no puede ser menor :min",
            "monto_qr.required" => "Debes completar el campo de monto qr.",
            "monto_qr.numeric" => "Debes ingresar un valor númerico",
            "monto_qr.min" => "Debes ingresar un valor númerico no puede ser menor :min",
            "fecha.required" => "Debes ingresar una fecha",
            "fecha.date" => "Debes ingresar una fecha valida",
            "hora.required" => "Debes ingresar una hora",
        ];
    }
}
