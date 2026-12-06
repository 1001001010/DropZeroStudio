<?php

declare(strict_types=1);

namespace App\Services\Cdek;

use Carbon\Carbon;
use InvalidArgumentException;

class CdekShipmentService
{
    public function __construct(
        private readonly CdekClient $client,
    ) {
    }

    /**
     * Создаёт отправление в СДЭК.
     *
     * Формирует и проверяет payload, отправляет его в API и возвращает
     * исходный ответ СДЭК.
     *
     * @param array<string, mixed> $sender Контактные данные отправителя.
     * @param array<string, mixed> $recipient Контактные данные получателя.
     * @param array<int, array<string, mixed>> $packages Грузовые места.
     * @param array<string, mixed>|null $fromLocation Адрес отправления.
     * @param array<string, mixed>|null $toLocation Адрес получения.
     * @return array<string, mixed> Ответ API СДЭК.
     */
    public function create(
        int $tariffCode,
        array $sender,
        array $recipient,
        array $packages,
        ?array $fromLocation = null,
        ?array $toLocation = null,
        ?string $shipmentPoint = null,
        ?string $deliveryPoint = null,
        ?string $number = null,
        ?string $comment = null,
    ): array {
        $payload = $this->buildPayload(
            tariffCode: $tariffCode,
            sender: $sender,
            recipient: $recipient,
            packages: $packages,
            fromLocation: $fromLocation,
            toLocation: $toLocation,
            shipmentPoint: $shipmentPoint,
            deliveryPoint: $deliveryPoint,
            number: $number,
            comment: $comment,
        );

        return $this->client->post('orders', $payload);
    }

    /**
     * Формирует и проверяет payload для создания отправления.
     *
     * Метод не обращается к API и может использоваться отдельно
     * для предварительной проверки структуры запроса.
     *
     * @param array<string, mixed> $sender Контактные данные отправителя.
     * @param array<string, mixed> $recipient Контактные данные получателя.
     * @param array<int, array<string, mixed>> $packages Грузовые места.
     * @param array<string, mixed>|null $fromLocation Адрес отправления.
     * @param array<string, mixed>|null $toLocation Адрес получения.
     * @return array<string, mixed> Подготовленный payload API СДЭК.
     */
    public function buildPayload(
        int $tariffCode,
        array $sender,
        array $recipient,
        array $packages,
        ?array $fromLocation = null,
        ?array $toLocation = null,
        ?string $shipmentPoint = null,
        ?string $deliveryPoint = null,
        ?string $number = null,
        ?string $comment = null,
    ): array {
        $this->validateTariff($tariffCode);

        // Компания обязательна для отправителя, но не для получателя.
        $this->validateContact(
            contact: $sender,
            role: 'отправителя',
            requireCompany: true,
        );

        $this->validateContact(
            contact: $recipient,
            role: 'получателя',
        );

        // Для каждой стороны должен быть выбран ровно один способ доставки.
        $this->validateLocation(
            location: $fromLocation,
            point: $shipmentPoint,
            role: 'отправления',
        );

        $this->validateLocation(
            location: $toLocation,
            point: $deliveryPoint,
            role: 'получения',
        );

        $this->validatePackages($packages);

        $senderPayload = $this->normalizeContact(
            contact: $sender,
            includeCompany: true,
        );

        $recipientPayload = $this->normalizeContact($recipient);
        $packagesPayload = $this->normalizePackages($packages);

        $payload = [
            'type' => 2,
            'tariff_code' => $tariffCode,
            'sender' => $senderPayload,
            'recipient' => $recipientPayload,
            'packages' => $packagesPayload,
        ];

        if ($fromLocation !== null && $fromLocation !== []) {
            $payload['from_location'] = $this->normalizeLocation($fromLocation);
        } else {
            $payload['shipment_point'] = trim((string) $shipmentPoint);
        }

        if ($toLocation !== null && $toLocation !== []) {
            $payload['to_location'] = $this->normalizeLocation($toLocation);
        } else {
            $payload['delivery_point'] = trim((string) $deliveryPoint);
        }

        if ($number !== null && trim($number) !== '') {
            $payload['number'] = trim($number);
        }

        if ($comment !== null && trim($comment) !== '') {
            $payload['comment'] = trim($comment);
        }

        return $payload;
    }

