<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Cdek;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cdek\CalculateCdekTariffsRequest;
use App\Services\Cdek\CdekCalculatorService;
use Illuminate\Http\JsonResponse;

class CdekCalculatorController extends Controller
{
    /**
     * Рассчитывает доступные тарифы доставки.
     *
     * @param CalculateCdekTariffsRequest $request Валидированный запрос расчёта доставки.
     * @param CdekCalculatorService $calculatorService Сервис расчёта тарифов СДЭК.
     * @return JsonResponse JSON-ответ со списком доступных тарифов.
     */
    public function calculate(
        CalculateCdekTariffsRequest $request,
        CdekCalculatorService $calculatorService,
    ): JsonResponse {
        $validated = $request->validated();

        $tariffs = $calculatorService->calculate(
            fromLocation: $validated['from_location'],
            toLocation: $validated['to_location'],
            packages: $validated['packages'],
            shipmentPoint: $validated['shipment_point'] ?? null,
            deliveryPoint: $validated['delivery_point'] ?? null,
        );

        return response()->json([
            'data' => $tariffs,
        ]);
    }
}
