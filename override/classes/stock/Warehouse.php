<?php

/**
 * Safe Warehouse override for 1C / Webservice.
 *
 * Что делает:
 * - убирает дубли id_shop_list перед add()
 * - если склад уже существует по имени, не создаёт дубль
 * - при повторном POST возвращает существующий id склада
 * - через INSERT IGNORE аккуратно добивает связи warehouse_shop
 * - пишет лог в var/log/warehouse_override.log
 */
class Warehouse extends WarehouseCore
{
    /**
     * @return string
     */
    protected function getOverrideLogPath()
    {
        return _PS_ROOT_DIR_ . '/var/log/warehouse_override.log';
    }

    /**
     * @param string $message
     * @return void
     */
    protected function logOverrideMessage($message)
    {
        $line = '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL;
        @file_put_contents($this->getOverrideLogPath(), $line, FILE_APPEND);
    }

    /**
     * @param string $name
     * @return string
     */
    protected function normalizeWarehouseName($name)
    {
        $name = trim((string) $name);
        $name = preg_replace('/\s+/u', ' ', $name);

        return (string) $name;
    }

    /**
     * Собираем список магазинов без дублей.
     *
     * @return array
     */
    protected function getNormalizedShopIds()
    {
        $shopIds = [];

        if (isset($this->id_shop_list) && is_array($this->id_shop_list) && !empty($this->id_shop_list)) {
            $shopIds = $this->id_shop_list;
        } else {
            $contextShopIds = Shop::getContextListShopID();
            if (is_array($contextShopIds) && !empty($contextShopIds)) {
                $shopIds = $contextShopIds;
            } elseif (Context::getContext()->shop && (int) Context::getContext()->shop->id > 0) {
                $shopIds = [(int) Context::getContext()->shop->id];
            }
        }

        $shopIds = array_map('intval', (array) $shopIds);
        $shopIds = array_filter($shopIds, function ($id) {
            return $id > 0;
        });
        $shopIds = array_values(array_unique($shopIds));

        // Важно: отдаём дедупнутый список обратно в объект,
        // чтобы parent::add() не пытался вставлять одинаковые пары второй раз.
        $this->id_shop_list = $shopIds;

        return $shopIds;
    }

    /**
     * Ищем существующий склад по имени.
     *
     * @param string $name
     * @return int
     */
    protected function findExistingWarehouseIdByName($name)
    {
        $query = new DbQuery();
        $query->select('id_warehouse');
        $query->from('warehouse');
        $query->where('name = "' . pSQL($name) . '"');
        $query->where('deleted = 0');
        $query->orderBy('id_warehouse ASC');

        return (int) Db::getInstance()->getValue($query);
    }

    /**
     * Добавляем недостающие связи склад-магазин.
     *
     * @param int $idWarehouse
     * @param array $shopIds
     * @return void
     */
    protected function ensureWarehouseShopLinks($idWarehouse, array $shopIds)
    {
        $idWarehouse = (int) $idWarehouse;

        if ($idWarehouse <= 0 || empty($shopIds)) {
            return;
        }

        foreach ($shopIds as $idShop) {
            $idShop = (int) $idShop;
            if ($idShop <= 0) {
                continue;
            }

            Db::getInstance()->execute(
                'INSERT IGNORE INTO `' . _DB_PREFIX_ . 'warehouse_shop` (`id_warehouse`, `id_shop`)
                 VALUES (' . $idWarehouse . ', ' . $idShop . ')'
            );
        }
    }

    /**
     * Используем уже существующий склад вместо ложного "успешного создания".
     *
     * @param int $idWarehouse
     * @param array $shopIds
     * @param string $reason
     * @return bool
     */
    protected function reuseExistingWarehouse($idWarehouse, array $shopIds, $reason)
    {
        $this->id = (int) $idWarehouse;

        $this->ensureWarehouseShopLinks($this->id, $shopIds);

        $this->logOverrideMessage(
            'Reuse existing warehouse: ' .
            'id=' . (int) $this->id .
            ', name="' . $this->name . '"' .
            ', shops=[' . implode(',', $shopIds) . ']' .
            ', reason=' . $reason
        );

        return true;
    }

    /**
     * Безопасное создание склада.
     *
     * @param bool $autodate
     * @param bool $null_values
     * @return bool
     * @throws PrestaShopException
     */
    public function add($autodate = true, $null_values = false)
    {
        $this->name = $this->normalizeWarehouseName($this->name);
        $shopIds = $this->getNormalizedShopIds();

        $existingId = $this->findExistingWarehouseIdByName($this->name);
        if ($existingId > 0) {
            return $this->reuseExistingWarehouse($existingId, $shopIds, 'already_exists_before_add');
        }

        $this->logOverrideMessage(
            'Create warehouse attempt: ' .
            'name="' . $this->name . '"' .
            ', reference="' . (string) $this->reference . '"' .
            ', shops=[' . implode(',', $shopIds) . ']'
        );

        try {
            $result = parent::add($autodate, $null_values);

            if ($result) {
                $this->ensureWarehouseShopLinks((int) $this->id, $shopIds);

                $this->logOverrideMessage(
                    'Created warehouse: ' .
                    'id=' . (int) $this->id .
                    ', name="' . $this->name . '"' .
                    ', shops=[' . implode(',', $shopIds) . ']'
                );
            }

            return (bool) $result;
        } catch (PrestaShopException $e) {
            $message = (string) $e->getMessage();

            // Если словили дубль по warehouse_shop, пробуем восстановиться:
            // возможно, склад уже успел создаться, а упало на повторной привязке к shop.
            if (
                strpos($message, 'warehouse_shop.PRIMARY') !== false
                || strpos($message, 'Duplicate entry') !== false
            ) {
                $existingId = $this->findExistingWarehouseIdByName($this->name);

                if ($existingId > 0) {
                    return $this->reuseExistingWarehouse($existingId, $shopIds, 'recovered_after_duplicate_key');
                }
            }

            $this->logOverrideMessage(
                'ERROR add warehouse: ' .
                'name="' . $this->name . '"' .
                ', message="' . str_replace(["\r", "\n"], ' ', $message) . '"'
            );

            throw $e;
        }
    }
}
