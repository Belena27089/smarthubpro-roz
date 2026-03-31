<?php 

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once _PS_MODULE_DIR_ . 'smarthubpro/classes/ProductPrice.php';
require_once _PS_MODULE_DIR_ . 'smarthubpro/classes/ProductStock.php';
require_once _PS_MODULE_DIR_ . 'smarthubpro/classes/ProductAccessory.php';
require_once _PS_MODULE_DIR_ . 'smarthubpro/classes/ProductLinks.php';
require_once _PS_MODULE_DIR_ . 'smarthubpro/classes/WarehouseInfo.php';
require_once _PS_MODULE_DIR_ . 'smarthubpro/classes/SmartTriggers.php';
require_once _PS_MODULE_DIR_ . 'smarthubpro/classes/SmartClients.php';
require_once _PS_MODULE_DIR_ . 'smarthubpro/classes/SmartFilter.php';

class SmartHubPro extends Module
{
    protected $config_form = false;
    // Явное объявление свойства _tabs для совместимости с PHP 8.2+
    protected $_tabs = [];

    public function __construct()
    {
        $this->name = 'smarthubpro';
        $this->tab = 'others';
        $this->version = '1.0.0';
        $this->author = 'Kamyshov';
        $this->need_instance = 0;

        /**
         * Set $this->bootstrap to true if your module is compliant with bootstrap (PrestaShop 1.6)
         */
        $this->bootstrap = true;
        // Инициализация массива _tabs (можно убрать, если не требуется переинициализация)
        $this->_tabs = [];

        parent::__construct();

        $this->displayName = $this->l('smartHubPro');
        $this->description = $this->l('Custom Api');

        $this->ps_versions_compliancy = array('min' => '1.6', 'max' => _PS_VERSION_);
    }

    /**
     * Don't forget to create update methods if needed:
     * http://doc.prestashop.com/display/PS16/Enabling+the+Auto-Update
     */
    public function install()
    {
        Configuration::updateValue('SMARTHUBPRO_LIVE_MODE', false);
        include(dirname(__FILE__).'/sql/install.php');

        return parent::install() &&
            $this->installTab() &&
            $this->registerHook('displayBackOfficeHeader') &&
            $this->registerHook('actionGetProductPropertiesAfter') &&
            $this->registerHook('addWebserviceResources')&& 
			$this->registerHook('actionFrontControllerSetMedia')&& 
			$this->registerHook('displayProductListReviews')&&
			$this->registerHook('displayHeader');
    }

    public function uninstall()
    {
        Configuration::deleteByName('SMARTHUBPRO_LIVE_MODE');
        $this->uninstallTab();
        return parent::uninstall();
    }

    /**
     * Load the configuration form
     */
    public function getContent()
    {
        /**
         * If values have been submitted in the form, process.
         */
        if (((bool)Tools::isSubmit('submitSmartHubProModule')) == true) {
            $this->postProcess();
        }

        $this->context->smarty->assign('module_dir', $this->_path);

        $output = $this->context->smarty->fetch($this->local_path.'views/templates/admin/configure.tpl');

        return $output.$this->renderForm();
    }

    /**
     * Create the form that will be displayed in the configuration of your module.
     */
    protected function renderForm()
    {
        $helper = new HelperForm();

        $helper->show_toolbar = false;
        $helper->table = $this->table;
        $helper->module = $this;
        $helper->default_form_language = $this->context->language->id;
        $helper->allow_employee_form_lang = Configuration::get('PS_BO_ALLOW_EMPLOYEE_FORM_LANG', 0);

        $helper->identifier = $this->identifier;
        $helper->submit_action = 'submitSmartHubProModule';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            .'&configure='.$this->name.'&tab_module='.$this->tab.'&module_name='.$this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');

        $helper->tpl_vars = array(
            'fields_value' => $this->getConfigFormValues(), /* Add values for your inputs */
            'languages' => $this->context->controller->getLanguages(),
            'id_language' => $this->context->language->id,
        );

        return $helper->generateForm(array($this->getConfigForm()));
    }

