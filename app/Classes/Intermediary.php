<?php
namespace App;

class Intermediary extends WpClass
{
    private static $instance;
    public $UserId = null;
    public static function getInstance()
    {
        if (!self::$instance) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function checkLogin()
    {
        return $this->is_user_logged_in;
    }

    public function getLoginLink()
    {
        return "/logins/login.php?ref=" . urlencode(urldecode("https://" . $_SERVER["HTTP_HOST"] . $_SERVER["REQUEST_URI"])) . "&reauth=1";
    }
    
    public function getHomePageLink()
    {
        return env('APP_WP_URL');
    }
    
    public function logout()
    {
        return parent::wp_logout();
    }
}