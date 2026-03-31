<?php

require_once _PS_MODULE_DIR_ . 'smarthubpro/classes/SmartClients.php';

class SmartTriggers extends ObjectModel
{
    public $name;
    public $event; //   AFTER/BEFORE
    public $action; // INSERT/UPDATE/DELETE
    public $table; // название таблицы
    public $columns; // колонки для обновления (при UPDATE)
    public $primary_columns; // Ключи
    public $set_if; // добавление прословия
    public $custom_trigger; // кастомный триггер
    public $active; // активность

    public static $definition = array(
        'table' => 'smart_trigger',
        'primary' => 'id_smart_trigger',
        'fields' => [
            'name' => ['type' => self::TYPE_STRING],
            'event' => ['type' => self::TYPE_STRING],
            'action' => ['type' => self::TYPE_STRING],
            'table' => ['type' => self::TYPE_STRING],
            'columns' => ['type' => self::TYPE_HTML],
            'set_if' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'primary_columns' => ['type' => self::TYPE_HTML],
            'custom_trigger' => ['type' => self::TYPE_HTML],
            'active' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
        ]
    );

    public function delete()
    {
        parent::delete();
        self::build();
        return true;
    }

    public static function build()
    {
        self::clearAllTriggers();
        self::createTriggers();
    }

    public static function createTriggers()
    {
        $databases = SmartClients::getSmartDatabases();
        $triggers = self::getTriggers();
        $sql = '';

        if (!$databases) {
            return false;
        }

        foreach ($triggers as $trigger) {
            if (!$trigger['active']) {
                continue;
            }
//            $sql = 'DELIMITER |'."\n";
            $sql = 'CREATE TRIGGER `'.$trigger['name'].'` '.$trigger['event']. ' ' .$trigger['action']. ' ON '.$trigger['table']."\n";
            $sql .= 'FOR EACH ROW'."\n";
            $sql .= 'BEGIN'."\n";
            foreach ($databases as $database) {
                $database = strtolower(str_replace(['-','.'], '_', $database));
                $set_where = [];
                if ($trigger['primary_columns']) {
                    $primary_columns = json_decode($trigger['primary_columns'], true);
                    foreach (array_keys($primary_columns) as $primary_column) {
                        $set_where[] = '`'.$primary_column . '` = OLD.`' . $primary_column .'`';
                    }
                }
                $where = "\n" . 'WHERE ' . implode(' AND ', $set_where) . ";\n";
                switch ($trigger['action']) {
                    case 'UPDATE':
                        if ($trigger['custom_trigger']) {
                            $sql .= str_replace('{database}', $database, $trigger['custom_trigger']);
                        } else {
                            if ($trigger['columns']) {
                                $set_vars = [];
                                $columns = json_decode($trigger['columns'], true);
                                if ($trigger['set_if']) {
                                    foreach (array_keys($columns) as $column) {

                                        if ($trigger['set_if']) {
                                            $sql .= 'IF OLD.`' . $column . '` <> NEW.`' . $column . '` THEN ';
                                        }
                                        $sql .= 'UPDATE ' . $database . '.`' . $trigger['table'] . '` SET `' . $column .
                                            '` = NEW.' . $column;
                                        $sql .= ' WHERE ' . implode(' AND ', $set_where) . ";";
                                        if ($trigger['set_if']) {
                                            $sql .= 'END IF;' . "\n";
                                        }
                                    }

                                }
                            }
                        }
                        break;
                    case 'DELETE':
                        if ($trigger['custom_trigger']) {
                            $sql .= str_replace('{database}', $database, $trigger['custom_trigger']);
                        } else {
                            $sql .= 'DELETE FROM ' . $database . '.' . $trigger['table'];
                            $sql .= $where;
                        }
                        break;
                    case 'INSERT':
                        if ($trigger['custom_trigger']) {
                            $sql .= str_replace('{database}', $database, $trigger['custom_trigger']);
                        } else {
                            $sql .= 'INSERT INTO ' . $database . '.`' . $trigger['table'].'`';

                            $table_columns = self::getColumnTable($trigger['table']);
//                            $insert = [];
//                            foreach ($table_columns as $column) {
//                                $insert[] = '`'.$column.'` = NEW.`'.$column.'`';
//                            }
//                            $keys = ' (`' . implode('`, `', $table_columns) . '`)';
//                            $values = '(' . implode('`, ', array_map(function ($value) {
//                                    return 'NEW.`' . $value;
//                                }, $table_columns)) . '`)';
//
//                            $sql .= implode(', ', $insert) . ";\n";

                            $table_columns = self::getColumnTable($trigger['table']);
                            $keys = ' (`' . implode('`, `', $table_columns) . '`)';
                            $values = '(' . implode('`, ', array_map(function ($value) {
                                    return 'NEW.`' . $value;
                                }, $table_columns)) . '`)';

                            $sql .= $keys . ' VALUES ' . $values . ";\n";
                        }
                        break;
                }
            }
            $sql .= 'END;' . "\n";
            Db::getInstance()->execute($sql);
        }
//        die(var_dump('<pre>',$sql));
        return true;
    }


    public static function getColumnTable($table, $selected = false)
    {
//        $columns = Db::getInstance()->executeS('SELECT `COLUMN_NAME`
//            FROM `INFORMATION_SCHEMA`.`COLUMNS`
//            WHERE `TABLE_SCHEMA`="'._DB_NAME_.'"
//                AND `TABLE_NAME`= "'.$table.'";');
        $columns = Db::getInstance()->executeS('SHOW COLUMNS FROM '.$table.';');

        return array_column($columns, 'Field');
    }

    public static function clearAllTriggers()
    {
        $triggers = Db::getInstance()->executeS("SHOW TRIGGERS;");
        if (!$triggers) {
            return true;
        }

        foreach ($triggers as $trigger) {
            Db::getInstance()->execute('DROP TRIGGER `'. $trigger['Trigger'] .'`;');
        }
    }

    public static function getTriggers($active = true)
    {
        return Db::getInstance()->executeS('SELECT * FROM ' . _DB_PREFIX_ . 'smart_trigger 
            WHERE '. ($active ? '`active` = 1' : 1));
    }

    public static function listTriggers()
    {
        return [
            'ps_accessory' => [
                'action' => ['INSERT', 'DELETE'],
                'event' => ['AFTER'],
            ]
        ];
    }


}