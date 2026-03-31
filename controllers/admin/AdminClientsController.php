<?php

require_once _PS_MODULE_DIR_ . 'smarthubpro/classes/SmartTriggers.php';

class AdminClientsController extends ModuleAdminController
{
    public function __construct()
    {
        $this->table = 'smart_clients';
        $this->name = 'smart_clients';
        $this->lang = false;
        $this->className = 'SmartClients';
        $this->list_no_link = false;
        $this->allow_export = false;
        $this->_orderWay = 'DESC';
        $this->bootstrap = true;

        $this->addRowAction('edit');

        parent::__construct();

        $this->fields_list = array(
            'id_smart_clients' => [
                'title' => $this->l('ID'),
                'class' => 'fixed-width-xs',
                'align' => 'text-center',
            ],
            'name' => [
                'title' => $this->l('Имя')
            ],
            'contract_nbr' => [
                'title' => $this->l('Номер договора'),
            ],
            'tarif' => [
                'title' => $this->l('Тариф')
            ],
//            'contract_start_date' => [
//                'title' => $this->l('Дата заключения'),
//                'havingFilter' => true,
//                'type' => 'date',
//            ],
            'contract_end_date' => [
                'title' => $this->l('Оплачено до'),
                'havingFilter' => true,
                'type' => 'date',
            ],
            'tech_domain' => [
                'title' => $this->l('ТехДомен')
            ],
            'domain' => [
                'title' => $this->l('Домен')
            ],
            'active' => [
                'title' => $this->l('On|Off'),
                'align' => 'center',
                'class' => 'fixed-width-xs',
                'callback' => 'printEntityActiveIcon'
            ],
            'name_employee' => [
                'title' => $this->l(''),
                'align' => 'center',
                'remove_onclick' => true,
                'callback' => 'printActionForm',
            ]
        );
    }


