<?php
namespace NoavarInc;

class Ips
{
    private static $instance;

    private $serverIp = '128.65.187.244';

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

    public function is_allowed_ip()
    {
        $allowed_ips = file_get_contents($_SERVER["DOCUMENT_ROOT"] . "/logins/allowed_ips.txt") || $this->serverIp;

        $ip = $_SERVER['REMOTE_ADDR'];

        return stristr($allowed_ips, $ip) !== false ? true : false; 
    }

    public function ip_manager() {
        $entesharatIP = trim( file_get_contents( $_SERVER['DOCUMENT_ROOT'] . "/noavar-inc/ips/entesharatIP.txt" ) || $this->serverIp); 
        $current_user_IP = $_SERVER['REMOTE_ADDR'];
        
        return $current_user_IP == $entesharatIP ? true : false;
    }

}