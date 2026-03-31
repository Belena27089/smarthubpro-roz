<?php
/**
 * 2007-2023 PrestaShop
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License (AFL 3.0)
 * that is bundled with this package in the file LICENSE.txt.
 * It is also available through the world-wide-web at this URL:
 * http://opensource.org/licenses/afl-3.0.php
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to license@prestashop.com so we can send you a copy immediately.
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade PrestaShop to newer
 * versions in the future. If you wish to customize PrestaShop for your
 * needs please refer to http://www.prestashop.com for more information.
 *
 *  @author    PrestaShop SA <contact@prestashop.com>
 *  @copyright 2007-2023 PrestaShop SA
 *  @license   http://opensource.org/licenses/afl-3.0.php  Academic Free License (AFL 3.0)
 *  International Registered Trademark & Property of PrestaShop SA
 */
$sql = array();

$sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'smart_product_link` (
    `id_product` int(11) NOT NULL,
    `type` varchar(128) NOT NULL,
    `name` varchar(512) NOT NULL,
    `link` varchar(255) NOT NULL,
    PRIMARY KEY  (`id_product`, `type`, `name`, `link`)
) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8;';

$sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'smart_product_info` (
    `id_product` int(11) NOT NULL,
    `id_warehouse` int(11) NOT NULL,
    `name` varchar(255) NOT NULL,
    `qty` varchar(32) NOT NULL,
    PRIMARY KEY  (`id_product`, `id_warehouse`, `name`, `qty`)
) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8;';

$sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'smart_trigger` (
    `id_smart_trigger` int(11) NOT NULL AUTO_INCREMENT,
    `name` varchar(128) NOT NULL,
    `event` varchar(32) NOT NULL,
    `action` varchar(32) NOT NULL,
    `table` varchar(128) NOT NULL,
    `columns` text,
    `custom_trigger` text,
    `primary_columns` text,
    `set_if` tinyint(1) NOT NULL default 0,
    `active` tinyint(1) NOT NULL default 1,
    PRIMARY KEY  (`id_smart_trigger`)
) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8;';

$sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'smart_clients` (
    `id_smart_clients` int(11) NOT NULL AUTO_INCREMENT,
    `name` varchar(128) NOT NULL,
    `contract_nbr` varchar(32) NOT NULL,
    `contract_start_date` date,
    `contract_end_date` date,
    `domain` varchar(128) NOT NULL,
    `phone` varchar(128) NOT NULL,
    `email` varchar(128) NOT NULL,
    `name_employee` varchar(128) NOT NULL,
    `tech_domain` varchar(128) NOT NULL,
    `tarif` varchar(128) NOT NULL,
    `smart_company` varchar(128) NOT NULL,
    `active` tinyint(1) NOT NULL default 1,
    `custom` tinyint(1) NOT NULL default 0,
    PRIMARY KEY  (`id_smart_clients`)
) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8;';

foreach ($sql as $query) {
    if (Db::getInstance()->execute($query) == false) {
        return false;
    }
}
