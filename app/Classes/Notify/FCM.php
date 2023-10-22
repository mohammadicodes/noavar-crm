<?php

namespace Notify;

class FCM
{
    public $service_server_url = null;

    public function __construct()
    {
        $this->service_server_url = env('FCM_URL');
    }

    public function extraParams($extra_params = []){

        $extra_params["data"] = [
            "periority" => "high"
        ];

        return $extra_params;
    }

    public function send($title, $body, $user_ids, $extraParams = [])
    {
        $postData = array(
            'title' => $title,
            'body' => $body,
            'user_ids' => $user_ids,
            "extra_params" => $this->extraParams($extraParams)
        );

        $curl = curl_init();
        curl_setopt_array(
            $curl,
            [
                CURLOPT_URL => $this->service_server_url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_ENCODING => '',
                CURLOPT_MAXREDIRS => 10,
                CURLOPT_TIMEOUT => 0,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST => 'POST',
                CURLOPT_POSTFIELDS => json_encode($postData, 256 | 64),
                CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
            ]
        );
        $response = curl_exec($curl);
        curl_close($curl);

        return $response;
    }
}