    /**
     * Create the structure of your form.
     */
    protected function getConfigForm()
    {
        include(dirname(__FILE__).'/sql/install.php');
        return array(
            'form' => array(
                'legend' => array(
                    'title' => $this->l('Settings'),
                    'icon' => 'icon-cogs',
                ),
                'input' => array(
                    array(
                        'type' => 'switch',
                        'label' => $this->l('Live mode'),
                        'name' => 'SMARTHUBPRO_LIVE_MODE',
                        'is_bool' => true,
                        'desc' => $this->l('Use this module in live mode'),
                        'values' => array(
                            array(
                                'id' => 'active_on',
                                'value' => true,
                                'label' => $this->l('Enabled')
                            ),
                            array(
                                'id' => 'active_off',
                                'value' => false,
                                'label' => $this->l('Disabled')
                            )
                        ),
                    ),
                    array(
                        'col' => 3,
                        'type' => 'text',
                        'prefix' => '<i class="icon icon-envelope"></i>',
                        'desc' => $this->l('Enter a valid email address'),
                        'name' => 'SMARTHUBPRO_ACCOUNT_EMAIL',
                        'label' => $this->l('Email'),
                    ),
                    array(
                        'type' => 'password',
                        'name' => 'SMARTHUBPRO_ACCOUNT_PASSWORD',
                        'label' => $this->l('Password'),
                    ),
                ),
                'buttons' => [
                    [
                        'title' => $this->trans('Добавить страницу СКЛАДЫ', [], 'Admin.Catalog.Feature'),
                        'name' => 'submitTab',
                        'type' => 'submit',
                        'class' => 'btn btn-default pull-right',
                    ],
                    [
                        'title' => $this->trans('ISP API', [], 'Admin.Catalog.Feature'),
                        'name' => 'submitISP',
                        'type' => 'submit',
                        'class' => 'btn btn-default pull-right',
                    ],
                ],
                'submit' => array(
                    'title' => $this->l('Save'),
                ),
            ),
        );
    }

    /**
     * Set values for the inputs.
     */
    protected function getConfigFormValues()
    {
        return array(
            'SMARTHUBPRO_LIVE_MODE' => Configuration::get('SMARTHUBPRO_LIVE_MODE', true),
            'SMARTHUBPRO_ACCOUNT_EMAIL' => Configuration::get('SMARTHUBPRO_ACCOUNT_EMAIL', 'contact@prestashop.com'),
            'SMARTHUBPRO_ACCOUNT_PASSWORD' => Configuration::get('SMARTHUBPRO_ACCOUNT_PASSWORD', null),
        );
    }

    /**
     * Save form data.
     */
    protected function postProcess()
    {
        $form_values = $this->getConfigFormValues();

        foreach (array_keys($form_values) as $key) {
            Configuration::updateValue($key, Tools::getValue($key));
        }

        if (Tools::getIsset('submitTab')) {

            copy(_PS_MODULE_DIR_.$this->name. '/data/AdminWarehousesController.php', _PS_ADMIN_CONTROLLER_DIR_.'AdminWarehousesController.php');

            $id_parent = Tab::getIdFromClassName('AdminCatalog');
            $id = Tab::getIdFromClassName('AdminWarehouses');
            $tab = new Tab($id);
            $tab->class_name = 'AdminWarehouses';
            $tab->name[(int)(Configuration::get('PS_LANG_DEFAULT'))] = $this->l('Управление складами');
            $tab->id_parent = $id_parent;
            $tab->save();
        }
    }
    /**
 * Подключаем JS и CSS на фронт-энде
 *
 * @param array $params
 */
public function hookDisplayHeader($params){
   
        // PS 1.7+:
        $this->context->controller->registerJavascript(
            'module-smarthubpro-front',                           // уникальный ID
            'modules/'.$this->name.'/views/js/front.js',           // путь от корня
            [
                'position' => 'bottom',     // внизу страницы
                'priority' => 150
            ]
        );       
    
}
/**
 * Подключаем JS/CSS на Front Office (PrestaShop 8)
 */
public function hookActionFrontControllerSetMedia(array $params){    
        $this->context->controller->registerJavascript(
            'module-smarthubpro-front',              // уникальный ID
            'modules/'.$this->name.'/views/js/front.js',
            [
                'position' => 'bottom',              // перед </body>
                'priority' => 150,
            ]
        );
}     


    public function hookActionGetProductPropertiesAfter($params)
    {
       // список контроллеров, где вам нужны данные
    $allowed = ['product', 'category', 'index', 'search', 'manufacturer',
                'supplier', 'best-sales', 'new-products', 'prices-drop'];

    if (!in_array($params['context']->controller->php_self, $allowed, true)) {
        return;
    }

    $idProduct = (int) $params['product']['id_product'];
    $params['product']['warehouses_qty'] = $this->getWarehousesQtyByProduct($idProduct);
    $params['product']['smart_links']    = SmartProductLinks::getProductSmartLinks($idProduct);
    $params['product']['all_quantity']   = $this->getAllWarehousesQtyByProduct($idProduct);
    }

