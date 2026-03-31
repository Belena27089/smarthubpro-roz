{extends file="helpers/form/form.tpl"}
{block name="field"}
{if $input.type == 'check_columns'}
    <div class="col-lg-8">
        <table class="table" id="column_table">
            <thead>
                <tr>
                    <th>
                        Название колонки
                    </th>
                    <th>
                        Primary (UPDATE)
                    </th>
                    <th>
                        Обновлять
                    </th>
                </tr>
            </thead>
            <tbody>
                {if $input.values}
                    {foreach from=$input.values item=column}
                        <tr>
                            <td>
                                {$column.name}
                            </td>
                            <td>
                                <input type="checkbox" name="primary_columns[{$column.name}]" value="" {if $column.primary}checked="checked"{/if}>
                            </td>
                            <td>
                                <input type="checkbox" name="columns[{$column.name}]" value="" {if $column.update}checked="checked"{/if}>
                            </td>
                        </tr>
                    {/foreach}
                {/if}
            </tbody>
        </table>
    </div>
{else}
    {$smarty.block.parent}
{/if}
{/block}