    /**
     * Проверяет код тарифа.
     *
     * @throws InvalidArgumentException Если код тарифа не положительный.
     */
    private function validateTariff(int $tariffCode): void
    {
        if ($tariffCode <= 0) {
            throw new InvalidArgumentException(
                'Необходимо указать корректный код тарифа СДЭК.',
            );
        }
    }

    /**
     * Проверяет контактные данные отправителя или получателя.
     *
     * @param array<string, mixed> $contact Контактные данные.
     * @throws InvalidArgumentException Если обязательные данные некорректны.
     */
    private function validateContact(
        array $contact,
        string $role,
        bool $requireCompany = false,
    ): void {
        if (!isset($contact['name']) || !is_string($contact['name']) || trim($contact['name']) === '') {
            throw new InvalidArgumentException(
                "Необходимо указать корректное имя {$role}.",
            );
        }

        if (
            $requireCompany && (
                !isset($contact['company'])
                || !is_string($contact['company'])
                || trim($contact['company']) === ''
            )
        ) {
            throw new InvalidArgumentException(
                "Необходимо указать корректное название компании {$role}.",
            );
        }

        if (!isset($contact['phones']) || !is_array($contact['phones']) || $contact['phones'] === []) {
            throw new InvalidArgumentException(
                "Необходимо указать телефон {$role}.",
            );
        }

        foreach ($contact['phones'] as $phone) {
            if (
                !is_array($phone)
                || !isset($phone['number'])
                || !is_string($phone['number'])
                || trim($phone['number']) === ''
            ) {
                throw new InvalidArgumentException(
                    "Некорректный телефон {$role}.",
                );
            }
        }

        if (isset($contact['email']) && $contact['email'] !== '') {
            if (!is_string($contact['email'])) {
                throw new InvalidArgumentException(
                    "Некорректный адрес электронной почты {$role}.",
                );
            }
        }
    }

    /**
     * Приводит контактные данные к формату API СДЭК.
     *
     * @param array<string, mixed> $contact Проверенные контактные данные.
     * @return array<string, mixed> Контакт в формате API.
     */
    private function normalizeContact(
        array $contact,
        bool $includeCompany = false,
    ): array {
        $result = [
            'name' => trim($contact['name']),
            'phones' => [],
        ];

        if ($includeCompany) {
            $result['company'] = trim($contact['company']);
        }

        foreach ($contact['phones'] as $phone) {
            $result['phones'][] = [
                'number' => trim($phone['number']),
            ];
        }

        if (isset($contact['email']) && trim($contact['email']) !== '') {
            $result['email'] = trim($contact['email']);
        }

        return $result;
    }

    /**
     * Проверяет способ отправления или получения.
     *
     * Для каждого направления должен быть указан ровно один вариант:
     * адрес с кодом города либо код пункта СДЭК.
     *
     * @param array<string, mixed>|null $location Адресная доставка.
     * @throws InvalidArgumentException Если способ доставки или его данные некорректны.
     */
    private function validateLocation(
        ?array $location,
        ?string $point,
        string $role,
    ): void {
        $hasLocation = $location !== null && $location !== [];
        $hasPoint = $point !== null && trim($point) !== '';

        if ($hasLocation === $hasPoint) {
            throw new InvalidArgumentException(
                "Укажите только один вариант {$role}: адрес или ПВЗ СДЭК.",
            );
        }

        if (!$hasLocation) {
            return;
        }

        if (!$this->isPositiveInteger($location['code'] ?? null)) {
            throw new InvalidArgumentException(
                "Для {$role} необходимо указать корректный целочисленный код города СДЭК.",
            );
        }

        if (!isset($location['address']) || !is_string($location['address']) || trim($location['address']) === '') {
            throw new InvalidArgumentException(
                "Для {$role} необходимо указать полный адрес.",
            );
        }
    }

