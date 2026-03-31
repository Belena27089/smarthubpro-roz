<?php
/**
 * 2020 SmartHub
 *
 * Безопасная логика синхронизации остатков:
 * - строгая валидация q_warehouse
 * - без порчи остатков на битом payload
 * - без parent::add()
 * - с собственным XML-ответом webservice
 * - с логированием
 */
class SmartStock extends ObjectModel
{
    public $id_product;
    public $id_product_attribute;
    public $q_warehouse;

    public static $definition = array(
        'table' => 'stock',
        'primary' => 'id_stock',
        'fields' => array(
            'id_product'           => array('type' => self::TYPE_INT),
            'id_product_attribute' => array('type' => self::TYPE_INT),
            'q_warehouse'          => array('type' => self::TYPE_STRING),
        ),
    );

    protected $webserviceParameters = array(
        'objectMethods' => array('add' => 'addWs'),
        'objectNodeName' => 'smart_stock',
        'objectsNodeName' => 'smart_stocks',
        'fields' => array(
            'id_product' => array('required' => true),
            'id_product_attribute' => array(),
            'q_warehouse' => array(),
        ),
    );

    public function addWs($null_values = false)
    {
        $id_product = (int) $this->id_product;
        $id_product_attribute = (int) $this->id_product_attribute;
        $sync_time = date('Y-m-d H:i:s');

        $log_file_main = _PS_ROOT_DIR_ . '/var/log/smartstock_update.log';
        $log_file_test = _PS_ROOT_DIR_ . '/smartstock_test.log';
        $log_file_call = _PS_ROOT_DIR_ . '/zzz_addws_called.log';

        $this->ensureDir(dirname($log_file_main));

        $log = function ($text) use ($log_file_main, $log_file_test) {
            @file_put_contents($log_file_main, $text, FILE_APPEND);
            @file_put_contents($log_file_test, $text, FILE_APPEND);
        };

        @file_put_contents($log_file_call, '[' . $sync_time . "] addWs called\n", FILE_APPEND);
        @file_put_contents(
            $log_file_call,
            '[' . $sync_time . '] RAW q_warehouse: ' . print_r($this->q_warehouse, true) . "\n",
            FILE_APPEND
        );

        $log("=== {$sync_time} ===\n");
        $log("▶ Запрос от 1С на товар ID: {$id_product} | Атрибут: {$id_product_attribute}\n");

        if ($id_product <= 0) {
            $log("❌ Некорректный id_product: {$id_product}\n\n");
            $this->respondWsErrorAndExit(400, 4000, 'Некорректный id_product');
        }

        if (!$this->productExists($id_product)) {
            $log("❌ Товар не найден: id_product = {$id_product}\n\n");
            $this->respondWsErrorAndExit(400, 4001, 'Товар не найден');
        }

        if ($id_product_attribute > 0 && !$this->productAttributeExists($id_product, $id_product_attribute)) {
            $log("❌ Комбинация не найдена: id_product = {$id_product}, id_product_attribute = {$id_product_attribute}\n\n");
            $this->respondWsErrorAndExit(400, 4003, 'Комбинация товара не найдена');
        }

        $warehouses = $this->normalizeWarehousePayload($this->q_warehouse, $log, $log_file_call, $sync_time);

        if (empty($warehouses)) {
            $log("⚠️ Нет валидных складов после проверки q_warehouse\n\n");
            $this->respondWsErrorAndExit(400, 4002, 'Нет валидных складов после проверки q_warehouse');
        }

        $existing = Db::getInstance()->executeS(
            'SELECT id_warehouse, name
             FROM `' . _DB_PREFIX_ . 'warehouse`
             WHERE deleted = 0'
        );

        $existing_ids = array();
        $existing_names = array();

        if (is_array($existing)) {
            foreach ($existing as $row) {
                $wid = (int) $row['id_warehouse'];
                $wname = trim((string) $row['name']);
                $existing_ids[$wid] = $wname;
                if ($wname !== '') {
                    $existing_names[$wname] = $wid;
                }
            }
        }

        $resolvedWarehouses = array();

        foreach ($warehouses as $entry) {
            $id_warehouse = (int) $entry[0];
            $qty_physical = max(0, (int) $entry[1]);
            $qty_usable   = max(0, (int) $entry[2]);
            $name         = isset($entry[3]) ? trim((string) $entry[3]) : '';

            if (!isset($existing_ids[$id_warehouse])) {
                if ($name !== '' && isset($existing_names[$name])) {
                    $id_warehouse = (int) $existing_names[$name];
                    $log("ℹ️ Использован склад по имени «{$name}» с ID: {$id_warehouse}\n");
                } elseif ($name !== '') {
                    $okCreate = Db::getInstance()->execute(
                        'INSERT INTO `' . _DB_PREFIX_ . 'warehouse`
                            (id_currency, id_address, id_employee, reference, name, management_type, deleted)
                         VALUES
                            (1, 0, 1, "API", "' . pSQL($name) . '", "WA", 0)'
                    );

                    if (!$okCreate) {
                        $log("❌ Не удалось создать склад «{$name}»\n");
                        continue;
                    }

                    $id_warehouse = (int) Db::getInstance()->Insert_ID();
                    $existing_ids[$id_warehouse] = $name;
                    $existing_names[$name] = $id_warehouse;

                    $log("🆕 Создан новый склад «{$name}» с ID: {$id_warehouse}\n");
                } else {
                    $log("❌ Пропущен склад: отсутствует ID и имя\n");
                    continue;
                }
            }

            $resolvedWarehouses[$id_warehouse] = array(
                $id_warehouse,
                $qty_physical,
                $qty_usable,
                $name,
            );
        }

        if (empty($resolvedWarehouses)) {
            $log("⚠️ После разрешения ID/имён не осталось ни одного валидного склада\n\n");
            $this->respondWsErrorAndExit(400, 4004, 'После разрешения ID/имён не осталось ни одного валидного склада');
        }

        Db::getInstance()->execute('START TRANSACTION');

        try {
            $okReset = Db::getInstance()->execute(
                'UPDATE `' . _DB_PREFIX_ . 'stock`
                 SET physical_quantity = 0,
                     usable_quantity = 0,
                     date_updated = "' . pSQL($sync_time) . '"
                 WHERE id_product = ' . (int) $id_product . '
                   AND id_product_attribute = ' . (int) $id_product_attribute
            );

            if ($okReset === false) {
                throw new Exception('Не удалось обнулить остатки');
            }

            foreach ($resolvedWarehouses as $entry) {
                $id_warehouse = (int) $entry[0];
                $qty_physical = (int) $entry[1];
                $qty_usable   = (int) $entry[2];

                $ok = $this->setWarehouseByProduct(
                    $id_product,
                    $id_warehouse,
                    $id_product_attribute,
                    $qty_physical,
                    $qty_usable
                );

                if (!$ok) {
                    throw new Exception('Ошибка при обновлении склада ' . $id_warehouse);
                }

                if ($qty_physical == 0 && $qty_usable == 0) {
                    $log("⚠️ Нулевые остатки: склад {$id_warehouse}\n");
                } else {
                    $log("✅ Склад {$id_warehouse}: физ={$qty_physical} / доступно={$qty_usable}\n");
                }
            }

            $okSa = Db::getInstance()->execute(
                'UPDATE `' . _DB_PREFIX_ . 'stock_available` sa
                 SET sa.quantity = (
                     SELECT IFNULL(SUM(st.physical_quantity), 0)
                     FROM `' . _DB_PREFIX_ . 'stock` st
                     INNER JOIN `' . _DB_PREFIX_ . 'warehouse` wh
                         ON wh.id_warehouse = st.id_warehouse
                     WHERE st.id_product = sa.id_product
                       AND st.id_product_attribute = sa.id_product_attribute
                       AND wh.deleted = 0
                 )
                 WHERE sa.id_product = ' . (int) $id_product . '
                   AND sa.id_product_attribute = ' . (int) $id_product_attribute
            );

            if ($okSa === false) {
                throw new Exception('Не удалось пересчитать stock_available');
            }

            if ($this->productHasDateStockSyncColumn()) {
                $okSync = Db::getInstance()->execute(
                    'UPDATE `' . _DB_PREFIX_ . 'product`
                     SET date_stock_sync = "' . pSQL($sync_time) . '"
                     WHERE id_product = ' . (int) $id_product
                );

                if ($okSync === false) {
                    throw new Exception('Не удалось обновить date_stock_sync');
                }
            }

            Db::getInstance()->execute('COMMIT');

            $log("🕓 Обмен завершён: {$sync_time}\n\n");

        } catch (Exception $e) {
            Db::getInstance()->execute('ROLLBACK');
            $log('❌ Исключение: ' . $e->getMessage() . "\n\n");
            $this->respondWsErrorAndExit(500, 5001, $e->getMessage());
        }

        $this->respondWsSuccessAndExit($id_product, $id_product_attribute, array_values($resolvedWarehouses));
    }

