<?php
namespace Utils;

class OlListParser
{
    public function display_detail_list_function($ol_list, $atts = array())
    {
        $openDetails = false;
        if (($atts['open'] ?? "") == "true") {
            $openDetails = true;
        }

        $detailsHtml = $this->convertToDetails($ol_list, $openDetails);
        return $detailsHtml;
    }

    public function convertToDetails($html, $openDetails)
    {
        $array = $this->convertToArray($html);

        $html = $this->array_to_html($array, $openDetails);

        return $html;
    }

    public function array_to_html($arr, $openDetails)
    {

        $openDetailsOpenOrNot = '';
        if ($openDetails === true) {
            $openDetailsOpenOrNot = ' open="" ';
        }

        $html = '<ol class="list-style-none">';
        foreach ($arr as $key => $value) {
            if (empty($value)) {
                if (count($arr) == 1) {
                    $html .= '<li>';
                } else {
                    $html .= '<li style="list-style:arabic-indic">';
                }
                $html .= $key;
                $html .= "<br><img src='data:image/png;base64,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'>";
            } else {
                $html .= '<li>';
                $html .= '<details ' . $openDetailsOpenOrNot . '><summary><strong>' . $key . '</strong></summary>';
                $html .= $this->array_to_html($value, $openDetails);
                $html .= '</details>';
            }
            $html .= '</li>';
        }
        $html .= '</ol>';
        return $html;
    }

    public function convertToArray($html)
    {
        $html = strip_tags($html, "<ol><li>");
        $array = $this->htmlToList($html);
        return $array;
    }

    public function htmlToList($html)
    {
        $doc = new DOMDocument();
        $doc->loadHTML('<meta http-equiv="Content-Type" content="charset=utf-8" />' . $html);
        // $doc->loadHTML($html);

        $listNodes = $doc->getElementsByTagName('ol');
        $listNode = $listNodes->item(0);

        return $this->parseList($listNode);
    }

    public function parseList($node)
    {
        $result = [];
        $children = $node->childNodes;

        foreach ($children as $child) {
            if ($child->nodeName === "li") {
                $headNode = $child->firstChild;
                $descList = $headNode->nextSibling;

                $head = trim($headNode->nodeValue);
                $descs = [];

                if ($descList && $descList->nodeName === "ol") {
                    $descs = $this->parseList($descList);
                }

                $result[$head] = $descs;
            }
        }

        return $result;
    }
}