    /**
     * Приводит адресную доставку к формату API СДЭК.
     *
     * @param array<string, mixed> $location Проверенный адрес.
     * @return array{code: int, address: string} Адрес в формате API.
     */
    private function normalizeLocation(array $location): array
    {
        return [
            'code' => (int) $location['code'],
            'address' => trim($location['address']),
        ];
    }

    /**
     * Проверяет список грузовых мест.
     *
     * Вес указывается в граммах, размеры — в сантиметрах.
     * Комментарий обязателен согласно требованиям API СДЭК.
     *
     * @param array<mixed> $packages Грузовые места.
     * @throws InvalidArgumentException Если список или одно из грузовых мест некорректны.
     */
    private function validatePackages(array $packages): void
    {
        if ($packages === [] || !array_is_list($packages)) {
            throw new InvalidArgumentException(
                'Необходимо указать список упаковок с последовательными индексами.',
            );
        }

        foreach ($packages as $index => $package) {
            $packageNumber = $index + 1;

            if (!is_array($package)) {
                throw new InvalidArgumentException(
                    "Некорректные данные упаковки №{$packageNumber}.",
                );
            }

            $requiredFields = [
                'number',
                'weight',
                'length',
                'width',
                'height',
                'comment',
            ];

            foreach ($requiredFields as $field) {
                if (!array_key_exists($field, $package)) {
                    throw new InvalidArgumentException(
                        "В упаковке №{$packageNumber} отсутствует обязательное поле {$field}.",
                    );
                }
            }

            if (!is_string($package['number']) || trim($package['number']) === '') {
                throw new InvalidArgumentException(
                    "Необходимо указать корректный номер упаковки №{$packageNumber}.",
                );
            }

            if (!is_string($package['comment']) || trim($package['comment']) === '') {
                throw new InvalidArgumentException(
                    "Необходимо указать корректный комментарий упаковки №{$packageNumber}.",
                );
            }

            foreach (['weight', 'length', 'width', 'height'] as $field) {
                if (!$this->isPositiveInteger($package[$field])) {
                    throw new InvalidArgumentException(
                        "Поле {$field} в упаковке №{$packageNumber} должно быть положительным целым числом.",
                    );
                }
            }
        }
    }

    /**
     * Приводит грузовые места к формату API СДЭК.
     *
     * @param array<int, array<string, mixed>> $packages Проверенные грузовые места.
     * @return array<int, array{number: string, weight: int, length: int, width: int, height: int, comment: string}>
     */
    private function normalizePackages(array $packages): array
    {
        $result = [];

        foreach ($packages as $package) {
            $result[] = [
                'number' => trim($package['number']),
                'weight' => (int) $package['weight'],
                'length' => (int) $package['length'],
                'width' => (int) $package['width'],
                'height' => (int) $package['height'],
                'comment' => trim($package['comment']),
            ];
        }

        return $result;
    }

    /**
     * Получает информацию об отправлении СДЭК по UUID.
     *
     * @return array<string, mixed> Ответ API с данными отправления.
     * @throws InvalidArgumentException Если UUID имеет некорректный формат.
     */
    public function get(string $uuid): array
    {
        $uuid = $this->validateUuid($uuid);

        return $this->client->get('orders/' . rawurlencode($uuid));
    }

    /**
     * Отправляет запрос на отмену отправления СДЭК.
     *
     * Фактический статус отмены необходимо проверить последующей синхронизацией.
     *
     * @return array<string, mixed> Ответ API СДЭК.
     * @throws InvalidArgumentException Если UUID имеет некорректный формат.
     */
    public function cancel(string $uuid): array
    {
        $uuid = $this->validateUuid($uuid);

        return $this->client->delete('orders/' . rawurlencode($uuid));
    }

    /**
     * Проверяет и нормализует UUID отправления.
     *
     * @throws InvalidArgumentException Если UUID не соответствует стандартному формату.
     */
    private function validateUuid(string $uuid): string
    {
        $uuid = trim($uuid);

        if (!preg_match('/\A[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}\z/i', $uuid)) {
            throw new InvalidArgumentException(
                'Необходимо указать корректный UUID отправления СДЭК.',
            );
        }

        return $uuid;
    }

