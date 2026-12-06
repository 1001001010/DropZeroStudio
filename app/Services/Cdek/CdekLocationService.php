<?php

declare(strict_types=1);

namespace App\Services\Cdek;

use InvalidArgumentException;

class CdekLocationService
{
    /**
     * HTTP-клиент для взаимодействия с API СДЭК.
     */
    public function __construct(
        private readonly CdekClient $client,
    ) {
    }

    /**
     * Ищет города по названию.
     *
     * @param string $city Название или часть названия города.
     * @param string|null $countryCode ISO-код страны.
     * @param int $size Максимальное количество результатов.
     * @return array<int, array<string, mixed>>
     *
     * @throws InvalidArgumentException
     */
    public function searchCities(
        string $city,
        ?string $countryCode = 'RU',
        int $size = 10,
    ): array {
        $city = trim($city);

        if ($city === '') {
            throw new InvalidArgumentException(
                'Название города не может быть пустым.',
            );
        }

        if ($size < 1 || $size > 1000) {
            throw new InvalidArgumentException(
                'Количество результатов должно быть от 1 до 1000.',
            );
        }

        $params = [
            'city' => $city,
            'size' => $size,
        ];

        if ($countryCode !== null && trim($countryCode) !== '') {
            $params['country_code'] = strtoupper(trim($countryCode));
        }

        $response = $this->client->get(
            'location/cities',
            $params,
        );

        return array_values(
            array_map(
                fn(array $city): array => $this->formatCity($city),
                array_filter($response, 'is_array'),
            ),
        );
    }

    /**
     * Получает город по коду СДЭК.
     *
     * @param int $cityCode Код города СДЭК.
     * @return array<string, mixed>|null
     *
     * @throws InvalidArgumentException
     */
    public function getCity(int $cityCode): ?array
    {
        if ($cityCode <= 0) {
            throw new InvalidArgumentException(
                'Код города должен быть положительным числом.',
            );
        }

        $response = $this->client->get(
            'location/cities',
            [
                'code' => $cityCode,
            ],
        );

        $city = collect($response)
            ->first(fn(mixed $item): bool => is_array($item));

        return $city !== null
            ? $this->formatCity($city)
            : null;
    }

    /**
     * Ищет пункты выдачи заказов в городе.
     *
     * @param int $cityCode Код города СДЭК.
     * @param string|null $type Тип пункта: PVZ, POSTAMAT или ALL.
     * @return array<int, array<string, mixed>>
     *
     * @throws InvalidArgumentException
     */
    public function searchPickupPoints(
        int $cityCode,
        ?string $type = 'ALL',
    ): array {
        if ($cityCode <= 0) {
            throw new InvalidArgumentException(
                'Код города должен быть положительным числом.',
            );
        }

        $type = $type !== null
            ? strtoupper(trim($type))
            : null;

        if (
            $type !== null
            && !in_array($type, ['ALL', 'PVZ', 'POSTAMAT'], true)
        ) {
            throw new InvalidArgumentException(
                'Тип пункта выдачи должен быть PVZ, POSTAMAT или ALL.',
            );
        }

        $params = [
            'city_code' => $cityCode,
            'size' => 1000,
            'page' => 0,
        ];

        if ($type !== null && $type !== 'ALL') {
            $params['type'] = $type;
        }

        $response = $this->client->get(
            'deliverypoints',
            $params,
        );

        return array_values(
            array_map(
                fn(array $point): array => $this->formatPickupPoint($point),
                array_filter($response, 'is_array'),
            ),
        );
    }

