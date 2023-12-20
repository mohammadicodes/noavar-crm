<?php

namespace Telegram;

class sendTextPost extends API
{
    public function send($text, $chatID, $parseMode = '', $disableWebPagePreview = 'false', $other_parameters = '')
    {
        $getParamsAndUrl = $this->getParamsAndUrl($text, $chatID, $parseMode, $disableWebPagePreview, $other_parameters);

        return $this->post_curl($getParamsAndUrl['url'], $getParamsAndUrl['params']);
    }

    public function getParamsAndUrl($text, $chatID, $parseMode = '', $disableWebPagePreview = '', $other_parameters = '')
    {
        $url = $this->telegramServerURL . 'bot' . $this->token . '/sendMessage';

        $params = [
            'chat_id' => $chatID,
            'parse_mode' => trim($parseMode) ?: '',
            'disable_web_page_preview' => trim($disableWebPagePreview) ?: '',
            'text' => urlencode($text) . $other_parameters,
        ];

        return [
            "url" => $url,
            "params" => $params,
        ];

        
    }
}