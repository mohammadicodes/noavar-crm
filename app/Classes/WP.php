<?php
namespace App;

class WpClass
{
    private static $instance;
    private $AUTH_KEY = '|bne;m/e|*YY`I.I,X-NK:C1:z|I`H|,';
    private $SECURE_AUTH_KEY = '|xi]k+Ac:@:8hNSikS9G?q/fPH4Vs8-R_Qm 9y2V=W[%8C;Lz*O5]U[';
    private $LOGGED_IN_KEY = '3nEz<&J8#wve.T|ofx+sLra ,m#IZG7#bV!:dV$P3N@AH(J-Afz- i@uu]u-T1|-';
    private $NONCE_KEY = 'k1gkMg.|xb@Q5O)s1XikXd^=&/^|{S,C(()%G-;dqZN(EOvZ{rv<+$S_W[|,5r>';
    private $AUTH_SALT = 'E|i}>o7F;HY$z5EOG|wwBMpZ@q:FSS!U?wJEbg~5&CjBYp{.';
    private $SECURE_AUTH_SALT = ']owS-}1';
    private $LOGGED_IN_SALT = 'K^xUrneU@oxZL$8G0l+8|ULCx-ryQ]-d@O[YZvnHGYp$fi(bHS=(-W4|g#k~T6su';
    private $NONCE_SALT = '$ia#O6QD8LQ^+(WUUrQl$.y ,kn~W0y`+4Rx=m-Dv3rS`A~VU/unMTnG>Ypi>+p|';
    public $WpURL = '';
    public $UserId = null;
    public $is_user_logged_in = false;

    public static function getInstance()
    {
        if (!self::$instance) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function __construct()
    {
        $this->WpURL = env('APP_WP_URL');
        $this->is_user_logged_in = $this->is_user_logged_in();
    }

    public function wp_parse_auth_cookie($cookie = '', $scheme = '')
    {
        if (empty($cookie)) {
            switch ($scheme) {
                case 'auth':
                    $cookie_name = AUTH_COOKIE;
                    break;
                case 'secure_auth':
                    $cookie_name = SECURE_AUTH_COOKIE;
                    break;
                case 'logged_in':
                    $cookie_name = LOGGED_IN_COOKIE;
                    break;
                default:
                    $cookie_name = AUTH_COOKIE;
                    $scheme = 'auth';
            }

            if (empty($_COOKIE[$cookie_name]))
                return false;

            $cookie = $_COOKIE[$cookie_name];
        }

        $cookie_elements = explode('|', $cookie);
        if (count($cookie_elements) !== 4)
            return false;

        list($username, $expiration, $token, $hmac) = $cookie_elements;

        return compact('username', 'expiration', 'token', 'hmac', 'scheme');
    }

    public function wp_hash($data, $scheme)
    {
        $salt = $this->AUTH_KEY . $this->AUTH_SALT;

        if ($scheme == 'logged_in')
            $salt = $this->LOGGED_IN_KEY . $this->LOGGED_IN_SALT;

        return hash_hmac('md5', $data, $salt);
    }

    public function wp_validate_auth_cookie($cookie = '', $scheme = '')
    {
        $cookie_elements = $this->wp_parse_auth_cookie($cookie, $scheme);
        if (!$cookie_elements)
            return false;

        $scheme = $cookie_elements['scheme'];
        $username = $cookie_elements['username'];
        $hmac = $cookie_elements['hmac'];
        $token = $cookie_elements['token'];
        $expired = $cookie_elements['expiration'];
        $expiration = $cookie_elements['expiration'];

        if ($expired < time()) return false;

        $user = \App\User::where('user_login', $username)->first();
        if (!$user) return false;

        $pass_frag = substr($user->user_pass, 8, 4);

        $key = $this->wp_hash($username . '|' . $pass_frag . '|' . $expiration . '|' . $token, 'logged_in');

        $hash = hash_hmac('sha256', $username . '|' . $expiration . '|' . $token, $key);

        if (!hash_equals($hash, $hmac)) return false;

        if ($expiration < time()) $GLOBALS['login_grace_period'] = 1;

        $this->UserId = $user->ID;

        return $user->ID;
    }

    public function is_user_logged_in()
    {
        $cookie_name = $this->get_cookie_name();

        if (isset($_COOKIE[$cookie_name])) {
            $cookie_value = $_COOKIE[$cookie_name];

            if ($this->wp_validate_auth_cookie($cookie_value, 'auth')) return true;
        }
        return false;
    }

    public function get_cookie_name()
    {
        return 'wordpress_logged_in_' . md5($this->WpURL);
    }

    public function removeLoginCookie()
    {
        setcookie($this->get_cookie_name(), null, -1, '/'); 
    }

    public function removeLoginSession()
    {
        if($this->UserId > 0) \App\UserMeta::where('user_id', $this->UserId)->where('meta_key','session_tokens')->delete();
    }

    public function wp_logout()
    {
        
        $this->removeLoginCookie();
        $this->removeLoginSession();
    }
    
}