    /**
     * Приводит ответ API города к единому формату.
     *
     * @param array<string, mixed> $city Ответ API.
     * @return array<string, mixed>
     */
    private function formatCity(array $city): array
    {
        return [
            'code' => $city['code'] ?? null,
            'city_uuid' => $city['city_uuid'] ?? null,
            'city' => $city['city'] ?? null,
            'country_code' => $city['country_code'] ?? null,
            'country' => $city['country'] ?? null,
            'region' => $city['region'] ?? null,
            'region_code' => $city['region_code'] ?? null,
            'sub_region' => $city['sub_region'] ?? null,
            'fias_guid' => $city['fias_guid'] ?? null,
            'longitude' => $city['longitude'] ?? null,
            'latitude' => $city['latitude'] ?? null,
            'time_zone' => $city['time_zone'] ?? null,
        ];
    }

    /**
     * Приводит ответ API пункта выдачи к единому формату.
     *
     * @param array<string, mixed> $point Ответ API.
     * @return array<string, mixed>
     */
    private function formatPickupPoint(array $point): array
    {
        $location = is_array($point['location'] ?? null)
            ? $point['location']
            : [];

        $officeImages = $point['office_image_list'] ?? [];

        if (!is_array($officeImages)) {
            $officeImages = [];
        }

        $officeImageUrls = array_values(
            array_filter(
                array_map(
                    static function (mixed $image): ?string {
                        if (!is_array($image)) {
                            return null;
                        }

                        $url = $image['url'] ?? null;

                        if (!is_string($url)) {
                            return null;
                        }

                        $path = parse_url($url, PHP_URL_PATH);

                        $uuid = basename(
                            is_string($path) ? $path : '',
                        );

                        if (
                            !preg_match(
                                '/\A[a-f0-9]{8}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{4}-[a-f0-9]{12}\z/i',
                                $uuid,
                            )
                        ) {
                            return null;
                        }

                        return $uuid;
                    },
                    $officeImages,
                ),
                'is_string',
            ),
        );

        return [
            // Основная информация.
            'code' => $point['code'] ?? null,
            'uuid' => $point['uuid'] ?? null,
            'name' => $point['name'] ?? null,
            'type' => $point['type'] ?? null,
            'status' => $point['status'] ?? null,
            'owner_code' => $point['owner_code'] ?? null,

            // Адрес.
            'address' => $location['address'] ?? null,
            'address_full' => $location['address_full'] ?? null,
            'address_comment' => $point['address_comment'] ?? null,
            'city' => $location['city'] ?? null,
            'region' => $location['region'] ?? null,
            'country' => $location['country_code'] ?? null,
            'postal_code' => $location['postal_code'] ?? null,

            // Координаты.
            'latitude' => $location['latitude'] ?? null,
            'longitude' => $location['longitude'] ?? null,

            // Расположение.
            'nearest_station' => $point['nearest_station'] ?? null,
            'nearest_metro_station' => $point['nearest_metro_station'] ?? null,

            // Контакты и график.
            'work_time' => $point['work_time'] ?? null,
            'work_time_list' => $point['work_time_list'] ?? [],
            'work_time_exception_list' => $point['work_time_exception_list'] ?? [],
            'phones' => $point['phones'] ?? [],
            'email' => $point['email'] ?? null,
            'site' => $point['site'] ?? null,

            // Дополнительная информация.
            'note' => $point['note'] ?? null,
            'office_images' => array_map(
                static fn(string $uuid): string => route(
                    'cdek.office-image',
                    ['uuid' => $uuid],
                ),
                $officeImageUrls,
            ),

            // Возможности пункта выдачи.
            'take_only' => $point['take_only'] ?? false,
            'is_handout' => $point['is_handout'] ?? false,
            'is_reception' => $point['is_reception'] ?? false,
            'is_dressing_room' => $point['is_dressing_room'] ?? false,
            'have_cashless' => $point['have_cashless'] ?? false,
            'have_cash' => $point['have_cash'] ?? false,
            'have_fast_payment_system' => $point['have_fast_payment_system'] ?? false,
            'allowed_cod' => $point['allowed_cod'] ?? false,

            // Ограничения по весу.
            'weight_min' => $point['weight_min'] ?? null,
            'weight_max' => $point['weight_max'] ?? null,
        ];
    }
}