    protected function normalizeWarehousePayload($raw, callable $log, $log_file_call, $sync_time)
    {
        if (is_string($raw)) {
            $raw = trim($raw);

            if ($raw === '') {
                $log("⚠️ q_warehouse пустая строка\n");
                @file_put_contents($log_file_call, '[' . $sync_time . "] EMPTY q_warehouse string\n", FILE_APPEND);
                return array();
            }

            $decoded = json_decode($raw, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                $err = json_last_error_msg();
                $log("❌ q_warehouse невалидный JSON: {$err}\n");
                @file_put_contents($log_file_call, '[' . $sync_time . '] JSON ERROR: ' . $err . "\n", FILE_APPEND);
                return array();
            }

            $raw = $decoded;
        } elseif (!is_array($raw)) {
            $type = gettype($raw);
            $log("❌ q_warehouse имеет неподдерживаемый тип: {$type}\n");
            @file_put_contents($log_file_call, '[' . $sync_time . '] BAD TYPE q_warehouse: ' . $type . "\n", FILE_APPEND);
            return array();
        }

        if (!is_array($raw) || empty($raw)) {
            $log("⚠️ q_warehouse после разбора пустой\n");
            return array();
        }

        if ($this->looksLikeAssocWarehouseRow($raw) || $this->looksLikeNumericWarehouseRow($raw)) {
            $raw = array($raw);
        }

        $normalized = array();

        foreach ($raw as $idx => $entry) {
            if (!is_array($entry)) {
                $log('❌ Склад #' . ($idx + 1) . ": запись не является массивом\n");
                continue;
            }

            if ($this->looksLikeAssocWarehouseRow($entry)) {
                $id_warehouse = isset($entry['id_warehouse']) ? (int) $entry['id_warehouse'] : 0;
                $qty_physical = isset($entry['physical']) ? max(0, (int) $entry['physical']) : 0;
                $qty_usable   = isset($entry['usable']) ? max(0, (int) $entry['usable']) : 0;
                $name         = isset($entry['name']) ? trim((string) $entry['name']) : '';
            } else {
                $id_warehouse = isset($entry[0]) ? (int) $entry[0] : 0;
                $qty_physical = isset($entry[1]) ? max(0, (int) $entry[1]) : 0;
                $qty_usable   = isset($entry[2]) ? max(0, (int) $entry[2]) : 0;
                $name         = isset($entry[3]) ? trim((string) $entry[3]) : '';
            }

            if ($id_warehouse <= 0 && $name === '') {
                $log('❌ Склад #' . ($idx + 1) . ": отсутствуют и ID, и имя\n");
                continue;
            }

            $normalized[] = array(
                $id_warehouse,
                $qty_physical,
                $qty_usable,
                $name,
            );
        }

        return $normalized;
    }

