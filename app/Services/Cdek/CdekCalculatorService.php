<?php

declare(strict_types=1);

namespace App\Services\Cdek;

use InvalidArgumentException;
use RuntimeException;

class CdekCalculatorService
{
    public function __construct(
        private readonly CdekClient $client,
    ) {
    }

    /**
     * Рассчитывает стоимость доставки по доступным тарифам.
     *
     * @param array{code: int|string, address?: string|null} $fromLocation
     * @param array{code: int|string, address?: string|null} $toLocation
     * @param array<int, array{
     *     weight: int|string,
     *     length: int|string,
     *     width: int|string,
     *     height: int|string,
     *     comment?: string|null
     * }> $packages
     * @return array<int, array<string, mixed>>
     *
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function calculate(
        array $fromLocation,
        array $toLocation,
        array $packages,
        ?string $shipmentPoint = null,
        ?string $deliveryPoint = null,
    ): array {
        $this->validateLocations(
            $fromLocation,
            $toLocation,
            $shipmentPoint,
            $deliveryPoint,
        );

        $this->validatePackages($packages);

        $shipmentPoint = $shipmentPoint !== null
            ? trim($shipmentPoint)
            : null;

        $deliveryPoint = $deliveryPoint !== null
            ? trim($deliveryPoint)
            : null;

        // Основные параметры расчёта.
        $payload = [
            'type' => 2,
            'currency' => 1,
            'lang' => 'rus',
            'from_location' => $fromLocation,
            'to_location' => $toLocation,
            'packages' => $packages,
        ];

        // При доставке через ПВЗ дополнительно указываем его код.
        if ($shipmentPoint !== null) {
            $payload['shipment_point'] = $shipmentPoint;
        }

        if ($deliveryPoint !== null) {
            $payload['delivery_point'] = $deliveryPoint;
        }

        $response = $this->client->post(
            'calculator/tarifflist',
            $payload,
        );

        $tariffs = $response['tariff_codes'] ?? null;

        if (!is_array($tariffs)) {
            throw new RuntimeException(
                'СДЭК вернул некорректный ответ при расчёте доставки.',
            );
        }

        // Убираем дубликаты тарифов по коду.
        $uniqueTariffs = [];

        foreach ($tariffs as $tariff) {
            if (!is_array($tariff)) {
                continue;
            }

            $code = $this->toPositiveInteger(
                $tariff['tariff_code'] ?? null,
            );

            $deliverySum = $tariff['delivery_sum'] ?? null;

            if (
                $code === null
                || !is_numeric($deliverySum)
                || !is_finite((float) $deliverySum)
                || (float) $deliverySum < 0
            ) {
                continue;
            }

            $dateRange = $tariff['delivery_date_range'] ?? [];

            if (!is_array($dateRange)) {
                $dateRange = [];
            }

            $uniqueTariffs[$code] = [
                'tariff_code' => $code,
                'tariff_name' => is_string($tariff['tariff_name'] ?? null)
                    ? $tariff['tariff_name']
                    : '',
                'tariff_description' => is_string(
                    $tariff['tariff_description'] ?? null,
                )
                    ? $tariff['tariff_description']
                    : '',
                'delivery_mode' => $this->toNonNegativeInteger(
                    $tariff['delivery_mode'] ?? null,
                ),
                'delivery_sum' => (float) $deliverySum,
                'period_min' => $this->toNonNegativeInteger(
                    $tariff['period_min'] ?? null,
                ),
                'period_max' => $this->toNonNegativeInteger(
                    $tariff['period_max'] ?? null,
                ),
                'calendar_min' => $this->toNonNegativeInteger(
                    $tariff['calendar_min'] ?? null,
                ),
                'calendar_max' => $this->toNonNegativeInteger(
                    $tariff['calendar_max'] ?? null,
                ),
                'delivery_date_range' => [
                    'min' => $dateRange['min'] ?? null,
                    'max' => $dateRange['max'] ?? null,
                ],
            ];
        }

        return array_values($uniqueTariffs);
    }

    /**
     * Проверяет корректность направлений доставки.
     *
     * @param array<string, mixed> $fromLocation
     * @param array<string, mixed> $toLocation
     *
     * @throws InvalidArgumentException
     */
    private function validateLocations(
        array $fromLocation,
        array $toLocation,
        ?string $shipmentPoint,
        ?string $deliveryPoint,
    ): void {
        if ($this->toPositiveInteger($fromLocation['code'] ?? null) === null) {
            throw new InvalidArgumentException(
                'Необходимо указать корректный город отправления.',
            );
        }

        if ($this->toPositiveInteger($toLocation['code'] ?? null) === null) {
            throw new InvalidArgumentException(
                'Необходимо указать корректный город получения.',
            );
        }

        if (
            $shipmentPoint !== null
            && trim($shipmentPoint) === ''
        ) {
            throw new InvalidArgumentException(
                'Некорректно указан пункт отправления СДЭК.',
            );
        }

        if (
            $deliveryPoint !== null
            && trim($deliveryPoint) === ''
        ) {
            throw new InvalidArgumentException(
                'Некорректно указан пункт получения СДЭК.',
            );
        }
    }

    /**
     * Проверяет параметры упаковки.
     *
     * @param array<int, mixed> $packages
     *
     * @throws InvalidArgumentException
     */
    private function validatePackages(array $packages): void
    {
        if ($packages === []) {
            throw new InvalidArgumentException(
                'Необходимо указать хотя бы одну посылку.',
            );
        }

        foreach ($packages as $package) {
            if (!is_array($package)) {
                throw new InvalidArgumentException(
                    'Некорректные параметры упаковки.',
                );
            }

            foreach (['weight', 'length', 'width', 'height'] as $field) {
                if (
                    $this->toPositiveInteger($package[$field] ?? null) === null
                ) {
                    throw new InvalidArgumentException(
                        'Некорректные параметры упаковки.',
                    );
                }
            }

            if (
                isset($package['comment'])
                && !is_string($package['comment'])
            ) {
                throw new InvalidArgumentException(
                    'Комментарий к посылке должен быть строкой.',
                );
            }
        }
    }

    /**
     * Преобразует значение в положительное целое число.
     *
     * Принимает целое число или строку из цифр.
     */
    private function toPositiveInteger(mixed $value): ?int
    {
        if (
            !is_int($value)
            && !(
                is_string($value)
                && preg_match('/\A[1-9]\d*\z/', $value)
            )
        ) {
            return null;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT);

        return $integer !== false && $integer > 0
            ? $integer
            : null;
    }

    /**
     * Преобразует значение в неотрицательное целое число.
     */
    private function toNonNegativeInteger(mixed $value): ?int
    {
        if (
            !is_int($value)
            && !(
                is_string($value)
                && preg_match('/\A\d+\z/', $value)
            )
        ) {
            return null;
        }

        $integer = filter_var($value, FILTER_VALIDATE_INT);

        return $integer !== false && $integer >= 0
            ? $integer
            : null;
    }
}