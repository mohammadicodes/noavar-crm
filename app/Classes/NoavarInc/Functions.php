<?php
namespace NoavarInc;

class Functions
{
    private static $instance;

    public static function getInstance()
    {
        if (!self::$instance) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function __construct()
    {

    }

    public function remove_array_from_original($removing_array, $original_array)
    {
        // https://stackoverflow.com/a/7225113
        foreach ($removing_array as $key => $value)
            if (($key = array_search($value, $original_array)) !== false)
                unset($original_array[$key]);

        return $original_array;
    }

}