    public static function printActionForm($value, $object)
    {
        $html = AdminClientsController::getActions($object);

        return $html;
    }
    public static function getActions($object)
    {
        global $module_info;

        $context = Context::getContext();
        $buttons = [
            [
                'php' => '',
                'name' => 'Индекс .htaccess',
                'icon' => 'refresh',
                '_blank' => 1,
/* готов */     'url' => 'https://'.($object['domain'] ?: $object['tech_domain']).'/smartshop/generate_htaccess.php?token='.SmartShopControl::getToken()
            ],
            [
                'php' => '',
                'name' => 'Индекс robots.txt',
                'icon' => 'code',
                '_blank' => 1,
/* готов */     'url' => 'https://'.($object['domain'] ?: $object['tech_domain']).'/smartshop/generate_robots.php?token='.SmartShopControl::getToken()
            ],
            [
                'php' => '',
                'name' => 'Индекс модулей',
                'icon' => 'exchange',
                '_blank' => 1,
/* готов */     'url' => 'https://'.($object['domain'] ?: $object['tech_domain']).'/smartshop/reindex_modules.php?token='.SmartShopControl::getToken()
            ],
            [
                'php' => '',
                'name' => 'Индекс поиска',
                'icon' => 'search',
                '_blank' => 1,
/* готов */     'url' => 'https://'.($object['domain'] ?: $object['tech_domain']).'/admin264xupz5h/index.php?controller=AdminSearch&action=searchCron&ajax=1&full=1&token=CpXDi7Q4&id_shop=1'
            ],
            [
                'php' => '',
                'name' => 'Индекс фильтров',
                'icon' => 'filter',
                '_blank' => 1,
/* готов */     'url' => 'https://'.($object['domain'] ?: $object['tech_domain']).'/module/amazzingfilter/cron?token=77fe80c438ca6ebc55c9a8df46e8492d&id_shop=1&action=index-all'
            ],
            [
                'php' => 'clear_cache',
                'name' => 'Удалить файлы кэша',
                'icon' => 'trash',
                '_blank' => 1,
/* готов */     'url' => 'https://'.($object['domain'] ?: $object['tech_domain']).'/smartshop/clear_cache.php?token='.SmartShopControl::getToken()
            ],
            [
                'php' => 'clear_cache',
                'name' => 'Карта сайта',
                'icon' => 'refresh',
                '_blank' => 1,
/* готов */     'url' => 'https://'.($object['domain'] ?: $object['tech_domain']).'/modules/sitemappro/cron.php?id_shop=1'
            ],
            ['delimiter' => 1],
            [
                'php' => '',
                'name' => 'Реплицировать файлы',
                'icon' => 'copy',
                '_blank' => 1,
                'url' => 'https://'.($object['domain'] ?: $object['tech_domain']).'/smartshop/clear_cache.php?token='.SmartShopControl::getToken()
            ],
            [
                'php' => '',
                'name' => 'Реплицировать БД',
                'icon' => 'copy',
                '_blank' => 1,
                'url' => 'https://'.($object['domain'] ?: $object['tech_domain']).'/smartshop/clear_cache.php?token='.SmartShopControl::getToken()
            ],
            ['delimiter' => 1],
            [
                'php' => '',
                'name' => 'Выпустить SSL (LetsEncrypt)',
                'icon' => 'certificate',
                '_blank' => 1,
                'url' => 'https://'.($object['domain'] ?: $object['tech_domain']).'/smartshop/clear_cache.php?token='.SmartShopControl::getToken()
            ],
            [
                'php' => '',
                'name' => 'Добавить SSL',
                'icon' => 'upload-alt',
                '_blank' => 1,
                'url' => 'https://'.($object['domain'] ?: $object['tech_domain']).'/smartshop/clear_cache.php?token='.SmartShopControl::getToken()
            ],
            ['delimiter' => 1],
            [
                'php' => '',
                'name' => 'Вкл/выкл домена',
                'icon' => 'exclamation-sign',
                '_blank' => 1,
                'url' => 'https://'.($object['domain'] ?: $object['tech_domain']).'/smartshop/clear_cache.php?token='.SmartShopControl::getToken()
            ],
            [
                'php' => '',
                'name' => 'Удалить домен',
                'icon' => 'trash',
                '_blank' => 1,
                'url' => 'https://'.($object['domain'] ?: $object['tech_domain']).'/smartshop/clear_cache.php?token='.SmartShopControl::getToken()
            ],
        ];

        $html = '<div class="btn-group pull-right">';
        if (is_file(_PS_MODULE_DIR_.'smarthubpro/log/'.($object['domain'] ?: $object['tech_domain']))) {
            $html .= '<a href="'.Tools::getShopDomain().'smarthubpro/log/'.($object['domain'] ?: $object['tech_domain']).'" class="btn btn-default"><i class="icon-folder-open"></i> ЛОГ</a>';
        }
        $html .= '<button class="btn btn-default dropdown-toggle" data-toggle="dropdown"><i class="icon-list"></i> Действия</button>';
        $html .= '<ul class="dropdown-menu">';
        foreach ($buttons as $button) {
            if (isset($button['delimiter'])) {
                $html .= '<li>';
                $html .=    '<hr/>';
                $html .= '</li>';
            } else {
                $html .= '<li>';
                $html .= '<a href="#" 
                            title="'. $button['name'] .'"
                            onclick="confirm_link(
                                \'\', 
                                \''.$button['name'].'?\n\nИмя: '.($object['domain'] ?: $object['tech_domain']).'\',
                                 \'Да\', 
                                 \'Нет\', 
                                \''.$button['url'].'\', 
                                \'#\',
                                '.$button['_blank'].')">
                                <i class="icon-'.$button['icon'].'"></i> 
                            '.$button['name'].'
                         </a>';
                $html .= '</li>';
            }
        }
        $html .= '</ul>';
        $html .= '</div>';

