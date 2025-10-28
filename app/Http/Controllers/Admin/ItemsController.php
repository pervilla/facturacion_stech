<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Item;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class ItemsController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        // Validación de los datos de entrada
        $validatedData = $request->validate([
            'comprobante_id' => 'required|integer',
            'producto_id' => 'required|integer',
            'descripcion' => 'required|string|max:255',
            'categoria_id' => 'required|integer',
            'unidad_id' => 'required|integer',
            'cantidad' => 'required|numeric|min:0.01',
            'tipo_igv_id' => 'required|integer',
            'costo' => 'required|numeric|min:0',
            'precio_base' => 'required|numeric|min:0',
            'importe' => 'required|numeric|min:0',
            'subtotal' => 'required|numeric|min:0',
            'igv' => 'required|numeric|min:0',
            'total' => 'required|numeric|min:0',
            'descuento' => 'nullable|numeric|min:0'
        ]);

        try {
            // Usar transacción para asegurar la integridad de los datos
            DB::transaction(function () use ($validatedData) {
                Item::updateOrCreate(
                    [
                        'comprobante_id' => $validatedData['comprobante_id'],
                        'producto_id' => $validatedData['producto_id']
                    ],
                    array_merge($validatedData, ['eliminado' => 0])
                );
            });

            return response()->json([
                'success' => true,
                'message' => 'Producto guardado correctamente.'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error al guardar el producto: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request)
    {
        $item=Item::where('comprobante_id',$request->comprobante_id)
        ->where('producto_id',$request->producto_id);
        $item->delete(); //returns true/false
    }
}
