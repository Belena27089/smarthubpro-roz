<?php
/**
 * 2020 SmartHub
 *
 */
class SmartProductAccessory extends ObjectModel
{
    public $id_product;
    public $id_product_2;

    public static $definition = array(
        'table' => 'product',
        'primary' => 'id_product',
        'fields' => [
            'id_product_2' => ['required' => true],
        ]
    );

    protected $webserviceParameters = array(
        'objectMethods' => array(
            'update' => 'updateWs',
            'add' => 'updateWs',
        ),
        'objectNodeName' => 'product_accessory',
        'objectsNodeName' => 'product_accessories',
        'fields' => [
            'id_product_2' => ['required' => true],
        ],
    );

    public function updateWs($null_values = false)
    {
        Db::getInstance()->delete('accessory', 'id_product_1 = ' . (int) $this->id);

        $id_product_2 = json_decode($this->id_product_2);
        foreach ($id_product_2 as $id_product2) {
            Db::getInstance()->insert('accessory', [
                'id_product_1' => (int) $this->id,
                'id_product_2' => (int) $id_product2,
            ]);
        }

        return true;
    }
}