        return $html;
    }
    public static function printEntityActiveIcon($value, $object)
    {
        return $value ? '<span class="list-action-enable action-enabled"><i class="icon-check"></i></span>' : '<span class="list-action-enable action-disabled"><i class="icon-remove"></i></span>';
    }

    public function initPageHeaderToolbar()
    {
        $this->page_header_toolbar_btn['add_new'] = [
            'href' => self::$currentIndex . '&addsmart_clients&token=' . $this->token,
            'desc' => $this->l('Добавить'),
            'icon' => 'process-icon-new',
        ];

        $this->page_header_toolbar_btn['add_new'] = [
            'href' => self::$currentIndex . '&jsonModules=1&token=' . $this->token,
            'desc' => $this->l('Модули'),
            'icon' => 'process-icon-refresh',
        ];

        parent::initPageHeaderToolbar();
    }

    public function renderForm()
    {
        $this->initToolbar();
        $this->initPageHeaderToolbar();


        $this->fields_form = array(
            'legend' => array(
                'title' => $this->l('Клиент'),
            ),
            'input' => array(
                array(
                    'type' => 'hidden',
                    'name' => 'id_smart_clients',
                ),
                array(
                    'label' => $this->l('Название компании'),
                    'name' => 'name',
                    'type' => 'text',
                    'required' => true,
                    'col' => 6,
                ),
                array(
                    'label' => $this->l('Имя сотрудника'),
                    'name' => 'name_employee',
                    'type' => 'text',
                    'col' => 6,
                ),
                array(
                    'label' => $this->l('Телефон'),
                    'name' => 'phone',
                    'type' => 'text',
                    'col' => 6,
                ),
                array(
                    'label' => $this->l('Email'),
                    'name' => 'email',
                    'type' => 'text',
                    'required' => true,
                    'col' => 6,
                ),
                array(
                    'label' => $this->l('Номер договора'),
                    'name' => 'contract_nbr',
                    'type' => 'text',
                    'required' => true,
                    'col' => 6,
                ),
                array(
                    'label' => $this->l('Дата заключения'),
                    'name' => 'contract_start_date',
                    'type' => 'date',
                    'required' => true,
                    'col' => 6,
                ),
                array(
                    'label' => $this->l('Дата окончания'),
                    'name' => 'contract_end_date',
                    'type' => 'date',
                    'required' => true,
                    'col' => 6,
                ),
                array(
                    'label' => $this->l('Технический домен'),
                    'name' => 'tech_domain',
                    'type' => 'text',
                    'required' => true,
                    'col' => 6,
                ),
                array(
                    'label' => $this->l('Основной домен'),
                    'name' => 'domain',
                    'type' => 'text',
                    'col' => 6,
                ),
                array(
                    'label' => $this->l('Тариф'),
                    'name' => 'tarif',
                    'type' => 'text',
                    'col' => 6,
                ),
                array(
                    'label' => $this->l('Арендодатель'),
                    'name' => 'smart_company',
                    'type' => 'text',
                    'col' => 6,
                ),
                array(
                    'type' => 'switch',
                    'label' => $this->l('Активность'),
                    'name' => 'active',
                    'is_bool' => true,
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
                    'type' => 'switch',
                    'label' => $this->l('Кастомные обновления ядра'),
                    'name' => 'custom',
                    'is_bool' => true,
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
            ),
            'submit' => array(
                'title' => $this->l('Save')
            )
        );

//        Media::addJsDef([
//            'trigger' => [
//                'id_trigger' => $this->object->id,
//                'url' => self::$currentIndex,
//                'token' => $this->token,
//            ]
//        ]);


        return parent::renderForm();
    }

    public function postProcess()
    {
        if (Tools::isSubmit('jsonModules')) {
            if (SmartShopControl::generateModuleList()) {
                Tools::redirectAdmin(self::$currentIndex . '&conf=4&token=' . $this->token);
            } else {
                $this->errors[] = 'Ошибка! Индекс модулей закончился ошибкой!';
            }
        }

        return parent::postProcess(true);
    }

    public function setMedia($isNewTheme = false)
    {
        parent::setMedia($isNewTheme = false);
    }
}