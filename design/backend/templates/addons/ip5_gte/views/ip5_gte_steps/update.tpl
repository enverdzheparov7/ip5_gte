<form action="{""|fn_url}" method="post" name="ip5_gte_step_update_form" enctype="multipart/form-data" class="form-horizontal form-edit">
    {if $step.step_id}
        <input type="hidden" name="step_id" value="{$step.step_id}" />
    {/if}

    <div class="control-group">
        <label class="control-label cm-required" for="elm_step_name">{__("ip5_gte.step_name")}:</label>
        <div class="controls">
            <input type="text" name="step_data[step_name]" id="elm_step_name" value="{$step.step_name}" class="input-large" />
        </div>
    </div>

    <div class="control-group">
        <label class="control-label" for="elm_step_position">{__("ip5_gte.position")}:</label>
        <div class="controls">
            <input type="text" name="step_data[position]" id="elm_step_position" value="{$step.position|default:0}" class="input-mini" />
        </div>
    </div>

    {include file="common/select_status.tpl"
        input_name="step_data[status]"
        id="elm_step_status"
        obj_id=$step.step_id
        obj=$step
        hidden=false
    }
   
    <div class="buttons-container">
        {include file="buttons/save_cancel.tpl"
            but_name="dispatch[ip5_gte_steps.update]"
            cancel_action="close"
            save=$step.step_id
        }
    </div>

</form>