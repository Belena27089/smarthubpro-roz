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
*
* Don't forget to prefix your containers with your own identifier
* to avoid any conflicts with others containers.
*/

document.addEventListener('DOMContentLoaded', function(){
    if ($('#smart_trigger_form').length) {
        $(document).on('change', '#base_table', function (e) {
            e.preventDefault();
            $.ajax({
                type: 'POST',
                url: trigger.url,
                async: true,
                data: {
                    table_name: $(this).val(),
                    token: token,
                    ajax: 1,
                },
                success: function(columns) {
                    console.log(columns)
                    if (columns) {
                        $tbody = '<tbody>';
                        $.each($.parseJSON(columns), function (i, column) {
                            $tbody += '<tr>';
                            $tbody +=   '<td>';
                            $tbody +=       column;
                            $tbody +=   '</td>';
                            $tbody +=   '<td>';
                            $tbody +=       '<input type="checkbox" name="primary_columns['+column+']" value="">';
                            $tbody +=   '</td>';
                            $tbody +=   '<td>';
                            $tbody +=       '<input type="checkbox" name="columns['+column+']" value="">';
                            $tbody +=   '</td>';
                            $tbody += '</tr>';
                        });
                        $tbody += '</tbody>';
                        $('#column_table tbody').replaceWith($tbody);
                    }
                },
                error: function(XMLHttpRequest, textStatus, errorThrown) {
                    jAlert("TECHNICAL ERROR: \n\nDetails:\nError thrown: " + XMLHttpRequest + "\n" + 'Text status: ' + textStatus);
                }
            });
        })
    }
});