define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'device/charge_device/index' + location.search,
                    add_url: 'device/charge_device/add',
                    edit_url: 'device/charge_device/edit',
                    del_url: 'device/charge_device/del',
                    // multi_url: 'device/charge_device/multi',
                    import_url: 'device/charge_device/import',
                    table: 'charge_device',
                }
            });

            var table = $("#table");

            // 初始化表格
            table.bootstrapTable({
                url: $.fn.bootstrapTable.defaults.extend.index_url,
                pk: 'id',
                sortName: 'id',
                fixedColumns: true,
                fixedRightNumber: 1,
                search: false,
                columns: [
                    [
                        // {checkbox: true},
                        // {field: 'id', title: __('Id')},
                        {field: 'serial_no', title: __('Serial_no'), operate: 'LIKE'},
                        {field: 'mac', title: __('Mac'), operate: 'LIKE'},
                        {field: 'device_mode', title: __('Device_mode'), searchList: {10: '单机模式', 20: '主从模式'},
                            formatter: function (value) {
                                if (value === 10) return '单机模式';
                                if (value === 20) return '主从模式';
                            }},
                        // {field: 'master_qrcode_str', title: __('Master_qrcode_str')},
                        // {field: 'slave_qrcode_str', title: __('Slave_qrcode_str')},
                        {field: 'master_qrcode_image', title: __('Master_qrcode_image'), operate: false, events: Table.api.events.image, formatter: Table.api.formatter.image},
                        {field: 'slave_qrcode_image', title: __('Slave_qrcode_image'), operate: false, events: Table.api.events.image, formatter: Table.api.formatter.image},
                        {field: 'community.name', title: __('Community.name'), operate: 'LIKE'},
                        {field: 'point.name', title: __('Point.name'), operate: 'LIKE'},
                        // {field: 'community_id', title: __('Community_id')},
                        // {field: 'community_charge_point_id', title: __('Community_charge_point_id')},
                        // {field: 'company_id', title: __('Company_id')},
                        // {field: 'is_delete', title: __('Is_delete'), formatter: Table.api.formatter.status,
                        //     custom: {1: 'danger', 0: 'success'},
                        //     searchList: {1: '已删除', 0: '未删除'}},
                        {field: 'heartbeat.voltage', title: __('Heartbeat.voltage'), operate: false},
                        {field: 'heartbeat.port_num', title: __('Heartbeat.port_num'), operate: false},
                        {field: 'heartbeat.port_stat', title: __('Heartbeat.port_stat'), operate: false},
                        {field: 'company.shortname', title: __('Company.shortname'), operate: 'LIKE'},
                        {field: 'createtime', title: __('Createtime'), operate: false, addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'updatetime', title: __('Updatetime'), operate: false, addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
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
                url: 'device/charge_device/recyclebin' + location.search,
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
                                    url: 'device/charge_device/restore',
                                    refresh: true
                                },
                                {
                                    name: 'Destroy',
                                    text: __('Destroy'),
                                    classname: 'btn btn-xs btn-danger btn-ajax btn-destroyit',
                                    icon: 'fa fa-times',
                                    url: 'device/charge_device/destroy',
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
            // community and community charge point 联动
            $(document).on("change", "#c-community_id", function() {
                console.log("comes here");
                $("#c-community_charge_point_id").data("params", function (obj) {
                    return {
                        custom: {
                            community_id: $("#c-community_id").val()
                        }
                    };
                });
                console.log($("#c-community_charge_point_id").data("params").val())
            })
            Controller.api.bindevent();
        },
        edit: function () {
            // community and community charge point 联动
            $(document).on("change", "#c-community_id", function() {
                $("#c-community_charge_point_id").data("params", function (obj) {
                    return {
                        custom: {
                            community_id: $("#c-community_id").val()
                        }
                    };
                });
            })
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