    public function getAllWarehousesQtyByProduct($id_product)
    {
        return Db::getInstance(_PS_USE_SQL_SLAVE_)->getValue('
            SELECT SUM(s.physical_quantity) as all_quantity
            FROM ' . _DB_PREFIX_ . 'stock s
            LEFT JOIN ' . _DB_PREFIX_ . 'warehouse w ON (s.id_warehouse = w.id_warehouse)
            WHERE s.id_product = ' . (int) $id_product . ' AND w.`deleted` = 0');
    }

public function getWarehousesQtyByProduct($id_product)
{
    $rows = Db::getInstance()->executeS(
        'SELECT w.id_warehouse,
                w.name,
                w.reference,
                s.physical_quantity
         FROM ' . _DB_PREFIX_ . 'stock s
         LEFT JOIN ' . _DB_PREFIX_ . 'warehouse w
                ON (s.id_warehouse = w.id_warehouse)
         WHERE s.id_product = ' . (int) $id_product . '
           AND w.deleted = 0'
    );

    $out = [];

    foreach ($rows as $r) {

        // ключом делаем id_warehouse
        if (!isset($out[$r['id_warehouse']])) {
            $out[$r['id_warehouse']] = [
                'name'    => $r['name'],
                'reference' => $r['reference'],
                'physical_quantity' => 0,
                'info'    => [],
            ];
        }

        $out[$r['id_warehouse']]['physical_quantity'] += (int) $r['physical_quantity'];

        // если нужны детальные данные — тянем их один раз
        if (!$out[$r['id_warehouse']]['info']) {
            $out[$r['id_warehouse']]['info'] =
                SmartWarehouseInfo::getProductSmartWarehouseInfo(
                    $id_product,
                    $r['id_warehouse']
                );
        }
    }

    return $out;
}


    public function hookAddWebserviceResources($params)
    {
        return [
            'product_price' => array(
                'description' => 'Product prices',
                'class' => 'ProductPrice',
                'forbidden_method' => array()
            ),
            'smart_stock' => array(
                'description' => 'Product stock',
                'class' => 'SmartStock',
                'forbidden_method' => array()
            ),
            'product_accessory' => array(
                'description' => 'Product accessory',
                'class' => 'SmartProductAccessory',
                'forbidden_method' => array()
            ),
            'product_links' => array(
                'description' => 'Product certificate',
                'class' => 'SmartProductLinks',
                'forbidden_method' => array()
            ),
            'warehouse_info' => array(
                'description' => 'Product ware house qty',
                'class' => 'SmartWarehouseInfo',
                'forbidden_method' => array()
            ),
            'smart_clients' => array(
                'description' => 'Cliens',
                'class' => 'SmartClients',
                'forbidden_method' => array()
            ),
            'smart_filters' => array(
                'description' => 'AS4 Filter',
                'class' => 'SmartFilter',
                'forbidden_method' => array('POST', 'DELETE')
            ),
        ];
    }

    private function installTab()
    {
        $tabId = (int) Tab::getIdFromClassName('AdminTrigger');
        if (!$tabId) {
            $tabId = null;
            $tab = new Tab($tabId);
            $tab->active = 1;
            $tab->class_name = 'AdminTrigger';
            $tab->name = array();
            foreach (Language::getLanguages() as $lang) {
                $tab->name[$lang['id_lang']] = $this->trans('Triggers', array(), 'Modules.MyModule.Admin', $lang['locale']);
            }
            $tab->id_parent = (int) Tab::getIdFromClassName('Management');
            $tab->module = $this->name;

            $tab->save();
        }
        $tabId = (int) Tab::getIdFromClassName('AdminClients');
        if (!$tabId) {
            $tab = new Tab($tabId);
            $tab->active = 1;
            $tab->class_name = 'AdminClients';
            $tab->name = array();
            foreach (Language::getLanguages() as $lang) {
                $tab->name[$lang['id_lang']] = $this->trans('Cleints', array(), 'Modules.MyModule.Admin', $lang['locale']);
            }
            $tab->id_parent = (int) Tab::getIdFromClassName('Management');
            $tab->module = $this->name;

            $tab->save();
        }
        return true;
    }

    private function uninstallTab()
    {
        $tabId = (int) Tab::getIdFromClassName('AdminTrigger');
        if ($tabId) {
            $tab = new Tab($tabId);
            $tab->delete();
        }

        $tabId = (int) Tab::getIdFromClassName('AdminCleints');
        if ($tabId) {
            $tab = new Tab($tabId);
            $tab->delete();
        }
        return true;
    }

    public function hookBackOfficeHeader()
    {
        $this->context->controller->addJS($this->_path.'views/js/back.js');
        $this->context->controller->addCSS($this->_path.'views/css/back.css');
    }
}