    protected function looksLikeAssocWarehouseRow($row)
    {
        if (!is_array($row)) {
            return false;
        }

        return
            array_key_exists('id_warehouse', $row) ||
            array_key_exists('physical', $row) ||
            array_key_exists('usable', $row) ||
            array_key_exists('name', $row);
    }

    protected function looksLikeNumericWarehouseRow($row)
    {
        if (!is_array($row)) {
            return false;
        }

        return
            (array_key_exists(0, $row) && !is_array($row[0])) ||
            (array_key_exists(1, $row) && !is_array($row[1])) ||
            (array_key_exists(2, $row) && !is_array($row[2])) ||
            (array_key_exists(3, $row) && !is_array($row[3]));
    }

    protected function productExists($id_product)
    {
        return (bool) Db::getInstance()->getValue(
            'SELECT id_product
             FROM `' . _DB_PREFIX_ . 'product`
             WHERE id_product = ' . (int) $id_product
        );
    }

    protected function productAttributeExists($id_product, $id_product_attribute)
    {
        return (bool) Db::getInstance()->getValue(
            'SELECT pa.id_product_attribute
             FROM `' . _DB_PREFIX_ . 'product_attribute` pa
             WHERE pa.id_product = ' . (int) $id_product . '
               AND pa.id_product_attribute = ' . (int) $id_product_attribute
        );
    }

