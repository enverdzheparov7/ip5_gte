<form action="{""|fn_url}" method="post" id="ip5_gte_add_step_form" class="cm-ajax form-horizontal">
    <input type="hidden" name="result_ids" value="update_ip5_gte_steps_list" />
    <div class="control-group">
        <label class="control-label cm-required" for="elm_step_name_popup">{__("ip5_gte.step_name")}:</label>
        <div class="controls">
            <input type="text" name="step_data[step_name]" id="elm_step_name_popup" class="input-large" />
        </div>
    </div>
    <input type="hidden" name="step_data[position]" id="elm_step_position_popup" value="{$max_position}" class="input-mini" />

    {include file="common/select_status.tpl"
    input_name="step_data[status]"
    id="elm_step_status_popup"
    obj=['status' => 'A']
    hidden=false
    }

    <div class="buttons-container">
        {include file="buttons/save_cancel.tpl"
        but_name="dispatch[ip5_gte_steps.update]"
        but_target_form="ip5_gte_add_step_form"
        save=true
        cancel_action="close"
        but_meta="cm-form-dialog-closer"
        }
    </div>
</form>