{* Попап добавления/редактирования шага (поведение как в product_bundles) *}
{script src="js/tygh/tabs.js"}
{script src="js/addons/ip5_gte/backend/func.js"}

{assign var="sid" value=$item.step_id|default:0}
{assign var="dlg" value=$ip5_gte_dialog_suffix|default:$sid}

{$allow_save = fn_check_view_permissions("ip5_gte_products.update", "POST")}
{$product_id = $product_id|default:0}
{$tabs_count = 2}
{$return_url = $config.current_url|fn_link_attach:"selected_section=ip5_gte"}
{$picker_id = "ip5_gte_picker_`$dlg`_"}

<div class="content-ip5-gte" id="content_group_ip5_gte_{$dlg}">
    <form action="{""|fn_url}"
          method="post"
          name="ip5_gte_product_step_form"
          id="ip5_gte_product_step_form_{$dlg}"
          class="form-horizontal form-edit cm-ajax {if !$allow_save}cm-hide-inputs{/if}"
          data-ca-ip5gte-suffix="{$dlg}"
          enctype="multipart/form-data">

        <input type="hidden" class="cm-no-hide-input" name="fake" value="1" />
        <input type="hidden" class="cm-no-hide-input" name="product_id" value="{$product_id}" />
        <input type="hidden" class="cm-no-hide-input" name="result_ids" value="update_ip5_gte_list" />
        {if $item.step_id}
            <input type="hidden" name="step_id_old" value="{$item.step_id}" class="cm-no-hide-input" />
        {/if}

        <div class="tabs cm-j-tabs tabs--enable-fill tabs--count-{$tabs_count}">
            <ul class="nav nav-tabs">
                <li id="tab_ip5_gte_general_{$dlg}_{$sid}" class="cm-js active"><a>{__("general")}</a></li>
                <li id="tab_ip5_gte_products_{$dlg}_{$sid}" class="cm-js"><a>{__("products")}</a></li>
            </ul>
        </div>

        <div class="cm-tabs-content" id="tabs_content_{$dlg}_{$sid}">
            <fieldset>
                {* ===== Общее ===== *}
                <div id="content_tab_ip5_gte_general_{$dlg}_{$sid}">
                    {if !$item.step_id}
                        <div class="control-group">
                            <label class="control-label">{__("ip5_gte.source")}:</label>
                            <div class="controls">
                                <label class="radio inline">
                                    <input type="radio" name="ip5_gte_step[mode]" value="new" checked="checked" />
                                    {__("create")}
                                </label>
                                <label class="radio inline">
                                    <input type="radio" name="ip5_gte_step[mode]" value="existing" />
                                    {__("ip5_gte.select_from_list")}
                                </label>
                            </div>
                        </div>

                        <div class="control-group ip5-gte-mode ip5-gte-mode-new">
                            <label class="control-label cm-required" for="elm_ip5_gte_new_name">{__("ip5_gte.step_name")}:</label>
                            <div class="controls">
                                <input type="text" name="ip5_gte_step[new_step_name]" id="elm_ip5_gte_new_name" value="" class="input-large" />
                                <label class="checkbox inline m-l">
                                    <input type="checkbox" name="ip5_gte_step[only_this_product]" value="Y" checked="checked" />
                                    {__("ip5_gte.only_this_product")}
                                </label>
                            </div>
                        </div>

                        <div class="control-group ip5-gte-mode ip5-gte-mode-existing hidden">
                            <label class="control-label" for="elm_ip5_gte_step">{__("ip5_gte.step_name")}:</label>
                            <div class="controls">
                                <select name="ip5_gte_step[step_id]" id="elm_ip5_gte_step">
                                    {foreach $steps_global as $s}
                                        {assign var=is_used_id   value=($s.step_id|in_array:$ip5_gte_used_steps)}
                                        {assign var=is_used_name value=($s.step_name|in_array:$ip5_gte_used_step_names)}
                                        <option value="{$s.step_id}" {if $is_used_id || $is_used_name}disabled="disabled"{/if}>
                                            {$s.step_name} — {__("ip5_gte.global_step")}
                                            {if $is_used_id || $is_used_name} ({__("ip5_gte.already_added")}){/if}
                                        </option>
                                    {/foreach}
                                </select>
                            </div>
                        </div>
                    {else}
                        <div class="control-group">
                            <label class="control-label">{__("ip5_gte.step_name")}:</label>
                            <div class="controls"><strong>{$item.step_name}</strong></div>
                        </div>
                    {/if}
                </div>

                {* ===== Товары ===== *}
                <div id="content_tab_ip5_gte_products_{$dlg}_{$sid}">
                    {if fn_check_permissions('products', 'get_products_list', 'admin')}
                        {include file="common/subheader.tpl" title=__("add_products")}
                        {include file="views/products/components/picker/picker.tpl"
                        multiple=true
                        select_group_class="btn-toolbar"
                        display="options"
                        advanced_picker_id=$picker_id
                        select_class="cm-object-product-add--ip5-gte-products"
                        aoc=true
                        additional_query_params="product_type=P&aoc={'YesNo::YES'|enum}&any_variation={'YesNo::YES'|enum}{if $product_id}&exclude_pid={$product_id}{/if}&status=A"
                        segment="ip5_gte"
                        }
                        <div id="ip5_gte_items_add_{$dlg}_{$sid}" class="hidden"></div>
                    {/if}

                    {assign var="_items" value=$ip5_gte_items[$item.step_id]|default:[]}
                    <div class="table-responsive-wrapper">
                        <table class="table table-middle">
                            <thead>
                            <tr>
                                <th style="width:40px;"></th>
                                <th>{__("product")}</th>
                                <th class="center" style="width:80px;">{__("quantity")}</th>
                                <th class="center" style="width:120px;">{__("ip5_gte.priority")}</th>
                                <th class="center" style="width:90px;">{__("tools")}</th>
                            </tr>
                            </thead>

                            {* важно: id нужен, если у вас есть JS, который добавляет строки динамически *}
                            <tbody id="ip5_gte_items_tbody_{$dlg}_{$sid|default:0}" class="cm-sortable" data-ca-sortable="true" data-ca-edit-url="{"products.update?product_id="|fn_url}">
                                {foreach from=$_items key=lp_id item=pr}
                                    <tr data-ca-linked-product-id="{$lp_id}" data-pid="{$lp_id}">
                                        {*<td class="nowrap"><i class="icon-drag cm-sortable-handle hand" title="11111{__("sort")}"></i></td>*}
                                        <td class="no-padding-td" width="1%">
                                            <span class="handler cm-sortable-handle"></span>
                                        </td>

                                        <td><a href="{"products.update?product_id=`$lp_id`"|fn_url}" target="_blank">{fn_get_product_name($lp_id, $smarty.const.DESCR_SL)}</a></td>
                                        <td class="center">{$ip5_gte_stock[$lp_id]|default:0}</td>
                                        <td class="center"><input type="text" name="ip5_gte_items[{$item.step_id|default:0}][{$lp_id}][priority]" class="input-mini center" value="{$pr.priority|default:0}" /></td>
                                        <td class="center nowrap">{capture name="tools_list"}<li>{btn type="list" text=__("delete") class="cm-confirm" data=["data-ca-ip5gte-delete"=>"row"]}</li>{/capture}{dropdown content=$smarty.capture.tools_list class="dropleft"}</td>
                                    </tr>
                                {/foreach}

                                <tr class="no-items-row" {if $_items}style="display:none"{/if}>
                                    <td colspan="5" class="no-items">{__("no_items")}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                </div>

            </fieldset>
        </div>

        <div class="buttons-container">
            {capture name="buttons"}
                {if !$item.step_id}
                    {include file="buttons/save_cancel.tpl"
                    but_role="submit-link"
                    but_target_form="ip5_gte_product_step_form_`$dlg`"
                    but_name="dispatch[ip5_gte_products.update]"
                    is_js="Y"
                    cancel_action="close"
                    but_meta="cm-form-dialog-closer"
                    }
                {else}
                    {if "ULTIMATE"|fn_allowed_for && !$allow_save}
                        {assign var="hide_first_button" value=true}
                        {assign var="hide_second_button" value=true}
                    {/if}
                    {include file="buttons/save_cancel.tpl"
                    but_name="dispatch[ip5_gte_products.update]"
                    but_role="submit-link"
                    but_target_form="ip5_gte_product_step_form_`$dlg`"
                    hide_first_button=$hide_first_button
                    hide_second_button=$hide_second_button
                    save=$item.step_id
                    is_js="Y"
                    cancel_action="close"
                    but_meta="cm-form-dialog-closer"
                    }
                {/if}
            {/capture}
            {$smarty.capture.buttons nofilter}
        </div>

    </form>
    <!--content_group_ip5_gte_{$dlg}--></div>

{literal}
    <script>
        (function(_, $){
            // Переключатель «Создать/Выбрать из списка»
            function switchMode(mode){
                var $name = $('#elm_ip5_gte_new_name');
                var $sel  = $('#elm_ip5_gte_step');
                $('.ip5-gte-mode').addClass('hidden');
                $('.ip5-gte-mode-' + mode).removeClass('hidden');
                if (mode === 'new') {
                    $name.prop('disabled', false).addClass('cm-required');
                    $sel.prop('disabled', true);
                } else {
                    $name.prop('disabled', true).removeClass('cm-required').val('');
                    $sel.prop('disabled', false);
                }
            }
            $(function(){
                switchMode($('input[name="ip5_gte_step[mode]"]:checked').val() || 'new');
            });
            $(document).on('change', 'input[name="ip5_gte_step[mode]"]', function(){
                switchMode($(this).val());
            });
        })(Tygh, Tygh.$);
    </script>
{/literal}