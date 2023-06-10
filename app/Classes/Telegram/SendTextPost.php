<?php

namespace Telegram;

class sendTextPost extends API
{
    public function send($text, $chatID, $parseMode = '', $disableWebPagePreview = 'false', $other_parameters = '')
    {
        $url = $this->telegramServerURL . 'bot' . $this->token . '/sendMessage';

        $params = 'chat_id=' . $chatID;

        $params .= (trim($parseMode) != '') ? '&parse_mode=' . trim($parseMode) : '';

        $params .= (trim($disableWebPagePreview) != 'false') ? '&disable_web_page_preview=' . trim($disableWebPagePreview) : '';

        $params .= '&text=' . urlencode($text) . $other_parameters;

        return $this->post_curl($url, $params);
    }

}