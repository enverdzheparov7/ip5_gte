{script src="js/addons/ip5_gte/backend/func.js"}

{capture name="mainbox"}
    <form action="{""|fn_url}" method="post" name="manage_ip5_gte_steps_form" id="manage_ip5_gte_steps_form" class="form-horizontal form-edit cm-ajax">
        <div id="update_ip5_gte_steps_list">
            {include file="addons/ip5_gte/views/ip5_gte_steps/components/steps_table.tpl" steps=$steps}
        </div>
    </form>
{/capture}

{capture name="adv_buttons"}
    {capture name="add_new_picker"}
        {include file="addons/ip5_gte/views/ip5_gte_steps/components/form.tpl"}
    {/capture}

    {include file="common/popupbox.tpl" id="ip5_gte_add_step_dialog" text=__("ip5_gte.add_step") content=$smarty.capture.add_new_picker title=__("ip5_gte.add_step") link_text=__("ip5_gte.add_step") act="general" icon="icon-plus" link_class="btn-primary"}
{/capture}

{include file="common/mainbox.tpl" title=__("ip5_gte.steps") content=$smarty.capture.mainbox adv_buttons=$smarty.capture.adv_buttons buttons=$smarty.capture.buttons}
