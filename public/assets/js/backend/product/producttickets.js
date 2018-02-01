define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'product/producttickets/index',
                    add_url: 'product/producttickets/add',
                    edit_url: 'product/producttickets/edit',
                    del_url: 'product/producttickets/del',
                    multi_url: 'product/producttickets/multi',
                    table: 'product_tickets',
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
                        {field: 'name', title: __('Name')},
                        {field: 'lightwords', title: __('Lightwords')},
                        {field: 'destination', title: __('Destination')},
                        {field: 'homeimages', title: __('Homeimages'), formatter: Table.api.formatter.images},
                        {field: 'cost_production', title: __('Cost_production')},
                        {field: 'advancedata', title: __('Advancedata'), visible:false, searchList: {"advancedata 0":__('Advancedata 0'),"advancedata 1":__('Advancedata 1'),"advancedata 2":__('Advancedata 2'),"advancedata 3":__('Advancedata 3')}},
                        {field: 'advancedata_text', title: __('Advancedata'), operate:false},
                        {field: 'explanation', title: __('Explanation')},
                        {field: 'travel_template_information', title: __('Travel_template_information')},
                        {field: 'supplier', title: __('Supplier')},
                        {field: 'supplier_price', title: __('Supplier_price')},
                        {field: 'supplier_start', title: __('Supplier_start'), operate:'RANGE', addclass:'datetimerange'},
                        {field: 'supplier_end', title: __('Supplier_end'), operate:'RANGE', addclass:'datetimerange'},
                        {field: 'in_stock', title: __('In_stock')},
                        {field: 'category_id', title: __('Category_id')},
                        {field: 'status', title: __('Status'), visible:false, searchList: {"normal":__('normal'),"hidden":__('hidden')}},
                        {field: 'status_text', title: __('Status'), operate:false},
                        {field: 'list', title: __('List'), visible:false, searchList: {"list 0":__('List 0'),"list 1":__('List 1'),"list 2":__('List 2'),"list 3":__('List 3'),"list 4":__('List 4')}},
                        {field: 'list_text', title: __('List'), operate:false},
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