    protected function productHasDateStockSyncColumn()
    {
        static $checked = null;

        if ($checked !== null) {
            return $checked;
        }

        $rows = Db::getInstance()->executeS(
            "SHOW COLUMNS FROM `" . _DB_PREFIX_ . "product` LIKE 'date_stock_sync'"
        );

        $checked = !empty($rows);

        return $checked;
    }

    protected function respondWsErrorAndExit($status, $code, $message)
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        if (!headers_sent()) {
            http_response_code((int) $status);
            header('Content-Type: text/xml; charset=utf-8');
        }

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<prestashop xmlns:xlink="http://www.w3.org/1999/xlink">' . "\n";
        echo "<errors>\n";
        echo "<error>\n";
        echo '<code><![CDATA[' . (int) $code . "]]></code>\n";
        echo '<message><![CDATA[' . (string) $message . "]]></message>\n";
        echo "</error>\n";
        echo "</errors>\n";
        echo "</prestashop>";

        exit;
    }

    protected function respondWsSuccessAndExit($id_product, $id_product_attribute, array $warehouses)
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        $json = json_encode(array_values($warehouses), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if (!headers_sent()) {
            http_response_code(201);
            header('Content-Type: text/xml; charset=utf-8');
        }

        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        echo '<prestashop xmlns:xlink="http://www.w3.org/1999/xlink">' . "\n";
        echo "<smart_stock>\n";
        echo "<id><![CDATA[0]]></id>\n";
        echo "<id_product><![CDATA[" . (int) $id_product . "]]></id_product>\n";
        echo "<id_product_attribute><![CDATA[" . (int) $id_product_attribute . "]]></id_product_attribute>\n";
        echo "<q_warehouse><![CDATA[" . $json . "]]></q_warehouse>\n";
        echo "</smart_stock>\n";
        echo "</prestashop>";

        exit;
    }

    protected function ensureDir($dir)
    {
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
    }

    public function setWarehouseByProduct($id_product, $id_warehouse, $id_product_attribute = 0, $physical_quantity = 0, $usable_quantity = 0)
    {
        $now = date('Y-m-d H:i:s');

        $id_stock = $this->getRowWarehouseByProduct($id_product, $id_product_attribute, $id_warehouse);

        if (!$id_stock) {
            return Db::getInstance()->execute(
                'INSERT INTO `' . _DB_PREFIX_ . 'stock`
                    (id_product, id_product_attribute, id_warehouse, physical_quantity, usable_quantity, date_updated)
                 VALUES
                    (' . (int) $id_product . ', ' . (int) $id_product_attribute . ', ' . (int) $id_warehouse . ', ' . (int) $physical_quantity . ', ' . (int) $usable_quantity . ', "' . pSQL($now) . '")
                 ON DUPLICATE KEY UPDATE
                    physical_quantity = ' . (int) $physical_quantity . ',
                    usable_quantity = ' . (int) $usable_quantity . ',
                    date_updated = "' . pSQL($now) . '"'
            );
        }

        return Db::getInstance()->execute(
            'UPDATE `' . _DB_PREFIX_ . 'stock`
             SET physical_quantity = ' . (int) $physical_quantity . ',
                 usable_quantity = ' . (int) $usable_quantity . ',
                 date_updated = "' . pSQL($now) . '"
             WHERE id_stock = ' . (int) $id_stock
        );
    }

    public function getWarehouseByProduct($id_product, $id_warehouse)
    {
        $result = Db::getInstance()->executeS(
            'SELECT id_stock
             FROM `' . _DB_PREFIX_ . 'stock`
             WHERE id_product = ' . (int) $id_product . '
               AND id_warehouse = ' . (int) $id_warehouse
        );

        if (!is_array($result)) {
            return array();
        }

        return array_column($result, 'id_stock');
    }

    public function getRowWarehouseByProduct($id_product, $id_product_attribute, $id_warehouse)
    {
        return Db::getInstance()->getValue(
            'SELECT id_stock
             FROM `' . _DB_PREFIX_ . 'stock`
             WHERE id_product = ' . (int) $id_product . '
               AND id_product_attribute = ' . (int) $id_product_attribute . '
               AND id_warehouse = ' . (int) $id_warehouse
        );
    }
}
