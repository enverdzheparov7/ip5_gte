{script src="js/addons/ip5_gte/backend/func.js"}
{script src="js/tygh/tabs.js"}

{$hide_controls = !$product_data.company_id}

<div id="content_ip5_gte" class="cm-hide-save-button {if $selected_section !== "ip5_gte"}hidden{/if}">
    {if !$hide_controls}
        <div class="clearfix">
            <div class="pull-right">
                {btn
                type="list"
                icon="icon-plus"
                text="+ {__("ip5_gte.add_step")}"
                class="cm-ajax cm-dialog-opener btn btn-primary"
                href="ip5_gte_products.update?product_id=`$product_data.product_id`"
                data=[
                "data-ca-target-id"    => "ip5_gte_edit_dialog",
                "data-ca-dialog-title" => __("ip5_gte.add_step"),
                "data-ca-dialog-class" => "object-container ui-dialog--size-large",
                "data-ca-width"        => "1000"
                ]
                }
                <div id="ip5_gte_edit_dialog" class="hidden"
                     data-ca-dialog-class="object-container ui-dialog--size-large"
                     data-ca-width="1000"></div>
            </div>
        </div>
        <br/>
    {/if}

    <form action="{""|fn_url}" method="post" name="manage_ip5_gte_form" class="form-horizontal form-edit cm-ajax" id="manage_ip5_gte_form">
        <div id="update_ip5_gte_list">
            {include file="addons/ip5_gte/views/ip5_gte_products/components/product_steps_list.tpl"}
            <!--update_ip5_gte_list--></div>
    </form>
<!--content_ip5_gte--></div>

