<?php
namespace App\Traits;

use Illuminate\Support\Str;

/**
 * Установить уникальный символьный код у модели
 */
trait SetCodeTrait
{
    public array $titleFields = ['title_ru', 'name_ru'];

    public function setCodeAttribute($value)
    {
        foreach ($this->titleFields as $field) {
            if (isset($this->attributes[$field]) || request()->has($field)) {
                $title = isset($this->attributes[$field]) ? $this->attributes[$field] : request()->input($field);
                break;
            }
        }

        $code = match (true) {
            $value != null => $value,
            isset($this->attributes['code']) => $this->attributes['code'],
            default => Str::slug(html_entity_decode($title ?? ''))
        };

        $issetCode = $this::where('code', $code)->where('id', '!=', $this->id)->first(['id']);

        if ($issetCode) {
            $code .= "-" . $this::where('code', 'LIKE', $code . '%')->count();
        }

        return $this->attributes['code'] = $code;
    }
}
