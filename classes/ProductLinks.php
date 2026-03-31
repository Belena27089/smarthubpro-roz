<?php
/**
 * 2020 SmartHub
 *
 */
class SmartProductLinks extends ObjectModel
{
    public $links;

    public static $definition = array(
        'table' => 'product',
        'primary' => 'id_product',
        'fields' => [
            'links' => ['required' => true],
        ]
    );

    protected $webserviceParameters = array(
        'objectMethods' => array(
            'update' => 'updateWs',
            'add' => 'updateWs',
        ),
        'objectNodeName' => 'product_links',
        'objectsNodeName' => 'product_links',
        'fields' => [
            'links' => ['required' => true],
        ],
    );

    public function updateWs($null_values = false)
    {
        $post = json_decode($this->links, true);

        Db::getInstance()->delete('smart_product_link', 'id_product = ' . (int) $post['id']);

        $rows = [];

        foreach ($post['links'] as $link) {
            Db::getInstance()->insert('smart_product_link', [
                'id_product' => (int)$post['id'],
                'name' => $link[0],
                'type' => $link[1],
                'link' => $link[2]
            ], false, true, Db::ON_DUPLICATE_KEY);
        }

        return true;
    }

    public static function getProductSmartLinks($id_product)
    {
        //Добавить только тут новый тип ссылки
        $result = [
            'certificate' => [],
            'video' => []
        ];

        $query = Db::getInstance()->executeS('SELECT *
            FROM `' . _DB_PREFIX_ . 'smart_product_link` 
            WHERE id_product = ' . (int) $id_product);

        if (!$query) {
            return $result;
        }

        foreach ($result as $name => &$array) {
            foreach ($query as $row) {
                if ($row['type'] == $name) {
                    if ($row['type'] == 'video') {
                        $video_id = explode("https://www.youtube.com/embed/", $row['link']);
                        if (isset($video_id[1]) && $video_id[1]) {
                            $clear = explode("&t=", $video_id[1]);
                            $row['link'] = $row['link'];
                        }
                        $video_id = explode("?v=", $row['link']);
                        if (isset($video_id[1]) && $video_id[1]) {
                            $clear = explode("&", $video_id[1]);
                            $row['link'] = 'https://www.youtube.com/embed/'.$clear[0];
                        }
                        $video_id = explode("https://youtu.be/", $row['link']);
                        if (isset($video_id[1]) && $video_id[1]) {
                            $clear = explode("&", $video_id[1]);
                            $row['link'] = 'https://www.youtube.com/embed/'.$clear[0];
                        }
                        $video_id = explode("&v=", $row['link']);
                        if (isset($video_id[1]) && $video_id[1]) {
                            $clear = explode("&", $video_id[1]);
                            $row['link'] = 'https://www.youtube.com/embed/'.$clear[0];
                        }
                        $row['title'] = '';
//                        $row['title'] = str_replace(' - YouTube', '', explode('</title>',
//                            explode('<title>', file_get_contents("https://www.youtube.com/watch?v=".$clear[0]))[1])[0]);
                    }
                    $array[] = $row;
                }
            }
        }

        return $result;
    }
}

