define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'dealer/dealer_setting/index' + location.search,
                    add_url: 'dealer/dealer_setting/add',
                    edit_url: 'dealer/dealer_setting/edit',
                    del_url: 'dealer/dealer_setting/del',
                    multi_url: 'dealer/dealer_setting/multi',
                    import_url: 'dealer/dealer_setting/import',
                    table: 'dealer_setting',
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
                columns: [
                    [
                        {checkbox: true},
                        {field: 'id', title: __('Id')},
                        {field: 'is_open', title: __('Is_open')},
                        {field: 'become_cond', title: __('Become_cond')},
                        {field: 'commission_type', title: __('Commission_type')},
                        {field: 'commission_percent', title: __('Commission_percent')},
                        {field: 'commission_amount', title: __('Commission_amount'), operate:'BETWEEN'},
                        {field: 'settle_type', title: __('Settle_type')},
                        {field: 'settle_money', title: __('Settle_money')},
                        {field: 'settle_days', title: __('Settle_days')},
                        {field: 'company_id', title: __('Company_id')},
                        {field: 'createtime', title: __('Createtime'), operate:'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'updatetime', title: __('Updatetime'), operate:'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'company.shortname', title: __('Company.shortname')},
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
