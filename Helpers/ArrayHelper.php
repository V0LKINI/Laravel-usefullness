<?php

namespace App\Helpers;

class ArrayHelper
{
    /**
     * Сортирует массивы по неограничееному количеству переданных ключей
     *
     * @return mixed|null
     */
    public static function arrayOrderBy()
    {
        $args = func_get_args();
        $data = array_shift($args);
        foreach ($args as $n => $field) {
            if (is_string($field)) {
                $tmp = array();
                foreach ($data as $key => $row)
                    $tmp[$key] = $row[$field];
                $args[$n] = $tmp;
            }
        }
        $args[] = &$data;
        call_user_func_array('array_multisort', $args);
        return array_pop($args);
    }

    /**
     * Удаляет из массива повторящиеся элементы по переданному ключу
     *
     * @param $array
     * @param $key
     * @return array
     */
    public static function arrayUniqueKey($array, $key) {
        $tmp = $key_array = array();
        $i = 0;

        foreach($array as $val) {
            if (!in_array($val[$key], $key_array)) {
                $key_array[$i] = $val[$key];
                $tmp[$i] = $val;
            }
            $i++;
        }
        return $tmp;
    }

}