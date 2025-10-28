<?php
// app/Http/Requests/StoreGrupoClienteRequest.php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreGrupoClienteRequest extends FormRequest
{
    public function rules()
    {
        return [
            'nombre' => 'required|string|max:100',
            'codigo' => 'required|string|max:20|unique:grupos_clientes',
            'descuento' => 'numeric|between:0,100',
            'activo' => 'boolean'
        ];
    }
}