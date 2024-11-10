<?php

namespace App\Traits;

/**
 * Получать языковые атрибуты модели в упрощённом виде
 */
trait LocaleTrait
{
    public function getAttribute($attribute)
    {
        if (isset($this->attributes[$attribute])) {
            return $this->attributes[$attribute];
        }

        if (isset($this->attributes[$attribute.'_'.app()->getLocale()])) {
            return $this->attributes[$attribute.'_'.app()->getLocale()];
        }
    }
}
