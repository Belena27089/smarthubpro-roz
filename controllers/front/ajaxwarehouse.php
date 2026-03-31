// файл modules/smarthubpro/controllers/front/ajaxwarehouse.php
<?php
class SmarthubproAjaxwarehouseModuleFrontController extends ModuleFrontController
{
    public function initContent()
    {
        parent::initContent();
        $id = (int)Tools::getValue('id_product');
        // используем ваш метод из модуля
        $data = $this->module->getWarehousesQtyByProduct($id);

        header('Content-Type: application/json');
        echo Tools::jsonEncode($data);
        exit;
    }
}
