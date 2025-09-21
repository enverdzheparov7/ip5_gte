(function (_, $) {

    /*** ===== Drag&Drop сортировка списка шагов (вкладка товара и менеджер шагов) ===== ***/
    function initSortable($tbody) {
        if (!$tbody.length || $tbody.data('ip5GteSortableInited')) return;

        $tbody.sortable({
            items: '> tr:not(.no-items-row)',
            handle: '.cm-sortable-handle',
            axis: 'y',
            tolerance: 'pointer',
            helper: 'clone',
            stop: function () {
                if ((($tbody.attr('id') || '')).indexOf('ip5_gte_items_tbody_') === 0) {
                    renumberItemPriorities($tbody);   // <— ключевая строка
                } else {
                    sendOrder($tbody);
                }
            }
        });
        $tbody.data('ip5GteSortableInited', true);
    }

    function sendOrder($tbody) {
        var url = $tbody.data('caReorderUrl') || $tbody.data('ca-reorder-url');
        if (!url) return;

        var ids = [];
        $tbody.children('tr').each(function () {
            var id = $(this).data('caId') || $(this).data('ca-id');
            if (id) ids.push(id);
        });
        if (!ids.length) return;

        $.ceAjax('request', url, {
            method: 'post',
            data: { step_ids: ids },
            caching: false
        });
    }

    $.ceEvent('on', 'ce.commoninit', function (context) {
        initSortable($('#ip5_gte_steps_tbody', context));
        initSortable($('#ip5_gte_product_steps_tbody', context));
        initSortable($('[id^="ip5_gte_items_tbody_"]', context));
    });

    /*** ===== Работа внутри модального окна (товары шага) ===== ***/

    // Текущий step_id формы (0 при создании)
    function getStepId($form) {
        var sid = $form.find('input[name="step_id_old"]').val();
        return sid ? parseInt(sid, 10) : 0;
    }

    // Суффикс формы (чтобы не пересекались несколько открытых попапов)
    function getSuffix($form) {
        return $form.data('caIp5gteSuffix') || $form.find('[name="ip5_gte_items_add_key"]').val() || '';
    }

    function receiverId(sid, suf) { return '#ip5_gte_items_add_'   + (suf ? (suf + '_') : '') + (sid || 0); }
    function tbodyId   (sid, suf) { return '#ip5_gte_items_tbody_' + (suf ? (suf + '_') : '') + (sid || 0); }

    function findFormByPicker($picker) {
        return $picker.closest('form[name="ip5_gte_product_step_form"]');
    }

    function ensureNoItemsRow($tb) {
        if (!$tb.find('.no-items-row').length) {
            $('<tr class="no-items-row"><td colspan="5" class="no-items">'
                + _.tr('no_items')
                + '</td></tr>').appendTo($tb);
        }
    }
    function updateEmptyRow($tb) {
        ensureNoItemsRow($tb);
        var hasRows = $tb.children('tr').not('.no-items-row').length > 0;
        $tb.find('.no-items-row')[hasRows ? 'hide' : 'show']();
    }

    function renumberItemPriorities($tb) {
        var p = 0;
        $tb.children('tr').not('.no-items-row').each(function () {
            p += 10;
            $(this).find('input[type="text"][name*="[priority]"]').val(p);
        });
    }

    // Скрытые инпуты для POST «новых» товаров
    function ensureAddedHidden($rcv, sid, pid, suf) {
        var name = 'ip5_gte_items_add[' + (sid || 0) + '][]';
        var id   = 'ip5_gte_added_' + (suf ? (suf + '_') : '') + (sid || 0) + '_' + pid;
        var sel  = 'input[type="hidden"][id="' + id + '"]';
        if (!$rcv.find(sel).length) {
            $('<input>', { type:'hidden', name:name, value:pid, id:id }).appendTo($rcv);
        }
    }
    function removeAddedHidden(sid, pid, suf) {
        $('#ip5_gte_added_' + (suf ? (suf + '_') : '') + (sid || 0) + '_' + pid).remove();
    }

    // Добавление строки в таблицу
    function addRow($form, sid, pid, name) {
        var suf = getSuffix($form);
        var $tb = $(tbodyId(sid, suf));
        if (!$tb.length) return;

        if ($tb.find('tr[data-ca-linked-product-id="' + pid + '"]').length) {
            return; // уже есть
        }

        var editBase = $tb.data('caEditUrl') || '';
        var $tr = $('<tr>', {
            'data-ca-linked-product-id': pid,
            'data-pid': pid
        });

        var $tdDrag = $('<td class="nowrap">')
            .html('<i class="icon-drag cm-sortable-handle hand" title="' + _.tr('sort') + '"></i>');

        var $tdName = $('<td>');
        if (editBase) {
            $tdName.append($('<a>', {href: editBase + pid, target: '_blank', text: name}));
        } else {
            $tdName.text(name);
        }

        // Кол-во
        var $tdQty = $('<td class="center">').append(
            $('<input>', {
                type: 'text',
                class: 'input-mini center product-picker__amount',
                name: 'ip5_gte_items[' + (sid || 0) + '][' + pid + '][amount]',
                value: 1
            })
        );

        // Приоритет
        var $tdPrio = $('<td class="center">').append(
            $('<input>', {
                type: 'text',
                class: 'input-mini center',
                name: 'ip5_gte_items[' + (sid || 0) + '][' + pid + '][priority]',
                value: 0
            })
        );

        // Инструменты (Удалить)
        var $tdTools = $('<td class="center nowrap">').append(
            $('<div class="btn-group dropleft">').append(
                $('<a class="btn dropdown-toggle" data-toggle="dropdown">')
                    .append('<i class="icon-cog"></i><span class="caret"></span>'),
                $('<ul class="dropdown-menu">').append(
                    $('<li>').append(
                        $('<a href="#" data-ca-ip5gte-delete="row">').text(_.tr('delete'))
                    )
                )
            )
        );

        $tr.append($tdDrag, $tdName, $tdQty, $tdPrio, $tdTools).appendTo($tb);
        updateEmptyRow($tb);
        initSortable($tb);
        renumberItemPriorities($tb);

        // Пометить как "новый" — чтобы контроллер добавил в БД
        ensureAddedHidden($(receiverId(sid, suf)), sid, pid, suf);
    }



    /* ---------- обработчики выбора из Object Picker ---------- */
    // Выбор по одному (чипсы)
    $.ceEvent('on', 'ce.object_picker.object_selected', function (object, select) {
        var $picker = object.$elem;
        if (!$picker.hasClass('cm-object-product-add--ip5-gte-products')) {
            return;
        }

        var $form = findFormByPicker($picker);
        var sid   = getStepId($form);
        var pid   = parseInt(select.id, 10);
        if (!pid) return;

        var name  = select.text || (select.data && (select.data.product || select.data.name)) || '';
        addRow($form, sid, pid, name);

        $picker.ceObjectPicker('unselectObjectId', pid);
    });

    // Массовый выбор через бургер
    $.ceEvent('on', 'ce.object_picker.change', function (object, select) {
        var $picker = object.$elem;
        if (!$picker.hasClass('cm-object-product-add--ip5-gte-products')) return;
        if (!select || !select.length) return;

        var $form = findFormByPicker($picker);
        var sid   = getStepId($form);

        for (var i = 0; i < select.length; i++) {
            var s   = select[i];
            var pid = parseInt(s.id, 10);
            if (!pid) continue;
            var name = s.text || (s.data && (s.data.product || s.data.name)) || '';
            addRow($form, sid, pid, name);
        }
    });

    // Резерв: старое событие из cePicker (как в product_bundles)
    $.ceEvent('on', 'ce.picker_add_js_item', function (data) {
        if (data['var_prefix'] !== 'p') return;

        // Активный наш попап
        var $dlg  = $('.ui-dialog:visible .content-ip5-gte').last();
        var $form = $dlg.length ? $dlg.find('form[name="ip5_gte_product_step_form"]')
            : $('form[name="ip5_gte_product_step_form"]').last();
        if (!$form.length) return;

        var sid = getStepId($form);

        if (data.item_id && data.item_id.product_id) {
            var pid = parseInt(data.item_id.product_id, 10);
            var name = data.item_id.product || data.item_id.value || '';
            if (pid) addRow($form, sid, pid, name);
        }

        if (data.items) {
            for (var id in data.items) {
                if (!data.items.hasOwnProperty(id)) continue;
                var item = data.items[id];
                var pid2 = parseInt(id, 10);
                var name2 = (item && (item.value || (item.item_id && item.item_id.product))) || '';
                if (pid2) addRow($form, sid, pid2, name2);
            }
        }
    });

    // Удаление строки (Только текущий шаг!)
    $(document).on('click', '[data-ca-ip5gte-delete="row"]', function (e) {
        e.preventDefault();

        var $tr   = $(this).closest('tr');
        var $form = $tr.closest('form');
        var sid   = getStepId($form);
        var suf   = getSuffix($form);
        var pid   = $tr.data('pid') || $tr.data('caLinkedProductId') || $tr.data('ca-linked-product-id');

        if (!pid) {
            $tr.remove();
            updateEmptyRow($(tbodyId(sid, suf)));
            return;
        }

        var isNew = $('#ip5_gte_added_' + (suf ? (suf + '_') : '') + (sid || 0) + '_' + pid).length > 0;
        if (isNew) {
            removeAddedHidden(sid, pid, suf);
            $tr.remove();
            updateEmptyRow($(tbodyId(sid, suf)));
            return;
        }

        var name = 'ip5_gte_items[' + (sid || 0) + '][' + pid + '][_delete]';
        if (!$form.find('input[type="hidden"][name="' + name + '"]').length) {
            $('<input>', { type:'hidden', name:name, value:'Y' }).appendTo($form);
        } else {
            $form.find('input[name="' + name + '"]').val('Y');
        }
        $tr.remove();
        updateEmptyRow($(tbodyId(sid, suf)));

    });

    $(document).on('submit', 'form[name="ip5_gte_product_step_form"]', function () {
        var $form = $(this);
        var sid   = getStepId($form);
        var suf   = getSuffix($form);
        renumberItemPriorities($(tbodyId(sid, suf)));
    });

    if (_.area === 'A' && !_.ip5_gte_dialog_closer_bound) {
        _.ip5_gte_dialog_closer_bound = true;

        $.ceEvent('on', 'ce.ajaxdone', function (context, data, params) {
            var ids = (params && params.result_ids) || (data && data.result_ids) || '';
            var list = $.isArray(ids) ? ids : String(ids).split(',').map(function (s) { return $.trim(s); });

            if ($.inArray('update_ip5_gte_list', list) === -1) return;

            var $dlg = $.ceDialog('get_last');
            if ($dlg && $dlg.length) {
                $dlg.ceDialog('close');
            }
        });
    }


})(Tygh, Tygh.$);
