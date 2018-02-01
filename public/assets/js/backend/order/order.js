define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'order/order/index',
                    add_url: 'order/order/add',
                    edit_url: 'order/order/edit',
                    del_url: 'order/order/del',
                    multi_url: 'order/order/multi',
                    table: 'order',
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
                        {field: 'user_id', title: __('User_id')},
                        {field: 'order_num', title: __('Order_num')},
                        {field: 'order_status', title: __('Order_status'), visible:false, searchList: {"order_status 0":__('Order_status 0'),"order_status 1":__('Order_status 1')}},
                        {field: 'order_status_text', title: __('Order_status'), operate:false},
                        {field: 'travel_start_time', title: __('Travel_start_time'), operate:'RANGE', addclass:'datetimerange'},
                        {field: 'travel_end_time', title: __('Travel_end_time'), operate:'RANGE', addclass:'datetimerange'},
                        {field: 'product_name', title: __('Product_name')},
                        {field: 'comment_status', title: __('Comment_status'), visible:false, searchList: {"comment_status 0":__('Comment_status 0'),"comment_status 1":__('Comment_status 1')}},
                        {field: 'comment_status_text', title: __('Comment_status'), operate:false},
                        {field: 'order_start_time', title: __('Order_start_time'), operate:'RANGE', addclass:'datetimerange', formatter: Table.api.formatter.datetime},
                        {field: 'total_num', title: __('Total_num'), operate:'BETWEEN'},
                        {field: 'already_rechage_num', title: __('Already_rechage_num'), operate:'BETWEEN'},
                        {field: 'notice', title: __('Notice')},
                        {field: 'reconciliation_time', title: __('Reconciliation_time'), operate:'RANGE', addclass:'datetimerange'},
                        {field: 'buy_detail', title: __('Buy_detail')},
                        {field: 'reduction_strategy', title: __('Reduction_strategy')},
                        {field: 'ota_name', title: __('Ota_name')},
                        {field: 'pay_id', title: __('Pay_id')},
                        {field: 'supplier_id', title: __('Supplier_id')},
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