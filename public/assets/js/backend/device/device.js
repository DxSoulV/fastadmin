define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'device/device/index' + location.search,
                    add_url: 'device/device/add',
                    edit_url: 'device/device/edit',
                    del_url: 'device/device/del',
                    multi_url: 'device/device/multi',
                    import_url: 'device/device/import',
                    table: 'device',
                }
            });

            var table = $("#table");

            // 初始化表格
            table.bootstrapTable({
                url: $.fn.bootstrapTable.defaults.extend.index_url,
                pk: 'id',
                sortName: 'id',
                columns: [
                    [
                        {checkbox: true},
                        {field: 'id', title: __('Id')},
                        {field: 'serial_no', title: __('Serial_no')},
                        {field: 'mac', title: __('Mac')},
                        {field: 'company_id', title: __('Company_id')},
                        {field: 'createtime', title: __('Createtime'), operate:'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'updatetime', title: __('Updatetime'), operate:'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'status', title: __('Status')},
                        {field: 'register.firmware_ver', title: __('Register.firmware_ver')},
                        {field: 'register.logical_id', title: __('Register.logical_id')},
                        {field: 'register.device_type', title: __('Register.device_type')},
                        {field: 'register.work_mode', title: __('Register.work_mode')},
                        {field: 'register.power_firmware_ver', title: __('Register.power_firmware_ver')},
                        {field: 'heartbeat.voltage', title: __('Heartbeat.voltage'), operate:'BETWEEN'},
                        {field: 'heartbeat.port_num', title: __('Heartbeat.port_num')},
                        {field: 'heartbeat.port_stat', title: __('Heartbeat.port_stat')},
                        {field: 'heartbeat.wireless_signal', title: __('Heartbeat.wireless_signal'), operate:'BETWEEN'},
                        {field: 'heartbeat.env_temperature', title: __('Heartbeat.env_temperature'), operate:'BETWEEN'},
                        {field: 'operate', title: __('Operate'), table: table, events: Table.api.events.operate, formatter: Table.api.formatter.operate}
                    ]
                ]
            });

            // 为表格绑定事件
            Table.api.bindevent(table);
        },
        add: function () {
            Controller.api.bindevent();
        },
        edit: function () {
            Controller.api.bindevent();
        },
        api: {
            bindevent: function () {
                Form.api.bindevent($("form[role=form]"));
            }
        }
    };
    return Controller;
});
