<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\OrderShipment;
use App\Services\Cdek\CdekShipmentService;

use Carbon\Carbon;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Log;

use Throwable;

class SyncCdekShipments extends Command
{
    protected $signature = 'cdek:sync-shipments';

    protected $description = 'Синхронизация статусов отправлений СДЭК';

    /**
     * Получает отправления СДЭК, требующие синхронизации,
     * и обновляет их данные из API перевозчика.
     *
     * @param CdekShipmentService $shipmentService Сервис взаимодействия с API СДЭК.
     *
     * @return int Код завершения Artisan-команды.
     */
    public function handle(CdekShipmentService $shipmentService): int
    {
        $shipments = $this->getShipmentsToSync();

        if ($shipments->isEmpty()) {
            $this->warn('Отправления для синхронизации не найдены.');

            return self::SUCCESS;
        }

        $this->info("Найдено отправлений: {$shipments->count()}");

        foreach ($shipments as $shipment) {
            try {
                $this->syncShipment($shipment, $shipmentService);

                $this->info("Отправление #{$shipment->id}: синхронизировано.");
            } catch (Throwable $exception) {
                Log::error('Ошибка синхронизации отправления СДЭК.', [
                    'shipment_id' => $shipment->id,
                    'provider_order_id' => $shipment->provider_order_id,
                    'error' => $exception->getMessage(),
                ]);

                $this->error(
                    "Отправление #{$shipment->id}: {$exception->getMessage()}",
                );
            }
        }

        return self::SUCCESS;
    }

    /**
     * Получает отправления СДЭК, статусы которых необходимо обновить.
     *
     * @return Collection<int, OrderShipment> Коллекция отправлений для синхронизации.
     */
    private function getShipmentsToSync(): Collection
    {
        return OrderShipment::query()
            ->where('provider', 'cdek')
            ->whereNotNull('provider_order_id')
            ->whereIn('status', [
                'preparing',
                'in_transit',
            ])
            ->get();
    }

    /**
     * Получает актуальные данные отправления из API СДЭК
     * и сохраняет их в базе данных.
     *
     * @param OrderShipment $shipment Отправление, которое необходимо синхронизировать.
     * @param CdekShipmentService $shipmentService Сервис взаимодействия с API СДЭК.
     *
     * @return void
     *
     * @throws Throwable Если получение или сохранение данных завершилось ошибкой.
     */
    private function syncShipment(
        OrderShipment $shipment,
        CdekShipmentService $shipmentService,
    ): void {
        $response = $shipmentService->get(
            $shipment->provider_order_id,
        );

        $summary = $shipmentService->getStatusSummary($response);

        $shippingData = $shipment->shipping_data ?? [];

        $statuses = $summary['statuses'];

        $latestStatus = $statuses !== []
            ? $statuses[array_key_last($statuses)]
            : null;

        $shippingData['status_sync'] = [
            'synced_at' => now()->toIso8601String(),
            'statuses' => $statuses,
            'latest_status' => $latestStatus,
        ];

        $updates = [
            'shipping_data' => $shippingData,
        ];

        if ($summary['status'] !== null) {
            $updates['status'] = $summary['status'];
        }

        if ($summary['tracking_number']) {
            $updates['tracking_number'] = $summary['tracking_number'];
        }

        if ($summary['shipped_at']) {
            $updates['shipped_at'] = Carbon::parse(
                $summary['shipped_at'],
            );
        }

        if ($summary['delivered_at']) {
            $updates['delivered_at'] = Carbon::parse(
                $summary['delivered_at'],
            );
        }

        $shipment->update($updates);
    }
}
