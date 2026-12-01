<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchReturnableSaleRequest;
use App\Services\Devoluciones\ReturnableSaleService;
use Illuminate\Http\JsonResponse;

class ReturnSearchController extends Controller
{
    public function __invoke(
        SearchReturnableSaleRequest $request,
        ReturnableSaleService $returnableSales,
    ): JsonResponse {
        $data = $request->validated();
        $venta = $returnableSales->buscar(
            (int) $request->user()->tienda_id,
            (string) $data['document_type'],
            (string) $data['comprobante'],
        );

        return response()->json(['sale' => $returnableSales->presentar($venta)]);
    }
}
