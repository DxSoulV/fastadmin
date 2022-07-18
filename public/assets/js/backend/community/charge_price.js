define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'community/charge_price/index' + location.search,
                    add_url: 'community/charge_price/add',
                    edit_url: 'community/charge_price/edit',
                    del_url: 'community/charge_price/del',
                    multi_url: 'community/charge_price/multi',
                    import_url: 'community/charge_price/import',
                    table: 'community_charge_price',
                }
            });

            var table = $("#table");

            // 初始化表格
            table.bootstrapTable({
                url: $.fn.bootstrapTable.defaults.extend.index_url,
                pk: 'id',
                sortName: 'id',
                search: false,
                fixedColumns: true,
                fixedRightNumber: 1,
                columns: [
                    [
                        // {checkbox: true},
                        // {field: 'id', title: __('Id')},
                        {field: 'name', title: __('Name'), operate: 'LIKE'},
                        {field: 'time_unit', title: __('Time_unit'), operate: false},
                        {field: 'time_num', title: __('Time_num'), operate: false},
                        {field: 'price_unit', title: __('Price_unit'), operate: false},
                        {field: 'price_num', title: __('Price_num'), operate: false},
                        // {field: 'community_id', title: __('Community_id')},
                        // {field: 'company_id', title: __('Company_id')},
                        {field: 'createtime', title: __('Createtime'), operate: false, addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'updatetime', title: __('Updatetime'), operate: false, addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'company.shortname', title: __('Company.shortname'), operate: 'LIKE'},
                        {field: 'operate', title: __('Operate'), table: table, events: Table.api.events.operate, formatter: Table.api.formatter.operate}
                    ]
                ]
            });

            // 为表格绑定事件
            Table.api.bindevent(table);
        },
        recyclebin: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    'dragsort_url': ''
                }
            });

            var table = $("#table");

            // 初始化表格
            table.bootstrapTable({
                url: 'community/charge_price/recyclebin' + location.search,
                pk: 'id',
                sortName: 'id',
                columns: [
                    [
                        {checkbox: true},
                        {field: 'id', title: __('Id')},
                        {
                            field: 'deletetime',
                            title: __('Deletetime'),
                            operate: 'RANGE',
                            addclass: 'datetimerange',
                            formatter: Table.api.formatter.datetime
                        },
                        {
                            field: 'operate',
                            width: '130px',
                            title: __('Operate'),
                            table: table,
                            events: Table.api.events.operate,
                            buttons: [
                                {
                                    name: 'Restore',
                                    text: __('Restore'),
                                    classname: 'btn btn-xs btn-info btn-ajax btn-restoreit',
                                    icon: 'fa fa-rotate-left',
                                    url: 'community/charge_price/restore',
                                    refresh: true
                                },
                                {
                                    name: 'Destroy',
                                    text: __('Destroy'),
                                    classname: 'btn btn-xs btn-danger btn-ajax btn-destroyit',
                                    icon: 'fa fa-times',
                                    url: 'community/charge_price/destroy',
                                    refresh: true
                                }
                            ],
                            formatter: Table.api.formatter.operate
                        }
                    ]
                ]
            });

            // 为表格绑定事件
            Table.api.bindevent(table);
        },
        add: function () {
            Controller.api.bindevent();
            // 时间发生变化
            $(document).on("dp.change", "#add-form .datetimepicker", function () {
                var obj = $(this);
                if(obj.attr("id") == "end") {
                    Controller.api.timeChange(obj.val(), obj);
                }
                // 因为日期选择框不会触发change事件，导致无法刷新textarea，所以加上判断
                obj.parent().find("#power_price").trigger("change");
            });
            $(document).on("click", '.btn-remove', function() {
                // 时间设置
                Controller.api.timeAdd();
                // 因为日期选择框不会触发change事件，导致无法刷新textarea，所以加上判断
                $("#add-form .form-inline").last().find("#power_price").trigger("change");
            });
            $(document).on("fa.event.appendfieldlist", '.btn-append', function(e, obj) {
                //通用的表单组件事件绑定和组件渲染
                Form.events.datetimepicker(obj);
                // 时间设置
                Controller.api.timeAdd();
            });
        },
        edit: function () {
            Controller.api.bindevent();
            // 时间发生变化
            $(document).on("dp.change", "#edit-form .datetimepicker", function () {
                var obj = $(this);
                if(obj.attr("id") == "end") {
                    Controller.api.timeChange(obj.val(), obj);
                }
                // 因为日期选择框不会触发change事件，导致无法刷新textarea，所以加上判断
                obj.parent().find("#power_price").trigger("change");
            });
            $(document).on("click", '.btn-remove', function() {
                // 时间设置
                Controller.api.timeAdd();
                // 因为日期选择框不会触发change事件，导致无法刷新textarea，所以加上判断
                $("#edit-form .form-inline").last().find("#power_price").trigger("change");
            });
            $(document).on("fa.event.appendfieldlist", '.btn-append', function(e, obj) {
                //通用的表单组件事件绑定和组件渲染
                Form.events.datetimepicker(obj);
                // 时间设置
                Controller.api.timeAdd();
            });
        },
        api: {
            bindevent: function () {
                Form.api.bindevent($("form[role=form]"));
            },
            timeAdd: function () {
                // add page
                if($("#add-form").length == 1) {
                    $("#add-form").find(".form-inline").each(function(i) {
                        // 删除第一行的remove button
                        if(i == 0) {
                            $(this).find("#rmv_btn").remove();
                        }
                        Controller.api.timeProcess($(this).find("#end"));
                    })
                }
                // edit page
                if($("#edit-form").length == 1) {
                    $("#edit-form").find(".form-inline").each(function(i) {
                        // 删除第一行的remove button
                        if(i == 0) {
                            $(this).find("#rmv_btn").remove();
                        }
                        Controller.api.timeProcess($(this).find("#end"));
                    })
                }
            },
            timeProcess: function(objInfo) {
                Controller.api.timeChange(objInfo.attr("data-value"), objInfo);
            },
            timeChange: function (value, obj) {
                if (value != null && value != "" && value != "23:59" && value != undefined) {
                    var setTimeSlotEndInd = true;
                    var msg = "";
                    // 检查自己的end time是否大于start time
                    var objTimeSlotStart = obj.parent().find('#start').val();
                    if (objTimeSlotStart != null && objTimeSlotStart != "" && objTimeSlotStart != undefined) {
                        //比较当前时间是否大于开始时间
                        var state = Controller.api.validate(objTimeSlotStart + ":00", value + ":00");
                        if (!state || value == "23:59") {
                            setTimeSlotEndInd = false;
                            msg = "结束时间要大于开始时间！";
                        }
                    }
                    // 检查下一行的开始时间是否比结束时间小
                    if(setTimeSlotEndInd) {
                        var prevObjTimeSlotEnd = obj.parent().next().find('#end').val();
                        if (prevObjTimeSlotEnd != null && prevObjTimeSlotEnd != "" && prevObjTimeSlotEnd != undefined) {
                            if(!Controller.api.validate(value + ":00", prevObjTimeSlotEnd + ":00")) {
                                setTimeSlotEndInd = false;
                                msg = "下一行结束时间要大于开始时间！";
                            }
                        }
                    }
                    if(setTimeSlotEndInd) {
                        obj.val(value);
                        obj.attr("data-value", value);
                        obj.parent().next().find('#start').val(value);
                    } else {
                        obj.val("");
                        obj.attr("data-value", "");
                        obj.parent().next().find('#start').val("");
                        Layer.alert(msg);
                    }
                } else {
                    obj.removeAttr("readonly");
                    obj.val("");
                }
                // add page
                if($("#edit-form").length == 1) {
                    $("#add-form .form-inline").last().find("#end").val("23:59");
                    $("#add-form .form-inline").last().find("#end").attr("readonly", "readonly");
                }
                // edit page
                if($("#edit-form").length == 1) {
                    $("#edit-form .form-inline").last().find("#end").val("23:59");
                    $("#edit-form .form-inline").last().find("#end").attr("readonly", "readonly");
                }
            },
            validate: function(dt1, dt2) {
                var jdt1 = Date.parse('20 Aug 2000 ' + dt1);
                var jdt2 = Date.parse('20 Aug 2000 ' + dt2);
                if (jdt1 > jdt2) {
                    return false;
                } else if (jdt1 == jdt2) {
                    return false;
                } else {
                    return true;
                }
            }
        }
    };
    return Controller;
});
