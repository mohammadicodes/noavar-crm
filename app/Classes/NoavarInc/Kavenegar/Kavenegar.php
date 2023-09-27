<?php

namespace NoavarInc\Kavenegar;

class Kavenegar
{
    /**
     * @var mixed|string|void
     */
    public $api_key;
    public string $api_url;

    public function __construct()
    {
        defined('kavenegar_api_key') or define('kavenegar_api_key', env('KAVENEGAR_API_KEY'));
    }

    public function init($api_key = '')
    {
        $this->api_key = !empty($api_key) ? $api_key : (defined('kavenegar_api_key') ? kavenegar_api_key : die('kavenegar_api_key not found'));
        //		echo json_encode([$this->api_key,kavenegar_api_key]);
        $this->api_url = 'https://api.kavenegar.com/v1/' . $this->api_key . '/verify/lookup.json';
        return $this;
    }

    public function sendByTemplate($receptor, $template = '', $token = '', $tokens = null, $timeout = 2, $get_url = false)
    {
        $this->init();
        $url = $this->api_url . '?';
        $query_params = [];
        $query_params['receptor'] = $receptor;
        if (trim($token) != "") {
            $query_params['token'] = $token;
            if ($tokens != null) {
                foreach ($tokens as $key => $value) {
                    $query_params[$key] = trim($value);
                }
            }
        }
        if (trim($template) != "") {
            $query_params['template'] = trim($template);
        }
        $url .= http_build_query($query_params);
        if ($get_url) {
            return $url;
        }
        $context = stream_context_create(["http" => ["timeout" => $timeout]]);
        return file_get_contents($url, false, $context);
    }

}