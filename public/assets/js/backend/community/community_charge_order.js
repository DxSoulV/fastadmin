define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'community/community_charge_order/index' + location.search,
                    add_url: 'community/community_charge_order/add',
                    edit_url: 'community/community_charge_order/edit',
                    del_url: 'community/community_charge_order/del',
                    multi_url: 'community/community_charge_order/multi',
                    import_url: 'community/community_charge_order/import',
                    table: 'community_charge_order',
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
                        {field: 'order_no', title: __('Order_no'), operate: 'LIKE'},
                        {field: 'step', title: __('Step'), searchList: {3900: '订单已提交', 6900: '已支付待充电', 7900: '充电中', 9000: '已结算'},
                            formatter: function (value) {
                                if (value === 3900) return '订单已提交';
                                if (value === 6900) return '已支付待充电';
                                if (value === 7900) return '充电中';
                                if (value === 9000) return '已结算';
                            }},
                        {field: 'users.phone', title: __('Users.phone'), operate: 'LIKE'},
                        {field: 'point.name', title: __('Point.name'), operate: 'LIKE'},
                        {field: 'serial_no', title: __('Serial_no'), operate: 'LIKE'},
                        {field: 'charge_port', title: __('Charge_port'), operate: false},
                        {field: 'charge_time_unit', title: __('Charge_time_unit'), operate: false},
                        {field: 'charge_price_unit', title: __('Charge_price_unit'), operate: false},
                        {field: 'charge_times', title: __('Charge_times'), operate: false},
                        {field: 'power_num', title: __('Power_num'), operate: false},
                        {field: 'settle_charge_times', title: __('Settle_charge_times'), operate: false},
                        {field: 'settle_power_num', title: __('Settle_power_num'), operate: false},
                        {field: 'start_time', title: __('Start_time'), operate:'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'settle_time', title: __('Settle_time'), operate:'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'community.name', title: __('Community.name'), operate: 'LIKE'},
                        // {field: 'users_id', title: __('Users_id')},
                        // {field: 'community_charge_price_id', title: __('Community_charge_price_id')},
                        // {field: 'community_charge_point_id', title: __('Community_charge_point_id')},
                        // {field: 'community_id', title: __('Community_id')},
                        // {field: 'company_id', title: __('Company_id')},
                        {field: 'createtime', title: __('Createtime'), operate:'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        // {field: 'updatetime', title: __('Updatetime'), operate:'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'operate', title: __('Operate'), table: table, buttons: [
                                {
                                    name: 'complete',
                                    text: __('结束订单'),
                                    title: __('结束订单'),
                                    classname: 'btn btn-xs btn-success btn-magic btn-ajax',
                                    icon: 'fa fa-stop-circle-o',
                                    visible: function(row) {
                                        if(row.step == 7900) return true;
                                        return false;
                                    },
                                    url: 'community/community_charge_order/complete',
                                    // confirm: '确认发送',
                                    success: function (data, ret) {
                                        console.log(data);
                                        console.log(ret);
                                        Layer.alert(ret.msg + ",返回数据：" + JSON.stringify(data));
                                        //如果需要阻止成功提示，则必须使用return false;
                                        //return false;
                                        // 成功则刷新列表
                                        table.bootstrapTable('refresh', {});
                                    },
                                    error: function (data, ret) {
                                        console.log(data, ret);
                                        Layer.alert(ret.msg);
                                        return false;
                                    }
                                }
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
                url: 'community/community_charge_order/recyclebin' + location.search,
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
                                    url: 'community/community_charge_order/restore',
                                    refresh: true
                                },
                                {
                                    name: 'Destroy',
                                    text: __('Destroy'),
                                    classname: 'btn btn-xs btn-danger btn-ajax btn-destroyit',
                                    icon: 'fa fa-times',
                                    url: 'community/community_charge_order/destroy',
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
