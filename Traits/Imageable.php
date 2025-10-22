<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Image;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\ImageManagerStatic;

trait Imageable
{
    /*
    |--------------------------------------------------------------------------
    | GLOBAL VARIABLES
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | FUNCTIONS
    |--------------------------------------------------------------------------
    */

    protected function setImage($attribute, $entityType, $value)
    {
        if ($value === null && $this->{$attribute}) {
            $this->deleteImage(attribute: $attribute);
        } else if (Str::startsWith($value, 'data:image')) {
            $this->saveBase64Image(attribute: $attribute, value: $value, entityType: $entityType);
        } else if (Str::startsWith($value, 'http')) {
            $this->saveRemoteImage(attribute: $attribute, value: $value, entityType: $entityType);
        } else if ($value instanceof UploadedFile) {
            $this->saveUploadedImage(attribute: $attribute, value: $value, entityType: $entityType);
        } else {
            $this->attributes[$attribute] = $value;
        }
    }

    /**
     * Удалить изображение
     *
     * @param string $attribute
     * @return void
     */
    public function deleteImage(string $attribute)
    {
        if (Storage::exists($this->{$attribute})) {
            Storage::delete($this->{$attribute});
        }

        if (Storage::exists($this->getResizedPath($this->{$attribute}))) {
            Storage::delete($this->getResizedPath($this->{$attribute}));
        }

        $this->attributes[$attribute] = null;
    }

    /**
     * Сохранить BASE64 изображение
     *
     * @param string $attribute
     * @param string $value
     * @param string $entityType
     * @return void
     */
    public function saveBase64Image(string $attribute, string $value, string $entityType)
    {
        $image = ImageManagerStatic::make($value)->orientate();

        $extension = Str::between($value, 'data:image/', ';');
        $filename = md5(time() . uniqid());

        if (!Storage::exists('public/'.$entityType)) {
            File::makeDirectory(storage_path('app/public/') . $entityType);
        }

        Storage::put('public/'. $entityType . '/' . $filename . '.' . $extension, $image->stream());

        $this->createResizedImage(image: $image, entityType: $entityType, filename: $filename);

        if ($this->{$attribute}) {
            Storage::delete($this->{$attribute});
            Storage::delete($this->getResizedPath(path: $this->{$attribute}));
        }

        $publicDestinationPath = Str::replaceFirst('public/', '', 'public/'.$entityType);

        $this->attributes[$attribute] = $publicDestinationPath . '/' . $filename . '.' . $extension;
    }

    /**
     * Сохранить изображение по ссылку
     *
     * @param string $attribute
     * @param string $value
     * @param string $entityType
     * @return void|null
     */
    public function saveRemoteImage(string $attribute, string $value, string $entityType)
    {
        $result = null;

        if ($value) {
            $originalExtension = pathinfo(parse_url($value, PHP_URL_PATH), PATHINFO_EXTENSION);
            $newFileName = md5(time() . uniqid()) . '.' . $originalExtension;

            $contents = @file_get_contents($value);

            if ($contents === false) {
                return null;
            }

            $path = $entityType . '/' . $newFileName;
            $result = Storage::put($path, $contents);

            $imageForResize = @ImageManagerStatic::make($value);
            $fileNameForResize = str_replace($originalExtension, '', $newFileName);
            $this->createResizedImage(image: $imageForResize, entityType: $entityType, filename: $fileNameForResize);

            if ($result && $this->{$attribute}) {
                $this->deleteImage(attribute: $attribute);
            }
        }

        $this->attributes[$attribute] = $result ? $path : null;
    }

    /**
     * Сохранить изображение, загруженное файлом
     *
     * @param string $attribute
     * @param UploadedFile $value
     * @param string $entityType
     * @return void
     */
    public function saveUploadedImage(string $attribute, UploadedFile $value, string $entityType)
    {
        $path = Storage::put('public/' . $entityType, $value);

        $this->attributes[$attribute] = Str::replaceFirst('public/', '', $path);
    }

    /**
     * Сгенерировать и сохранить ресайзнутую картинку
     *
     * @param $image
     * @param $entityType
     * @param $filename
     * @return void
     */
    private function createResizedImage($image, $entityType, $filename)
    {
        $folder = 'public/' . $entityType . '/resized/';

        $image->encode('webp', 100);

        if ($image->width() > 1600 || $image->height() > 1600) {
            $image->resize(1600, 1600, function ($constraint) {
                $constraint->aspectRatio();
            });
        }

        if (!Storage::exists($folder)) {
            File::makeDirectory(storage_path('app/') . $folder);
        }

        Storage::put($folder . $filename . '.webp', $image->stream());
    }


