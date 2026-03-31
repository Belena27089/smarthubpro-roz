<?php

class AdminWarehousesControllerCore extends AdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        $this->table = 'warehouse';
        $this->className = 'Warehouse';
        $this->lang = false;

        parent::__construct();

        $this->addRowAction('edit');
        $this->addRowAction('delete');

        if (!Tools::getValue('realedit')) {
            $this->deleted = false;
        }

        $this->bulk_actions = [
            'delete' => ['text' => $this->trans('Delete selected', [], 'Admin.Actions'), 'confirm' => $this->trans('Delete selected items?', [], 'Admin.Notifications.Warning')],
        ];

        $this->fields_list = [
            'id_warehouse' => [
                'title' => $this->trans('ID', [], 'Admin.Global'),
                'align' => 'center',
                'class' => 'fixed-width-xs',
            ],
            'name' => [
                'title' => $this->trans('Name', [], 'Admin.Global'),
                'filter_key' => 'a!name',
            ],
            'reference' => [
                'title' => $this->trans('ISO code', [], 'Admin.International.Feature'),
                'align' => 'center',
                'class' => 'fixed-width-xs',
            ]
        ];
    }

    public function initPageHeaderToolbar()
    {
        if ($this->display === null || $this->display === 'list') {
            $this->page_header_toolbar_btn['new_state'] = [
                'href' => self::$currentIndex . '&addwarehouse&token=' . $this->token,
                'desc' => $this->trans('Добавить склад', [], 'Admin.International.Feature'),
                'icon' => 'process-icon-new',
            ];
        }

        parent::initPageHeaderToolbar();
    }

    public function renderForm()
    {
        // display multistore information message if multistore is used
        if ($this->isMultistoreEnabled()) {
            $this->informations[] = $this->trans(
                'Note that this feature is available in all shops context only. It will be added to all your stores.',
                [],
                'Admin.Notifications.Info'
            );
        }

        $this->fields_form = [
            'legend' => [
                'title' => $this->trans('States', [], 'Admin.International.Feature'),
                'icon' => 'icon-globe',
            ],
            'input' => [
                [
                    'type' => 'text',
                    'label' => $this->trans('Name', [], 'Admin.Global'),
                    'name' => 'name',
                    'maxlength' => 45,
                    'required' => true,
                ],
                [
                    'type' => 'text',
                    'label' => $this->trans('Reference', [], 'Admin.Global'),
                    'name' => 'reference',
                ],
                [
                    'type' => 'hidden',
                    'name' => 'id_address',
                    'default_value' => 0,
                ],
                [
                    'type' => 'hidden',
                    'name' => 'id_currency',
                    'default_value' => (int) Configuration::get('PS_CURRENCY_DEFAULT'),
                ],
                [
                    'type' => 'hidden',
                    'name' => 'management_type',
                ],
                [
                    'type' => 'hidden',
                    'name' => 'id_employee',
                ]
            ],
            'submit' => [
                'title' => $this->trans('Save', [], 'Admin.Actions'),
            ],
        ];

        return parent::renderForm();
    }

    public function postProcess()
    {
        if (isset($_POST['id_address']) && !$_POST['id_address'])
            $_POST['id_address'] = 0;

        if (isset($_POST['id_currency']) && !$_POST['id_currency'])
            $_POST['id_currency'] = (int) Configuration::get('PS_CURRENCY_DEFAULT');

        if (isset($_POST['management_type']) && !$_POST['management_type'])
            $_POST['management_type'] = 'WA';

        if (isset($_POST['id_employee']) && !$_POST['id_employee'])
            $_POST['id_employee'] = Context::getContext()->employee->id;

        parent::postProcess();
    }
}
