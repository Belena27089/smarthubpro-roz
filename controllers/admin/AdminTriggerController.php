<?php

class AdminTriggerController extends ModuleAdminController
{
    public function __construct()
    {
        $this->table = 'smart_trigger';
        $this->name = 'smart_trigger';
        $this->lang = false;
        $this->className = 'SmartTriggers';
        $this->list_no_link = false;
        $this->addRowAction('edit');
        $this->addRowAction('delete');
        $this->allow_export = false;
        $this->_orderWay = 'DESC';
        $this->bootstrap = true;

        parent::__construct();

        $this->fields_list = array(
            'id_smart_trigger' => [
                'title' => $this->l('ID'),
                'class' => 'fixed-width-xs',
                'align' => 'text-center',
            ],
            'name' => [
                'title' => $this->l('Имя')
            ],
            'action' => [
                'title' => $this->l('Триггер')
            ],
            'event' => [
                'title' => $this->l('Событие')
            ],
            'table' => [
                'title' => $this->l('Таблица')
            ],
            'active' => [
                'title' => $this->trans('Активный', [], 'Admin.International.Feature'),
                'align' => 'center',
                'class' => 'fixed-width-xs',
                'callback' => 'printEntityActiveIcon'
            ]
        );
    }

    public static function printEntityActiveIcon($value, $object)
    {
        return $value ? '<span class="list-action-enable action-enabled"><i class="icon-check"></i></span>' : '<span class="list-action-enable action-disabled"><i class="icon-remove"></i></span>';
    }

    public function initPageHeaderToolbar()
    {
        $this->page_header_toolbar_btn['reindex'] = [
            'href' => self::$currentIndex . '&reindex_trigger=1&token=' . $this->token,
            'desc' => $this->l('Пересоздать'),
            'icon' => 'process-icon-refresh',
        ];
        $this->page_header_toolbar_btn['add_new'] = [
            'href' => self::$currentIndex . '&addsmart_trigger&token=' . $this->token,
            'desc' => $this->l('Добавить'),
            'icon' => 'process-icon-new',
        ];

        parent::initPageHeaderToolbar();
    }

