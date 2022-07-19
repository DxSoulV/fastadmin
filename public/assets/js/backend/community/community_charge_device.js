define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'community/community_charge_device/index' + location.search,
                    add_url: 'community/community_charge_device/add',
                    edit_url: 'community/community_charge_device/edit',
                    del_url: 'community/community_charge_device/del',
                    multi_url: 'community/community_charge_device/multi',
                    import_url: 'community/community_charge_device/import',
                    table: 'community_charge_device',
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
                        {field: 'serial_no', title: __('Serial_no'), operate: 'LIKE'},
                        {field: 'mac', title: __('Mac'), operate: 'LIKE'},
                        {field: 'device_mode', title: __('Device_mode'), searchList: {10: '单机模式', 20: '主从模式'},
                            formatter: function (value) {
                                if (value === 10) return '单机模式';
                                if (value === 20) return '主从模式';
                            }},
                        // {field: 'master_qrcode_str', title: __('Master_qrcode_str')},
                        // {field: 'slave_qrcode_str', title: __('Slave_qrcode_str')},
                        {field: 'heartbeat.port_num', title: __('ChargeHeartbeat.port_num'), operate: false},
                        {field: 'heartbeat.port_stat', title: __('ChargeHeartbeat.port_stat'), operate: false},
                        {field: 'heartbeat.voltage', title: __('ChargeHeartbeat.voltage'), operate: false},
                        {field: 'master_qrcode_image', title: __('Master_qrcode_image'), operate: false, events: Table.api.events.image, formatter: Table.api.formatter.image},
                        {field: 'slave_qrcode_image', title: __('Slave_qrcode_image'), operate: false, events: Table.api.events.image, formatter: Table.api.formatter.image},
                        {field: 'type.name', title: __('Type.name'), operate: 'LIKE'},
                        {field: 'point.name', title: __('Point.name'), operate: 'LIKE'},
                        {field: 'community.name', title: __('Community.name'), operate: 'LIKE'},
                        // {field: 'community_id', title: __('Community_id')},
                        // {field: 'community_charge_point_id', title: __('Community_charge_point_id')},
                        // {field: 'company_id', title: __('Company_id')},
                        {field: 'company.shortname', title: __('Company.shortname'), operate: 'LIKE'},
                        {field: 'createtime', title: __('Createtime'), operate: false, addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'updatetime', title: __('Updatetime'), operate: false, addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'operate', title: __('Operate'), table: table, buttons: [
                                {
                                    name: 'qrcode',
                                    text: __('生成二维码'),
                                    title: __('生成二维码'),
                                    classname: 'btn btn-xs btn-success btn-magic btn-ajax',
                                    icon: 'fa fa-magic',
                                    url: 'community/community_charge_device/qrcode',
                                    // confirm: '确认发送',
                                    success: function (data, ret) {
                                        Layer.alert(ret.msg + ",返回数据：" + JSON.stringify(data));
                                        //如果需要阻止成功提示，则必须使用return false;
                                        //return false;
                                    },
                                    error: function (data, ret) {
                                        console.log(data, ret);
                                        Layer.alert(ret.msg);
                                        return false;
                                    }
                                },
                                {
                                    name: 'chargeset',
                                    text: __('费率设置'),
                                    title: __('费率设置'),
                                    classname: 'btn btn-xs btn-success btn-magic btn-ajax',
                                    icon: 'fa fa-magic',
                                    url: 'community/community_charge_device/chargeset',
                                    visible: function(row) {
                                        if(row.charge_set_ind == "10") return true;
                                        return false;
                                    },
                                    success: function (data, ret) {
                                        console.log(data);
                                        console.log(ret);
                                        Layer.alert(ret.msg + ",返回数据：" + JSON.stringify(data));
                                        table.bootstrapTable('refresh');
                                        //如果需要阻止成功提示，则必须使用return false;
                                        //return false;
                                    },
                                    error: function (data, ret) {
                                        console.log(data, ret);
                                        Layer.alert(ret.msg);
                                        return false;
                                    }
                                },
                                {
                                    name: 'setting',
                                    text: __('设备设置'),
                                    title: __('设备设置'),
                                    classname: 'btn btn-xs btn-success btn-magic btn-dialog',
                                    icon: 'fa fa-right',
                                    url: 'community/community_charge_device/setting',
                                    callback: function(data) {
                                        // 成功则刷新列表
                                        // table.bootstrapTable('refresh', {});
                                        Layer.alert("接收到回传数据：" + JSON.stringify(data), {title: "回传数据"});
                                    },
                                },
                            ], events: Table.api.events.operate, formatter: Table.api.formatter.operate}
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
                url: 'community/community_charge_device/recyclebin' + location.search,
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
                                    url: 'community/community_charge_device/restore',
                                    refresh: true
                                },
                                {
                                    name: 'Destroy',
                                    text: __('Destroy'),
                                    classname: 'btn btn-xs btn-danger btn-ajax btn-destroyit',
                                    icon: 'fa fa-times',
                                    url: 'community/community_charge_device/destroy',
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
            Controller.api.ccprelation();
            Controller.api.bindevent();
        },
        edit: function () {
            Controller.api.ccprelation();
            Controller.api.bindevent();
        },
        chargeset: function () {
            Controller.api.bindevent();
        },
        setting: function () {
            Controller.api.bindevent();
        },
        api: {
            bindevent: function () {
                Form.api.bindevent($("form[role=form]"));
            },
            ccprelation: function() {
                // company, community and community charge point 联动
                $(document).on("change", "#c-company_id", function() {
                    if($("#c-community_id").val()) {
                        $("#c-community_id").selectPageClear();
                    }
                })
                $(document).on("change", "#c-community_id", function() {
                    if($("#c-community_charge_point_id").val()) {
                        $("#c-community_charge_point_id").selectPageClear();
                    }
                })
                $("#c-community_id").data("params", function (obj) {
                    return {custom: {company_id: $("#c-company_id").val()}};
                });
                $("#c-community_charge_point_id").data("params", function (obj) {
                    return {custom: {community_id: $("#c-community_id").val()}};
                });
            }
        }
    };
    return Controller;
});
