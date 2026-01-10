<?php

namespace App\Services;

use App\Models\Folder;
use App\Models\Media;
use App\Models\Sketch;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Сервис для управления медиафайлами чертежей
 * 
 * Организация файлов:
 * - Чертежи/{Client Name}/ - папка клиента
 * - Если нет клиента - Чертежи/Общие/
 * - Файлы сохраняются с привязкой к sketch_id
 */
class SketchMediaService
{
    /**
     * Название корневой папки для чертежей
     */
    const SKETCHES_ROOT_FOLDER = 'Чертежи';

    /**
     * Название папки для общих чертежей (без клиента)
     */
    const COMMON_FOLDER = 'Общие';

    /**
     * Получить или создать папку для чертежей клиента
     * 
     * @param int|null $clientId ID клиента
     * @param string|null $clientName Название клиента (если есть)
     * @param int|null $userId ID пользователя
     * @return Folder
     */
    public function getOrCreateClientFolder(?int $clientId, ?string $clientName = null, ?int $userId = null): Folder
    {
        // Получаем или создаем корневую папку "Чертежи"
        $rootFolder = $this->getOrCreateRootFolder($userId);

        // Если нет клиента, возвращаем папку "Общие"
        if (!$clientId) {
            return $this->getOrCreateCommonFolder($rootFolder, $userId);
        }

        // Если название клиента не передано, получаем из БД
        if (!$clientName) {
            $client = \App\Models\Client::find($clientId);
            $clientName = $client ? $client->name : "Клиент #{$clientId}";
        }

        // Очищаем название клиента для использования в пути
        $folderName = $this->sanitizeFolderName($clientName);

        // Ищем существующую папку клиента
        $clientFolderQuery = Folder::withoutUserScope()
            ->where('name', $folderName)
            ->where('parent_id', $rootFolder->id);
        
        if ($userId) {
            $clientFolderQuery->where('user_id', $userId);
        } else {
            $clientFolderQuery->whereNull('user_id');
        }
        
        $clientFolder = $clientFolderQuery->first();

        if ($clientFolder) {
            return $clientFolder;
        }

        // Создаем новую папку клиента
        $clientFolder = Folder::create([
            'name' => $folderName,
            'slug' => Str::slug($folderName) . '-' . uniqid(),
            'src' => 'folder',
            'parent_id' => $rootFolder->id,
            'position' => 0,
            'user_id' => $userId,
            'protected' => false,
            'is_trash' => false,
        ]);

        return $clientFolder;
    }

    /**
     * Получить или создать корневую папку "Чертежи"
     * 
     * @param int|null $userId ID пользователя
     * @return Folder
     */
    protected function getOrCreateRootFolder(?int $userId = null): Folder
    {
        // Ищем существующую корневую папку "Чертежи"
        // Для каждого пользователя своя корневая папка
        $rootFolder = Folder::withoutUserScope()
            ->where('name', self::SKETCHES_ROOT_FOLDER)
            ->whereNull('parent_id')
            ->where(function($q) use ($userId) {
                if ($userId) {
                    $q->where('user_id', $userId);
                } else {
                    $q->whereNull('user_id');
                }
            })
            ->first();

        if ($rootFolder) {
            return $rootFolder;
        }

        // Создаем новую корневую папку
        $rootFolder = Folder::create([
            'name' => self::SKETCHES_ROOT_FOLDER,
            'slug' => 'sketches-' . ($userId ?? 'common') . '-' . uniqid(),
            'src' => 'folder',
            'parent_id' => null,
            'position' => 0,
            'user_id' => $userId,
            'protected' => false,
            'is_trash' => false,
        ]);

        return $rootFolder;
    }

    /**
     * Получить или создать папку "Общие" для чертежей без клиента
     * 
     * @param Folder $parentFolder Родительская папка
     * @param int|null $userId ID пользователя
     * @return Folder
     */
    protected function getOrCreateCommonFolder(Folder $parentFolder, ?int $userId = null): Folder
    {
        // Ищем существующую папку "Общие"
        $commonFolder = Folder::withoutUserScope()
            ->where('name', self::COMMON_FOLDER)
            ->where('parent_id', $parentFolder->id)
            ->where(function($q) use ($userId) {
                if ($userId) {
                    $q->where('user_id', $userId);
                } else {
                    $q->whereNull('user_id');
                }
            })
            ->first();

        if ($commonFolder) {
            return $commonFolder;
        }

        // Создаем новую папку "Общие"
        $commonFolder = Folder::create([
            'name' => self::COMMON_FOLDER,
            'slug' => 'common-sketches-' . ($userId ?? 'common') . '-' . uniqid(),
            'src' => 'folder',
            'parent_id' => $parentFolder->id,
            'position' => 0,
            'user_id' => $userId,
            'protected' => false,
            'is_trash' => false,
        ]);

        return $commonFolder;
    }