    /**
     * Получить путь ресайзнутой картинки
     *
     * @param string $path
     * @return string
     */
    public function getResizedPath(string $path): string
    {
        $originFileName = substr($path, strrpos($path, '/') + 1);
        $originalExtension = substr($originFileName, strrpos($originFileName, '.') + 1);

        $resizedFolder = str_replace($originFileName, '', $path) . 'resized/';
        $resizedName = str_replace($originalExtension, 'webp', $originFileName);

        return $resizedFolder . $resizedName;
    }

    /**
     * Функция для множественного сохранения изображения
     *
     * @param Model $entity
     * @param string $entityType
     * @param string $attribute
     * @return void
     */
    protected function updateImages(Model $entity, string $entityType, string $attribute = 'images_gallery')
    {
        $images = request()->$attribute;

        if (is_array($images)) {

            $items = [];
            $ids = [];

            foreach ($images as $img) {

                $data = [
                    'entity_type' => $entityType,
                    'path' => $img['path'],
                    'sort' => $img['sort'],
                ];

                /** @var Image $el */
                $el = Image::find($img['id'] ?? null);

                if (!$el) {
                    $items[] = new Image($data);
                } else {
                    $ids[] = $img['id'];

                    $el->entity_type = $data['entity_type'];
                    $el->path = $data['path'];
                    $el->sort = $data['sort'];

                    if ($el->isDirty()) {
                        $el->save();
                    }
                }
            }

            $deleteImages = Image::query()
                ->where('entity_id', $entity->id)
                ->where('entity_type', $entityType)
                ->whereNotIn('id', $ids)
                ->get();

            if ($deleteImages->isNotEmpty()) {
                foreach ($deleteImages as $deleteImage) {
                    Storage::delete($deleteImage->path);
                    Storage::delete($this->getResizedPath($deleteImage->path));
                    $deleteImage->delete();
                }
            }

            $entity->images()->saveMany($items);
        }

        if (!$images) {
            foreach ($entity->images as $deleteImage) {
                Storage::delete($deleteImage->path);
                Storage::delete($this->getResizedPath($deleteImage->path));
                $deleteImage->delete();
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | RELATIONS
    |--------------------------------------------------------------------------
    */

    /**
     * Отношение с таблицей images для множественных изображений
     *
     * @return HasMany
     */
    public function images(): HasMany
    {
        return $this->hasMany(Image::class, 'entity_id', 'id')
            ->where('entity_type', $this->getTable())
            ->orderBy('sort');
    }

    /**
     * Отношение с таблицей images для множественных изображений (дополнительно, если есть слайдер)
     *
     * @return HasMany
     */
    public function sliderImages(): HasMany
    {
        return $this->hasMany(Image::class, 'entity_id', 'id')
            ->where('entity_type', $this->getTable().'_slider')
            ->orderBy('sort');
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPES
    |--------------------------------------------------------------------------
    */

    /*
    |--------------------------------------------------------------------------
    | ACCESSORS
    |--------------------------------------------------------------------------
    */

    public function getImageResizedAttribute()
    {
        return $this->getResizedPath(path: $this->image);
    }

    public function getImagePreviewResizedAttribute()
    {
        return $this->getResizedPath(path: $this->image_preview);
    }

    /**
     * Получить информацию о картинках в виде массива
     *
     * @return array
     */
    public function getImagesArrayAttribute(): array
    {
        $response = [];

        foreach ($this->images as $image) {
            $response[] = [
                'id' => $image->id,
                'path' => Storage::url($image->path),
                'sort' => $image->sort,
            ];
        }

        return $response;
    }

    /**
     * Получить информацию о картинках (слайдера) в виде массива
     *
     * @return array
     */
    public function getSliderImagesArrayAttribute(): array
    {
        $response = [];

        foreach ($this->sliderImages as $image) {
            $response[] = [
                'id' => $image->id,
                'path' => Storage::url($image->path),
                'sort' => $image->sort,
            ];
        }

        return $response;
    }

    /*
    |--------------------------------------------------------------------------
    | MUTATORS
    |--------------------------------------------------------------------------
    */

    /**
     * Обработать пришедшую картинку и сохранить её (или удалить, если пусто)
     *
     * @param $value
     * @return void
     */
    public function setImageAttribute($value)
    {
        $this->setImage('image', $this->getTable(), $value);
    }

    /**
     * Обработать пришедшую картинку анонса и сохранить её (или удалить, если пусто)
     *
     * @param $value
     * @return void
     */
    public function setPreviewImageAttribute($value)
    {
        $this->setImage('preview_image', $this->getTable(), $value);
    }

    /**
     * Обработать пришедшую множественную картинку и сохранить её (или удалить, если пусто)
     *
     * @param $value
     * @return void
     */
    public function setPathAttribute($value)
    {
        $this->setImage('path', $this->folder, $value);
    }
}