    /**
     * Преобразует историю статусов СДЭК во внутренний статус отправления.
     *
     * Некорректные элементы истории и даты пропускаются, чтобы единичные
     * повреждённые данные ответа не прерывали синхронизацию отправления.
     *
     * @param array<string, mixed> $order Ответ API с информацией об отправлении.
     * @return array{
     *     status: string|null,
     *     shipped_at: Carbon|null,
     *     delivered_at: Carbon|null,
     *     tracking_number: string|null,
     *     statuses: array<int, array<string, mixed>>
     * }
     */
    public function getStatusSummary(array $order): array
    {
        $rawStatuses = $order['statuses'] ?? [];
        $statuses = [];

        if (is_array($rawStatuses)) {
            foreach ($rawStatuses as $event) {
                if (is_array($event)) {
                    $statuses[] = $event;
                }
            }
        }

        // Сортируем события от старых к новым; даты с некорректным форматом идут первыми.
        usort($statuses, function (array $first, array $second): int {
            $firstDate = $this->parseDateTime($first['date_time'] ?? null)?->getTimestamp() ?? 0;
            $secondDate = $this->parseDateTime($second['date_time'] ?? null)?->getTimestamp() ?? 0;

            return $firstDate <=> $secondDate;
        });

        // Статусы оформления и подготовки отправления.
        $preparingStatuses = [
            'CREATED',
            'ACCEPTED',
            'RECEIVED_AT_SHIPMENT_WAREHOUSE',
            'READY_FOR_SHIPMENT_IN_SENDER_CITY',
            'READY_TO_SHIP_AT_SENDING_OFFICE',
            'RETURNED_TO_SENDER_WAREHOUSE',
        ];

        // Статусы движения отправления.
        $inTransitStatuses = [
            'PASSED_TO_CARRIER_AT_SENDING_OFFICE',
            'TAKEN_BY_TRANSPORTER_FROM_SENDER_CITY',
            'SEND_TO_TRANSIT_OFFICE',
            'SENT_TO_TRANSIT_CITY',
            'MET_AT_TRANSIT_OFFICE',
            'ACCEPTED_TO_OFFICE_TRANSIT_WAREHOUSE',
            'ACCEPTED_IN_TRANSIT_CITY',
            'ACCEPTED_AT_TRANSIT_WAREHOUSE',
            'ACCEPTED_AT_TRANSIT_WAREHOUS',
            'ENTERED_TO_OFFICE_TRANSIT_WAREHOUSE',
            'READY_TO_SHIP_IN_TRANSIT_OFFICE',
            'PASSED_TO_CARRIER_AT_TRANSIT_OFFICE',
            'TAKEN_BY_TRANSPORTER_FROM_TRANSIT_CITY',
            'RETURNED_TO_TRANSIT_WAREHOUSE',
            'SEND_TO_SENDING_OFFICE',
            'MET_AT_SENDING_OFFICE',
            'SEND_TO_RECIPIENT_OFFICE',
            'SENT_TO_RECIPIENT_CITY',
            'MET_AT_RECIPIENT_OFFICE',
            'ACCEPTED_IN_RECIPIENT_CITY',
            'ACCEPTED_AT_DELIVERY_WAREHOUSE',
            'ACCEPTED_AT_WAREHOUSE_ON_DEMAND',
            'ENTERED_TO_DELIVERY_WAREHOUSE',
            'ENTERED_TO_WAREHOUSE_ON_DEMAND',
            'RETURNED_TO_DELIVERY_WAREHOUSE',
            'RETURNED_TO_RECIPIENT_CITY_WAREHOUSE',
            'ISSUED_FOR_DELIVERY',
            'TAKEN_BY_COURIER',
            'IN_CUSTOMS_INTERNATIONAL',
            'IN_CUSTOMS_LOCAL',
            'CUSTOMS_COMPLETE',
            'SHIPPED_TO_DESTINATION',
            'PASSED_TO_TRANSIT_CARRIER',
            'POSTOMAT_POSTED',
            'POSTOMAT_SEIZED',
            'READY_TO_SHIP_AT_SENDING_OFFICE',
        ];

        // События фактической передачи отправления перевозчику.
        $shippedStatuses = [
            'PASSED_TO_CARRIER_AT_SENDING_OFFICE',
            'TAKEN_BY_TRANSPORTER_FROM_SENDER_CITY',
            'SEND_TO_TRANSIT_OFFICE',
            'SENT_TO_TRANSIT_CITY',
            'PASSED_TO_CARRIER_AT_TRANSIT_OFFICE',
            'TAKEN_BY_TRANSPORTER_FROM_TRANSIT_CITY',
            'SEND_TO_SENDING_OFFICE',
            'SEND_TO_RECIPIENT_OFFICE',
            'SENT_TO_RECIPIENT_CITY',
            'SHIPPED_TO_DESTINATION',
            'PASSED_TO_TRANSIT_CARRIER',
        ];

        $deliveredStatuses = [
            'DELIVERED',
            'POSTOMAT_RECEIVED',
        ];

        // Определяем последний известный внутренний статус.
        $status = null;

        foreach (array_reverse($statuses) as $event) {
            $code = $event['code'] ?? null;

            if (!is_string($code)) {
                continue;
            }

            if (in_array($code, $deliveredStatuses, true)) {
                $status = 'delivered';
                break;
            }

            if ($code === 'RETURNED') {
                $status = 'returned';
                break;
            }

            if (in_array($code, $inTransitStatuses, true)) {
                $status = 'in_transit';
                break;
            }

            if (in_array($code, $preparingStatuses, true)) {
                $status = 'preparing';
                break;
            }
        }

        // Определяем дату первой передачи отправления перевозчику.
        $shippedAt = null;

        foreach ($statuses as $event) {
            $code = $event['code'] ?? null;

            if (!is_string($code) || !in_array($code, $shippedStatuses, true)) {
                continue;
            }

            $shippedAt = $this->parseDateTime($event['date_time'] ?? null);

            if ($shippedAt !== null) {
                break;
            }
        }

        // Определяем дату последнего события доставки.
        $deliveredAt = null;

        foreach (array_reverse($statuses) as $event) {
            $code = $event['code'] ?? null;

            if (!is_string($code) || !in_array($code, $deliveredStatuses, true)) {
                continue;
            }

            $deliveredAt = $this->parseDateTime($event['date_time'] ?? null);

            if ($deliveredAt !== null) {
                break;
            }
        }

        $entity = is_array($order['entity'] ?? null) ? $order['entity'] : [];
        $trackingNumber = $order['cdek_number'] ?? $entity['cdek_number'] ?? null;

        return [
            'status' => $status,
            'shipped_at' => $shippedAt,
            'delivered_at' => $deliveredAt,
            'tracking_number' => is_string($trackingNumber) && $trackingNumber !== ''
                ? $trackingNumber
                : null,
            'statuses' => $statuses,
        ];
    }

    /**
     * Проверяет положительное целое число или строку из цифр.
     *
     * Строки с ведущими нулями допускаются, дробные значения и bool — нет.
     */
    private function isPositiveInteger(mixed $value): bool
    {
        if (is_int($value)) {
            return $value > 0;
        }

        if (!is_string($value) || preg_match('/\A[0-9]+\z/', $value) !== 1) {
            return false;
        }

        $normalized = ltrim($value, '0');

        if ($normalized === '') {
            return false;
        }

        $validated = filter_var($normalized, FILTER_VALIDATE_INT);

        return $validated !== false && $validated > 0;
    }

    /**
     * Безопасно преобразует дату из ответа СДЭК в Carbon.
     *
     * @param mixed $value Значение даты из ответа API.
     * @return Carbon|null Дата или null, если значение отсутствует либо некорректно.
     */
    private function parseDateTime(mixed $value): ?Carbon
    {
        if (!is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}