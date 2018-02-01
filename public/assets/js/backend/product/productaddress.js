define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'product/productaddress/index',
                    add_url: 'product/productaddress/add',
                    edit_url: 'product/productaddress/edit',
                    del_url: 'product/productaddress/del',
                    multi_url: 'product/productaddress/multi',
                    table: 'product_address',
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
                        {field: 'city', title: __('City')},
                        {field: 'airport', title: __('Airport')},
                        {field: 'terminal', title: __('Terminal')},
                        {field: 'place', title: __('Place')},
                        {field: 'username', title: __('Username')},
                        {field: 'tel', title: __('Tel')},
                        {field: 'opentime', title: __('Opentime')},
                        {field: 'closetime', title: __('Closetime')},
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