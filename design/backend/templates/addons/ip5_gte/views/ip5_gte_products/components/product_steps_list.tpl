{if $ip5_gte_product_steps}
    {$return_url = $config.current_url|fn_link_attach:"selected_section=ip5_gte"}

    <div class="items-container">
        <div class="table-responsive-wrapper">
            <table class="table table-middle table--relative table-objects table-responsive">
                <thead>
                <tr>
                    <th width="1%"></th>
                    <th>{__("ip5_gte.step_name")}</th>
                    <th class="center" style="width:10%">{__("status")}</th>
                    <th class="right" style="width:13%">{__("tools")}</th>
                </tr>
                </thead>

                <tbody id="ip5_gte_product_steps_tbody"
                       class="cm-sortable"
                       data-ca-sortable="true"
                       data-ca-sortable-handle=".cm-sortable-handle"
                       data-ca-reorder-url="{"ip5_gte_products.reorder?product_id=`$product_data.product_id`"|fn_url}">
                {foreach $ip5_gte_product_steps as $row}
                    <tr class="cm-sortable-row cm-row-status-{$row.status|lower}" data-ca-id="{$row.step_id}">
                        <td class="no-padding-td" width="1%">
                            <span class="handler cm-sortable-handle"></span>
                        </td>

                        <td>{$row.step_name}</td>
                        <td class="center">
                             {include file="common/select_popup.tpl"
                            id=$row.step_id
                            status=$row.status
                            hidden=false
                            object_id_name="step_id"
                            table="ip5_gte_steps"
                            }
                        </td>
                          <input type="hidden"
                                   name="ip5_gte_steps[{$row.step_id}][priority]"
                                   value="{$row.priority|default:0}"
                                   class="input-mini cm-ip5gte-priority"
                                   data-ca-step-id="{$row.step_id}"
                                   style="width: 60px; text-align: center;"
                                   data-ca-update-url="{"ip5_gte_products.update_priority?product_id=`$product_data.product_id`"|fn_url}" />
                        <td class="right nowrap">
                            {capture name="tools_items"}
                                <li>
                                    {include file="common/popupbox.tpl"
                                    id="ip5_gte_update_{$row.step_id}"
                                    href="ip5_gte_products.update?product_id={$product_data.product_id}&step_id={$row.step_id}"
                                    link_text=__("edit")
                                    text=__("edit")|cat:" - "|cat:$row.step_name
                                    act="edit"
                                    no_icon_link=true
                                    }
                                </li>

                                <li class="divider"></li>
                                <li>{btn type="list"
                                    class="cm-confirm cm-ajax cm-post"
                                    text=__("delete")
                                    href="ip5_gte_products.delete?product_id=`$product_data.product_id`&step_id=`$row.step_id`&return_url=`$return_url|escape:url`"
                                    data=["data-ca-target-id" => "update_ip5_gte_list"]}</li>
                            {/capture}
                            {dropdown content=$smarty.capture.tools_items}
                        </td>
                    </tr>
                {/foreach}
                </tbody>
            </table>
        </div>
    </div>
{else}
    <p class="no-items">{__("no_data")}</p>
{/if}

{literal}
<script>
(function(_, $) {
    $(document).ready(function() {
        var $stepList = $('#ip5_gte_product_steps_tbody');
        if ($stepList.length) {
            $stepList.sortable({
                items: '.cm-sortable-row',
                handle: '.cm-sortable-handle',
                update: function(event, ui) {
                    // Собираем позиции всех шагов
                    var steps = [];
                    $stepList.find('.cm-sortable-row').each(function(index) {
                        var step_id = $(this).data('ca-id');
                        steps.push({
                            step_id: step_id,
                            position: index + 1
                        });
                    });

                    $.ceAjax('request', fn_url('ip5_gte_products.update_step_position'), {
                        method: 'post',
                        data: {
                            product_id: {/literal}{$product_data.product_id}{literal},
                            steps: steps
                        },
                        callback: function(response) {
                            // На случай, если редирект не сработал, принудительно перезагружаем страницу
                            window.location.href = fn_url('products.update?product_id={/literal}{$product_data.product_id}{literal}&selected_section=ip5_gte');
                        }
                    });
                }
            });
        }
    });
})(Tygh, Tygh.$);
</script>
{/literal}