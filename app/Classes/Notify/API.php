<?php

namespace Notify;

abstract class API
{
    public $service_server_url = null;
    public $service_token = '271654428:AAGupvFTzEJrBF6qxhGwpmHWGToGvXMBSlA';

    public function __construct()
    {
        $this->service_server_url = file_get_contents($_SERVER['DOCUMENT_ROOT'] . "/alisol_plugins/telegramServerURL/index_post.txt");
    }

    public function post_curl($url, $params)
    {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $params);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 0);
        curl_setopt($ch, CURLOPT_TIMEOUT, 2);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        $result = curl_exec($ch);
        curl_close($ch);

        return $result;
    }
}
