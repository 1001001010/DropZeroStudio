<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Models\Skin;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

/**
 * Управляет созданием и обновлением скинов.
 *
 * Отвечает за сохранение моделей и изображений предпросмотра,
 * обновление записей в базе данных и очистку файлов хранилища.
 */
class SkinService
{
    /**
     * Создаёт новый скин и сохраняет связанные с ним файлы.
     *
     * @param array<string, mixed> $data Валидированные данные скина.
     *
     * @return Skin Созданный скин.
     *
     * @throws RuntimeException Если не удалось сохранить файл.
     * @throws Throwable Если создание скина завершилось ошибкой.
     */
    public function create(array $data): Skin
    {
        $modelPath = null;
        $previewImage = null;

        try {
            return DB::transaction(function () use ($data, &$modelPath, &$previewImage, ): Skin {
                $modelPath = $this->storeFile(
                    $data['model_path'],
                    'skins/models',
                );

                $previewImage = $this->storeFile(
                    $data['preview_image'],
                    'skins/previews',
                );

                return Skin::create([
                    'name' => $data['name'],
                    'slug' => $data['slug'],
                    'description' => $data['description'] ?? null,
                    'model_path' => $modelPath,
                    'primary_color' => $data['primary_color'],
                    'secondary_color' => $data['secondary_color'],
                    'accent_color' => $data['accent_color'],
                    'preview_image' => $previewImage,
                    'is_active' => $data['is_active'],
                ]);
            });
        } catch (Throwable $exception) {
            // Транзакция БД не удаляет физические файлы.
            // Поэтому очищаем хранилище вручную.
            $this->deleteFile($modelPath);
            $this->deleteFile($previewImage);

            throw $exception;
        }
    }

    /**
     * Обновляет данные скина и при необходимости заменяет его файлы.
     *
     * @param Skin $skin Обновляемый скин.
     * @param array<string, mixed> $data Валидированные данные скина.
     *
     * @return Skin Обновлённый скин.
     *
     * @throws RuntimeException Если не удалось сохранить файл.
     * @throws Throwable Если обновление скина завершилось ошибкой.
     */
    public function update(Skin $skin, array $data): Skin
    {
        $oldModelPath = $skin->model_path;
        $oldPreviewImage = $skin->preview_image;

        $newModelPath = null;
        $newPreviewImage = null;

        try {
            // Сохраняем новую 3D-модель, если она была передана.
            if (($data['model_path'] ?? null) instanceof UploadedFile) {
                $newModelPath = $this->storeFile(
                    $data['model_path'],
                    'skins/models',
                );

                $data['model_path'] = $newModelPath;
            } else {
                unset($data['model_path']);
            }

            // Сохраняем новое изображение предпросмотра, если оно передано.
            if (($data['preview_image'] ?? null) instanceof UploadedFile) {
                $newPreviewImage = $this->storeFile(
                    $data['preview_image'],
                    'skins/previews',
                );

                $data['preview_image'] = $newPreviewImage;
            } else {
                unset($data['preview_image']);
            }

            // Обновляем запись только после успешного сохранения новых файлов.
            DB::transaction(function () use ($skin, $data): void {
                $skin->update($data);
            });
        } catch (Throwable $exception) {
            // При ошибке удаляем только новые файлы.
            // Старые файлы продолжают использоваться скином.
            $this->deleteFile($newModelPath);
            $this->deleteFile($newPreviewImage);

            throw $exception;
        }

        // Старые файлы удаляем только после успешного обновления записи.
        if ($newModelPath !== null) {
            $this->deleteFile($oldModelPath);
        }

        if ($newPreviewImage !== null) {
            $this->deleteFile($oldPreviewImage);
        }

        return $skin->refresh();
    }

    /**
     * Сохраняет загруженный файл на публичный диск.
     *
     * @param UploadedFile $file Загруженный файл.
     * @param string $directory Директория для сохранения файла.
     *
     * @return string Относительный путь сохранённого файла.
     *
     * @throws RuntimeException Если хранилище не смогло сохранить файл.
     */
    private function storeFile(
        UploadedFile $file,
        string $directory,
    ): string {
        $path = $file->store($directory, 'public');

        if (!is_string($path)) {
            throw new RuntimeException(
                "Не удалось сохранить файл в директорию {$directory}.",
            );
        }

        return $path;
    }

    /**
     * Удаляет файл с публичного диска.
     *
     * @param string|null $path Относительный путь файла.
     *
     * @return void
     */
    private function deleteFile(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        Storage::disk('public')->delete($path);
    }
}
