<?php
namespace NoavarInc;

class Logger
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

    public function Con($q){
        $fp = fopen('console.log','a+');
        fwrite($fp,PHP_EOL);
    
        if(is_array($q))
            fwrite($fp,print_r($q,true));
        else
            fwrite($fp,$q);
        fclose($fp);
    }
    
    
}