    /**
     * Сохранить изображение чертежа (SVG в base64)
     * 
     * @param Sketch $sketch Чертеж
     * @param string $base64Image Base64 изображение (SVG)
     * @param string|null $originalName Оригинальное имя файла
     * @return Media
     */
    public function saveSketchImage(Sketch $sketch, string $base64Image, ?string $originalName = null): Media
    {
        // Получаем папку для чертежа
        $folder = $this->getOrCreateClientFolder(
            $sketch->client_id,
            $sketch->client?->name,
            $sketch->user_id
        );

        // Декодируем base64
        $imageData = base64_decode($base64Image);
        
        if ($imageData === false) {
            throw new \InvalidArgumentException('Некорректные данные base64');
        }

        // Определяем расширение и имя файла
        $extension = 'svg';
        $fileName = ($sketch->calc_id ?: 'sketch_' . $sketch->id) . '_' . time() . '.' . $extension;
        
        if (!$originalName) {
            $originalName = $fileName;
        }

        // Получаем путь папки для сохранения
        $folderPath = $this->getFolderPath($folder);
        $uploadPath = 'upload/' . $folderPath;

        // Создаем директорию если не существует
        $fullPath = public_path($uploadPath);
        if (!file_exists($fullPath)) {
            mkdir($fullPath, 0755, true);
        }

        // Сохраняем файл
        $filePath = $fullPath . '/' . $fileName;
        file_put_contents($filePath, $imageData);

        // Получаем размер файла
        $fileSize = filesize($filePath);

        // Для SVG можем попробовать определить размеры (если есть в атрибутах)
        $width = null;
        $height = null;
        
        // Парсим SVG для получения размеров
        if (preg_match('/width=["\']([^"\']+)["\']/', $imageData, $widthMatches)) {
            $widthStr = $widthMatches[1];
            if (is_numeric($widthStr)) {
                $width = (int) $widthStr;
            }
        }
        
        if (preg_match('/height=["\']([^"\']+)["\']/', $imageData, $heightMatches)) {
            $heightStr = $heightMatches[1];
            if (is_numeric($heightStr)) {
                $height = (int) $heightStr;
            }
        }

        // Сохраняем в БД
        $media = Media::create([
            'name' => $fileName,
            'original_name' => $originalName,
            'extension' => $extension,
            'disk' => $uploadPath,
            'width' => $width,
            'height' => $height,
            'type' => 'photo', // SVG считается фото
            'size' => $fileSize,
            'folder_id' => $folder->id,
            'user_id' => $sketch->user_id,
            'sketch_id' => $sketch->id,
            'temporary' => false,
            'metadata' => json_encode([
                'path' => $uploadPath . '/' . $fileName,
                'mime_type' => 'image/svg+xml',
                'calc_id' => $sketch->calc_id,
            ])
        ]);

        return $media;
    }

    /**
     * Получить физический путь к папке из иерархии
     * 
     * @param Folder $folder Папка
     * @return string Путь (например: "Чертежи/Иванов Иван")
     */
    protected function getFolderPath(Folder $folder): string
    {
        $path = [$folder->name];
        $parent = $folder->parent;

        while ($parent) {
            array_unshift($path, $parent->name);
            $parent = $parent->parent;
        }

        return implode('/', $path);
    }

    /**
     * Очистить название для использования в пути файловой системы
     * 
     * @param string $name Название
     * @return string Очищенное название
     */
    protected function sanitizeFolderName(string $name): string
    {
        // Удаляем недопустимые символы для файловой системы
        $name = preg_replace('/[<>:"|?*\\\\\/]/', '_', $name);
        
        // Удаляем начальные и конечные точки и пробелы
        $name = trim($name, '. ');
        
        // Ограничиваем длину
        if (mb_strlen($name) > 100) {
            $name = mb_substr($name, 0, 100);
        }
        
        // Если название пустое, используем дефолтное
        if (empty($name)) {
            $name = 'Без названия';
        }
        
        return $name;
    }

    /**
     * Удалить все медиафайлы чертежа
     * 
     * @param Sketch $sketch Чертеж
     * @return bool
     */
    public function deleteSketchMedia(Sketch $sketch): bool
    {
        $mediaFiles = Media::where('sketch_id', $sketch->id)->get();
        
        foreach ($mediaFiles as $media) {
            // Удаляем физический файл
            $filePath = $media->fullPath;
            if (file_exists($filePath)) {
                @unlink($filePath);
            }
            
            // Удаляем запись из БД
            $media->delete();
        }
        
        return true;
    }
}

