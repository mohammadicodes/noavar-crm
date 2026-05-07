<?php
namespace App\Date;

use App\Date\Jdf;

class holidaysDate
{
    private static $instance;
    private $path;
    public $textFile = null;
    public $jdf = null;

    public static function getInstance()
    {
        if (!self::$instance) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function __construct()
    {
        $this->jdf = new Jdf();
        $this->path = $_SERVER['DOCUMENT_ROOT'] . '/alisol_plugins/taqvim/holidaysForAllYears/'. $this->jdf->jdate('Y', '', '', 'en') .'.txt';
        
        $this->textFile = "";
        if( file_exists($this->path) === true ){
            $this->textFile = file_get_contents($this->path);
        }
        
    }

    public function today(): bool
    {
        $nowDate = $this->jdf->jdate('Y-n-j', '', 'Asia/Tehran', 'en');

        return $this->existsInFile(" $nowDate ");
    }

    public function timestamp($_timestamp): bool
    {
        $nowDate = $this->jdf->jdate('Y-n-j', (int) $_timestamp, 'Asia/Tehran', 'en');

        return $this->existsInFile($nowDate);
    }

    public function date($_datetime, $_mod = '/'): bool
    {
        list($_date) = explode(' ', $_datetime);
        list($jy, $jm, $jd) = explode($_mod, $_date);

        return $this->existsInFile("$jy-$jm-$jd");
    }

    private function existsInFile($txt)
    {
        return (strpos($this->textFile, $txt) !== false) ? true : false;
    }
}
