{if $steps}
    {* DnD только для менеджера шагов *}
    <div class="items-container">
        <div class="table-responsive-wrapper longtap-selection">
            <table class="table table-middle table--relative table-objects table-responsive">
                <thead>
                <tr>
                    <th width="1%"></th>
                    <th width="38%">{__("ip5_gte.step_name")}</th>
                    <th width="22%">{__("ip5_gte.owner")}</th>
                    <th width="10%" class="center">{__("status")}</th>
                    <th width="13%" class="right">{__("tools")}</th>
                </tr>
                </thead>

                <tbody id="ip5_gte_steps_tbody" class="cm-sortable" data-ca-sortable="true" data-ca-sortable-handle=".cm-sortable-handle" data-ca-reorder-url="{"ip5_gte_steps.reorder"|fn_url}">
                    {foreach $steps as $s}
                        <tr class="cm-row-status-{$s.status|lower} cm-sortable-row" data-ca-id="{$s.step_id}">
                            <td class="no-padding-td" width="1%">
                                <span class="handler cm-sortable-handle"></span>
                            </td>
                            <td>{$s.step_name}</td>
                            <td>
                                {if $s.owner_product_id}
                                    <a href="{"products.update?product_id=`$s.owner_product_id`&selected_section=ip5_gte"|fn_url}" target="_blank">
                                        {$s.owner_product|default:"#`$s.owner_product_id`"}
                                    </a>
                                {else}
                                    <span class="muted">{__("ip5_gte.global_step")}</span>
                                {/if}
                            </td>
                            <td class="center">
                                {include file="common/select_popup.tpl"
                                id=$s.step_id
                                status=$s.status
                                hidden=false
                                object_id_name="step_id"
                                table="ip5_gte_steps"
                                }
                            </td>
                            <td class="right nowrap">
                                {capture name="tools_items"}
                                   <li>{include file="common/popupbox.tpl"
                                        id="edit_step_count_`$s.step_id`"
                                        text=__("edit")
                                        link_text=__("edit")
                                        act="link"
                                        href="ip5_gte_steps.update?step_id=`$s.step_id`"
                                        content=""
                                        link_class="cm-dialog-opener"
                                    }</li>
                                    <li class="divider"></li>
                                    <li>{btn type="list" class="cm-confirm" text=__("delete") href="ip5_gte_steps.delete?step_id=`$s.step_id`" method="POST"}</li>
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
