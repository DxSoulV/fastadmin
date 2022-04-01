define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    // 支付方式
    const payTypeList = function () {
        return new Promise(resolve => {
            $.getJSON('finance/user_withdraw/payTypeList').done(res => {
                resolve(res)
            })
        })
    }
    // 审核状态
    const applyStatusList = function () {
        return new Promise(resolve => {
            $.getJSON('finance/user_withdraw/applyStatusList').done(res => {
                resolve(res)
            })
        })
    }

    var Controller = {
        index: async function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'finance/user_withdraw/index' + location.search,
                    add_url: 'finance/user_withdraw/add',
                    edit_url: 'finance/user_withdraw/edit',
                    del_url: 'finance/user_withdraw/del',
                    multi_url: 'finance/user_withdraw/multi',
                    import_url: 'finance/user_withdraw/import',
                    table: 'user_withdraw',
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
                        // {field: 'users_id', title: __('Users_id')},
                        {field: 'users.phone', title: __('Users.phone'), operate: 'LIKE'},
                        {field: 'users.nickName', title: __('Users.nickname'), operate: 'LIKE'},
                        {field: 'money', title: __('Money'), operate: false},
                        {field: 'pay_type', title: __('Pay_type'), searchList: await payTypeList(), formatter: Table.api.formatter.normal},
                        {field: 'alipay_name', title: __('Alipay_name'), operate: false},
                        {field: 'alipay_account', title: __('Alipay_account'), operate: false},
                        {field: 'bank_name', title: __('Bank_name'), operate: false},
                        {field: 'bank_account', title: __('Bank_account'), operate: false},
                        {field: 'bank_card', title: __('Bank_card'), operate: false},
                        {field: 'apply_status', title: __('Apply_status'), searchList: await applyStatusList(), formatter: Table.api.formatter.normal},
                        {field: 'audit_time', title: __('Audit_time'), operate: false, addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'reject_reason', title: __('Reject_reason'), operate: false},
                        // {field: 'company_id', title: __('Company_id')},
                        {field: 'createtime', title: __('Createtime'), operate:'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        // {field: 'updatetime', title: __('Updatetime'), operate:'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'company.shortname', title: __('Company.shortname'), operate: false},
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
                url: 'finance/user_withdraw/recyclebin' + location.search,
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
                                    url: 'finance/user_withdraw/restore',
                                    refresh: true
                                },
                                {
                                    name: 'Destroy',
                                    text: __('Destroy'),
                                    classname: 'btn btn-xs btn-danger btn-ajax btn-destroyit',
                                    icon: 'fa fa-times',
                                    url: 'finance/user_withdraw/destroy',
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
