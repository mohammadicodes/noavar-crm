<?php
namespace NoavarInc;

class Ips
{
    private $serverIp = '128.65.187.244';

    public static function isAllowedIp()
    {
        $allowed_ips = file_get_contents($_SERVER["DOCUMENT_ROOT"] . "/logins/allowed_ips.txt") || self::$serverIp;

        $ip = $_SERVER['REMOTE_ADDR'];

        return stristr($allowed_ips, $ip) !== false ? true : false; 
    }

    public static function ipManager() {
        $entesharatIP = trim( file_get_contents( $_SERVER['DOCUMENT_ROOT'] . "/noavar-inc/ips/entesharatIP.txt" ) || self::$serverIp); 
        $current_user_IP = $_SERVER['REMOTE_ADDR'];
        
        return $current_user_IP == $entesharatIP ? true : false;
    }

}