    public function renderForm()
    {
        if (!$this->loadObject(true)) {
            if (Validate::isLoadedObject($this->object)) {
                $this->display = 'edit';
            } else {
                $this->display = 'add';
            }
        }

        $this->initToolbar();
        $this->initPageHeaderToolbar();

        $request = new RequestSql();
        $tables = $result_table = [];
        foreach ($request->getTables() as $table) {
            $tables[] = [
                'id' => $table,
                'name' => $table
            ];
        }

        $actions = [
            ['id' => 'DELETE', 'name' => 'DELETE'],
            ['id' => 'UPDATE', 'name' => 'UPDATE'],
            ['id' => 'INSERT', 'name' => 'INSERT'],
        ];
        $events = [
            ['id' => 'AFTER', 'name' => 'AFTER'],
            ['id' => 'BEFORE', 'name' => 'BEFORE'],
        ];

        $columns = $primary = [];
        if ($this->loadObject(true)) {
            $table_columns = [];
            $update_columns = [];
            $primary_colunms = [];
            if (Validate::isLoadedObject($this->object)) {
                if ($this->object->table)
                    $table_columns = SmartTriggers::getColumnTable($this->object->table);

                if ($this->object->columns) {
                    $cols = json_decode($this->object->columns, true);
                    if ($cols)
                        $update_columns = array_keys($cols);
                }

                if ($this->object->primary_columns) {
                    $prs = json_decode($this->object->primary_columns, true);
                    if ($prs)
                        $primary_colunms = array_keys($prs);
                }


                if ($table_columns) {
                    foreach ($table_columns as $table_column) {
                        $result_table[] = [
                            'name' => $table_column,
                            'primary' => (in_array($table_column, $primary_colunms) ? 1 : 0),
                            'update' => (in_array($table_column, $update_columns) ? 1 : 0)
                        ];
                    }
                }
            }
        }

        $this->fields_form = array(
            'legend' => array(
                'title' => $this->l('Trigger'),
            ),
            'input' => array(
                array(
                    'type' => 'hidden',
                    'name' => 'id_smart_trigger',
                ),
                array(
                    'label' => $this->l('Название'),
                    'name' => 'name',
                    'type' => 'text',
                    'required' => true,
                    'col' => 6,
                ),
                array(
                    'label' => $this->l('Событие'),
                    'name' => 'event',
                    'id' => 'event',
                    'type' => 'select',
                    'required' => true,
                    'options'  => [
                        'query' => $events,
                        'id' => 'id',
                        'name' => 'name',
                    ]
                ),
                array(
                    'label' => $this->l('Действие'),
                    'name' => 'action',
                    'id' => 'action',
                    'type' => 'select',
                    'required' => true,
                    'options'  => [
                        'query' => $actions,
                        'id' => 'id',
                        'name' => 'name',
                    ]
                ),
                array(
                    'label' => $this->l('Таблица'),
                    'name' => 'table',
                    'id' => 'base_table',
                    'type' => 'select',
                    'required' => true,
                    'options'  => [
                        'query' => $tables,
                        'id' => 'id',
                        'name' => 'name',
                        'default' => [
                            'label' => $this->l('Не выбрано'),
                            'value' => ''
                        ]
                    ]
                ),
                array(
                    'label' => $this->l('Столбцы'),
                    'name' => 'columns',
                    'id' => 'columns',
                    'type' => 'check_columns',
                    'values'  => $result_table
                ),

                array(
                    'type' => 'switch',
                    'label' => $this->l('Проверка на изменение'),
                    'desc' => 'только при UPDATE',
                    'name' => 'set_if',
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
                    'label' => $this->l('Ручной триггер'),
                    'name' => 'custom_trigger',
                    'type' => 'textarea',
                    'required' => false,
                    'desc' => $this->l('Указание {database} обязательно'),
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



            ),
            'submit' => array(
                'title' => $this->l('Save')
            )
        );

        Media::addJsDef([
            'trigger' => [
                'id_trigger' => $this->object->id,
                'url' => self::$currentIndex,
                'token' => $this->token,
            ]
        ]);


        return parent::renderForm();
    }

    public function postProcess()
    {
        if (isset(Tools::getAllValues()['ajax'])) {
            if (isset(Tools::getAllValues()['table_name'])) {
                die(json_encode(SmartTriggers::getColumnTable(Tools::getAllValues()['table_name'])));
            }
        } elseif (Tools::isSubmit('reindex_trigger')) {
            SmartTriggers::build();
            Tools::redirectAdmin(self::$currentIndex . '&conf=4&token=' . $this->token);
        } elseif (Tools::isSubmit('submitAddsmart_trigger')) {
            $post = Tools::getAllValues();

            if (!$_POST['name']) {
                $_POST['name'] = $_POST['action'].'_'.$_POST['event'].'_'.$_POST['table'];
            }
//            $_POST['active'] = 1;
            $id_smart_trigger = $post['id_smart_trigger'];
            $trigger = new SmartTriggers($id_smart_trigger);
            $this->copyFromPost($trigger, 'smart_trigger');

            if (isset($post['columns'])) {
                $trigger->columns = json_encode($trigger->columns);
            } else {
                $trigger->columns = '';
            }

            if (isset($post['primary_columns'])) {
                $trigger->primary_columns = json_encode($trigger->primary_columns);
            } else {
                $trigger->primary_columns = '';
            }
            $trigger->save();
            SmartTriggers::build();



            if ($id_smart_trigger) {
                Tools::redirectAdmin(self::$currentIndex . '&conf=4&token=' . $this->token);
            } else {
                Tools::redirectAdmin(self::$currentIndex . '&conf=3&token=' . $this->token);
            }


        } else {
            parent::postProcess(true);
        }
    }

    public function setMedia($isNewTheme = false)
    {
        parent::setMedia($isNewTheme = false);

//        $this->addJqueryUI(['ui.widget', 'ui.datepicker']);
//        $this->addJqueryPlugin(array('select2','autocomplete'));
    }
}