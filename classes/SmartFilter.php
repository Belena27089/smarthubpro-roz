<?php

class SmartFilter extends ObjectModel
{
    public $template_name;
    public $additional_settings;
    public $template_controller;
    public $template_filters;
    public $active;
    public $data;
    public $id_shop;




    public static $definition = array(
        'table' => 'af_templates',
        'primary' => 'id_template',
        'multishop' => false,
        'multilang' => true,
        'fields' => [
            'template_name' => [],
            'additional_settings' => [],
            'template_controller' => ['required' => true],
            'template_filters' => ['required' => true],
            'active' => ['required' => true],
            'id_shop' => [],
            'data' => ['lang' => true, 'required' => true],
        ],
    );

    protected $webserviceParameters = array(
        'objectMethods' => array(
//            'update' => 'updateWs',
//            'add' => 'addWs',
//            'delete' => 'deleteWs',
        ),
        'objectNodeName' => 'smart_filters',
        'objectsNodeName' => 'smart_filters',
        'fields' => [
            'template_name' => [],
            'additional_settings' => [],
            'template_controller' => ['required' => true],
            'template_filters' => ['required' => true],
            'active' => ['required' => true],
            'id_shop' => [],
            'data' => ['required' => true],
        ],
    );

    public function deleteWs($null_values = false)
    {
        $path = explode('/', $_SERVER['REDIRECT_URL']);
        $id_criterion_group = end($path);
        $criterionGroupClass = new CriterionGroup($id_criterion_group, 2);
        if (!Validate::isLoadedObject($criterionGroupClass)) {
            return false;
        }

        return $criterionGroupClass->delete();
    }

    public function addWs($null_values = false)
    {
        $group = [
            'price', //цена
            'subcategory', //Подкатегории
            'manufacturer', //Производитель
            'width', //Ширина
            'height', //Высота
            'depth', //Глубина
            'weight', //Вес
//            'feature' //Свойства
        ];

        $type_filter = array(
            3 => 'Links', //Ссылка
            4 => 'Checkboxes', //Чекбокс
            5 => 'Slider', //Слайдер
        );

        $sort_by = [
            'alphabetic',
            'numeric',
        ];

        $criterionGroupClass = new CriterionGroup(false, $this->id_search);
//die(var_dump('<pre>',$this));

            $criterionGroupClass->name = $this->name;

        if (in_array($this->criterion_group_type, $group)) {
            $this->id_criterion_group_linked = 0;
            $this->sort_by = 'position';
            $this->sort_way = 'ASC';
            $criterionGroupClass->criterion_group_type = 0;
        } else {
            $criterionGroupClass->sort_by = $this->sort_by;
            $criterionGroupClass->sort_way = $this->sort_way;
            $criterionGroupClass->criterion_group_type = $this->criterion_group_type;
        }

        $criterionGroupClass->id_criterion_group_linked = 0;
        $criterionGroupClass->is_multicriteria = $this->is_multicriteria;

        switch ($this->criterion_group_type) {
            case 'subcategory':
                $this->display_type = 3;
                $criterionGroupClass->is_multicriteria = 0;
                break;
            case 'manufacturer':
                $this->display_type = 4;
                $criterionGroupClass->is_multicriteria = 1;
                break;
            case 'price':
            case 'width':
            case 'height':
            case 'depth':
            case 'weight':
                $this->display_type = 5;
                $criterionGroupClass->range_nb = $this->range_nb;
                $criterionGroupClass->is_multicriteria = 0;
                break;
            case 'feature':
                $criterionGroupClass->display_type = $this->display_type;
                $criterionGroupClass->id_criterion_group_linked = $this->id_criterion_group_linked;
                $criterionGroupClass->range_nb = $this->range_nb;
                break;
        }

        $criterionGroupClass->display_type = $this->display_type;
        $criterionGroupClass->position = $this->position;
        $criterionGroupClass->visible = $this->visible;;
        $criterionGroupClass->save();

        $this->id = $criterionGroupClass->id;

        return true;
    }

    public function updateWs($null_values = false)
    {
        $group = [
            'price', //цена
            'subcategory', //Подкатегории
            'manufacturer', //Производитель
            'width', //Ширина
            'height', //Высота
            'depth', //Глубина
            'weight', //Вес
//            'feature' //Свойства
        ];

        $type_filter = array(
            3 => 'Links', //Ссылка
            4 => 'Checkboxes', //Чекбокс
            5 => 'Slider', //Слайдер
        );

        $sort_by = [
            'alphabetic',
            'numeric',
        ];


        $id_criterion_group = $this->id;

        if ($id_criterion_group) {
            $criterionGroupClass = new CriterionGroup($id_criterion_group, $this->id_search);
            if (Validate::isLoadedObject($criterionGroupClass)) {

                $criterionGroupClass->name = $this->name;


                if (in_array($this->criterion_group_type, $group)) {
                    $this->id_criterion_group_linked = 0;
                    $this->sort_by = 'position';
                    $this->sort_way = 'ASC';
                    $criterionGroupClass->is_multicriteria = 0;
                } else {
                    $criterionGroupClass->sort_by = $this->sort_by;
                    $criterionGroupClass->sort_way = $this->sort_way;
                    $criterionGroupClass->criterion_group_type = $this->criterion_group_type;
                }

                $criterionGroupClass->id_criterion_group_linked = 0;
                $criterionGroupClass->is_multicriteria = $this->is_multicriteria;

                switch ($this->criterion_group_type) {
                    case 'subcategory':
                        $this->display_type = 3;
                        $criterionGroupClass->is_multicriteria = 0;
                        break;
                    case 'manufacturer':
                        $this->display_type = 4;
                        $criterionGroupClass->is_multicriteria = 1;
                        break;
                    case 'price':
                    case 'width':
                    case 'height':
                    case 'depth':
                    case 'weight':
                        $this->display_type = 5;
                        $criterionGroupClass->range_nb = $this->range_nb;
                        $criterionGroupClass->is_multicriteria = 0;
                        break;
                    case 'feature':
                        $criterionGroupClass->display_type = $this->display_type;
                        $criterionGroupClass->id_criterion_group_linked = $this->id_criterion_group_linked;
                        $criterionGroupClass->range_nb = $this->range_nb;
                        break;
                }

                $criterionGroupClass->display_type = $this->display_type;
                $criterionGroupClass->position = $this->position;
                $criterionGroupClass->visible = $this->visible;
                $criterionGroupClass->save();
            }
        }

        return true;
    }


}