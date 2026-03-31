<?php
/**
* 2020 SmartHub
*
*/
class ProductPrice extends ObjectModel
{

    public $price;
    public $wholesale_price;
    public $active;

    public static $definition = array(
        'table' => 'product',
        'primary' => 'id_product',
        'fields' => array(
            'active'                    =>  array('type' => self::TYPE_BOOL, 'validate' => 'isBool'),
            'price'                     =>  array('type' => self::TYPE_FLOAT, 'validate' => 'isPrice'),
            'wholesale_price'           =>  array('type' => self::TYPE_FLOAT, 'validate' => 'isPrice'),
        )
    );

    protected $webserviceParameters = array(
		'objectMethods' => array(
			'update' => 'updateWs',
		),
		'objectNodeName' => 'product_price',
		'objectsNodeName' => 'product_price',
		'fields' => array(
			'active'                    =>  array('type' => self::TYPE_BOOL, 'validate' => 'isBool'),
			'price'                     =>  array('type' => self::TYPE_FLOAT, 'validate' => 'isPrice'),
			'wholesale_price'           =>  array('type' => self::TYPE_FLOAT, 'validate' => 'isPrice'),
		)
	);
	
	public function updateWs($null_values = false)
    {
        if (null === $this->price) {
            $this->price = Product::getPriceStatic(
                (int) $this->id,
                false);
        }

        $sql = [];

        $sql[] = 'UPDATE `' . _DB_PREFIX_ . 'product_shop`
            SET `price` = ' . (float) $this->price . ',
                `active` = ' . (int) $this->active .
            ($this->wholesale_price ? ', `wholesale_price` = ' . (float) $this->wholesale_price : '') .
            ' WHERE `id_product` = ' . (int) $this->id;

        $sql[] = 'UPDATE `' . _DB_PREFIX_ . 'product`
            SET `price` = ' . (float) $this->price . ',
                `active` = ' . (int) $this->active .
            ($this->wholesale_price ? ', `wholesale_price` = ' . (float) $this->wholesale_price : '') .
            ' WHERE `id_product` = ' . (int) $this->id;


        foreach ($sql as $req) {
            Db::getInstance()->execute($req);
        }
		
		return true;
    }
}
 
