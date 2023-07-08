<?php

namespace Notify\Eitaa;
use Notify\API;

class sendTextPost extends API
{

    public function __construct() {
        parent::__construct();
        $this->service_server_url ='https://eitaayar.ir/api/';
        $this->service_token = '183932:edf4230c-1d9f-4803-80da-11941399d8bc';
    }

    public function send($text, $chatID, $parseMode = '', $viewCountForDelete = null)
    {
        $getParamsAndUrl = $this->getParamsAndUrl($text, $chatID, $parseMode, $viewCountForDelete);

        return $this->post_curl($getParamsAndUrl['url'], $getParamsAndUrl['params']);
    }

    public function getParamsAndUrl($text, $chatID, $parseMode = '', $viewCountForDelete = null): array {
        $url = "{$this->service_server_url}bot{$this->service_token}/sendMessage";
        $params = [];
        $params['chat_id'] = $chatID;
        $params['viewCountForDelete'] = trim($viewCountForDelete) != '' ? trim($viewCountForDelete) : '';
        $params['parse_mode'] = trim($parseMode) != '' ? trim($parseMode) : '';
        $params['text'] = $text;
        return [
            "url" => $url,
            "params" => $params,
        ];
    }
}
