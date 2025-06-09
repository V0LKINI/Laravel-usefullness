<?php

namespace App\Helpers;

class TextHelper
{
    /**
     * Перенос текста на несколько строк в админке
     *
     * @param string $text Исходный текст для переноса
     * @param int $width Максимальная длина строки (по умолчанию 100)
     * @param string $break Разделитель строк (по умолчанию "<br>")
     * @param int $maxLines Максимальное количество строк (по умолчанию 5)
     *
     * @return string Отформатированный текст с переносами строк
     */
    public static function wrapTextWithLimit($text, $width = 100, $break = "<br>", $maxLines = 5): string
    {
        $wrapped = wordwrap($text, $width, $break);
        $lines = explode($break, $wrapped);

        if (count($lines) > $maxLines) {
            $lines = array_slice($lines, 0, $maxLines);

            return implode($break, $lines) . '...';
        }

        return implode($break, $lines);
    }
}
