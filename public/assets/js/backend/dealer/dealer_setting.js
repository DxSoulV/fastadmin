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
                search:false,
                showExport: false,
                fixedColumns: true,
                fixedRightNumber: 1,
                columns: [
                    [
                        // {checkbox: true},
                        {field: 'id', title: __('Id'), operate:false},
                        {field: 'is_open', title: __('Is_open'), formatter: Table.api.formatter.status,
                            custom: {1: 'success', 0: 'error'},
                            searchList: {1: '启用', 0: '禁用'}, operate:false},
                        {field: 'become_cond', title: __('Become_cond'), operate:false,
                            formatter: function (value) {
                                if (value === 10) return '需后台审核';
                                if (value === 20) return '无需审核';
                            }},
                        {field: 'commission_type', title: __('Commission_type'), operate:false,
                            formatter: function (value) {
                                if (value === 10) return '按金额';
                                if (value === 20) return '按百分比';
                            }},
                        {field: 'commission_amount', title: __('Commission_amount'), operate:false,
                            formatter: function (value,row) {
                                if (row.commission_type === 20) return '-';
                                return value;
                            }},
                        {field: 'commission_percent', title: __('Commission_percent'), operate:false,
                            formatter: function (value,row) {
                                if (row.commission_type === 10) return '-';
                                return value;
                            }},
                        {field: 'settle_type', title: __('Settle_type'), operate:false,
                            formatter: function (value,row) {
                                let type_desc_arr = [];
                                if(value.indexOf("10") !== -1) {
                                    type_desc_arr.push("微信支付");
                                }
                                if(value.indexOf("20") !== -1) {
                                    type_desc_arr.push("支付宝");
                                }
                                if(value.indexOf("30") !== -1) {
                                    type_desc_arr.push("银行卡");
                                }
                                return type_desc_arr.join();
                            }},
                        {field: 'settle_money', title: __('Settle_money'), operate:false},
                        {field: 'settle_days', title: __('Settle_days'), operate:false},
                        // {field: 'company_id', title: __('Company_id')},
                        {field: 'createtime', title: __('Createtime'), operate:false, addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'updatetime', title: __('Updatetime'), operate:false, addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'company.shortname', title: __('Company.shortname'), operate: 'LIKE'},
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
