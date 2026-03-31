<?php
/**
 * 2020 SmartHub
 *
 */
class SmartWarehouseInfo extends ObjectModel
{
    public $info;


    public static $definition = array(
        'table' => 'product',
        'primary' => 'id_product',
        'fields' => [
            'info' => ['required' => true],
        ]
    );

    protected $webserviceParameters = array(
        'objectMethods' => array(
            'update' => 'updateWs',
            'add' => 'updateWs',
        ),
        'objectNodeName' => 'warehouse_info',
        'objectsNodeName' => 'warehouse_info',
        'fields' => [
            'info' => ['required' => true],
        ],
    );

    public function updateWs($null_values = false)
    {
        $xml = json_encode([
            'id' => 1233,
            'info' => [
                [1, 'Бухта 2*4 300М', 1],
                [3, 'Отрез 2*4 500М', 2],
                [2, 'Отрез 2*4 500М', 25],
            ]
        ]);


        $post = json_decode($this->info, true);

        Db::getInstance()->delete('smart_product_info', 'id_product = ' . (int) $post['id']);

        foreach ($post['info'] as $info) {
            Db::getInstance()->insert('smart_product_info', [
                'id_product' => (int)$post['id'],
                'id_warehouse' => (int) $info[0],
                'name' => $info[1],
                'qty' => $info[2]
            ], false, true, Db::ON_DUPLICATE_KEY);
        }

        return true;
    }

    public static function getProductSmartWarehouseInfo($id_product, $id_warehouse)
    {
        if (!$id_product) {
            return [];
        }

        return Db::getInstance()->executeS('SELECT *
            FROM `' . _DB_PREFIX_ . 'smart_product_info`
            WHERE `id_product` = ' . (int) $id_product . ' AND `id_warehouse` = '.(int)$id_warehouse);
    }
}

