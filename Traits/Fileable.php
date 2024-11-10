<?php

namespace App\Traits;

use App\Models\File;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * Трейт для работы с файлами модели
 */
trait Fileable
{
    /**
     * При полном удалении сущности удаляем все её файлы
     *
     * @return void
     */
    public static function bootFileable()
    {
        static::forceDeleting(function ($model) {
            foreach ($model->files as $file) {
                Storage::disk('public')->delete($file->path);
                $file->delete();
            }
        });
    }

    /**
     * Устанавливаем отношение с таблицей files
     *
     * @return HasMany
     */
    public function files()
    {
        return $this->hasMany(File::class, 'entity_id', 'id')->where('entity_type', $this->getTable());
    }

    /**
     * Сохраняем файлы сущности
     *
     * @param array $files
     * @return void
     */
    public function saveFiles(array $files): void
    {
        foreach ($files as $file) {
            $path = $file->store($this->getTable(), 'public');

            File::create([
                'entity_id' => $this->id,
                'entity_type' => $this->getTable(),
                'path' => $path,
                'name' => $file->getClientOriginalName(),
            ]);
        }
    }

    /**
     * Удаляет файлы, которые не указаны в массиве, из хранилища для текущей сущности.
     *
     * @param array $files
     * @return void
     */
    public function removeUnreferencedFiles(array $files): void
    {
        $existingFiles = File::where('entity_id', $this->id)
            ->where('entity_type', $this->getTable())
            ->get()
            ->keyBy('path');

        foreach ($existingFiles as $file) {
            $url = url('/storage/' . $file->path);

            if (!in_array($url, $files)) {
                Storage::disk('public')->delete($file->path);
                $file->delete();
            }
        }
    }

    /**
     * Метод копирует файлы из существующей сущности
     *
     * @param array $files
     *
     * @return void
     */
    public function copyFiles(array $files): void
    {
        foreach ($files as $key => $file) {
            $files[$key] = str_replace(url('/storage/') . '/', '', $file);
        }

        $existingFiles = File::whereIn('path', $files)->get()->keyBy('path');

        foreach ($existingFiles as $existingFile) {
            File::create([
                'entity_id'   => $this->id,
                'entity_type' => $this->getTable(),
                'path'        => $existingFile->path,
                'name'        => $existingFile->name,
            ]);
        }
    }
}
