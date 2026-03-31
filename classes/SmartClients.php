<?php

class SmartClients extends ObjectModel
{
    public $name;
    public $contract_nbr;
    public $contract_start_date;
    public $contract_end_date;
    public $domain;
    public $tech_domain;
    public $phone;
    public $email;
    public $name_employee;
    public $tarif;
    public $smart_company;
    public $active;
    public $custom;


    public static $definition = array(
        'table' => 'smart_clients',
        'primary' => 'id_smart_clients',
        'fields' => [
            'name' => ['type' => self::TYPE_STRING],
            'name_employee' => ['type' => self::TYPE_STRING],
            'phone' => ['type' => self::TYPE_STRING],
            'email' => ['type' => self::TYPE_STRING],
            'contract_nbr' => ['type' => self::TYPE_STRING],
            'contract_start_date' => ['type' => self::TYPE_DATE],
            'contract_end_date' => ['type' => self::TYPE_DATE],
            'tech_domain' => ['type' => self::TYPE_STRING],
            'domain' => ['type' => self::TYPE_STRING],
            'tarif' => ['type' => self::TYPE_STRING],
            'smart_company' => ['type' => self::TYPE_STRING],
            'active' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
            'custom' => ['type' => self::TYPE_BOOL, 'validate' => 'isBool'],
        ]
    );

    protected $webserviceParameters = array(
        'objectNodeName' => 'smart_client',
        'objectsNodeName' => 'smart_clients',
        'fields' => [
            'name' => ['required' => true],
            'contract_nbr' => ['required' => true],
            'contract_start_date' => ['required' => true],
            'contract_end_date' => ['required' => true],
            'domain' => [],
            'tech_domain' => ['required' => true],
            'phone' => [],
            'email' => [],
            'name_employee' => [],
            'tarif' => [],
            'smart_company' => ['required' => true],
            'active' => [],
            'custom' => [],
        ],
    );

    public static function getSmartClients($active = true)
    {
        return Db::getInstance()->executeS('SELECT * FROM ' . _DB_PREFIX_ . 'smart_clients
            WHERE '. ($active ? '`active` = 1' : 1));
    }

    public static function getSmartDatabases($active = true)
    {
        $dbs = Db::getInstance()->executeS('SELECT * FROM ' . _DB_PREFIX_ . 'smart_clients
            WHERE ' . ($active ? '`active` = 1' : 1));

        $res = [];

        if ($dbs) {
            foreach ($dbs as $db) {
                if ($db['domain']) {
                    $res[] = $db['domain'];
                } else {
                    $res[] = $db['tech_domain'];
                }
            }
        }

        return $res;

    }
}