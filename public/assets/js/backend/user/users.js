define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'user/users/index' + location.search,
                    add_url: 'user/users/add',
                    edit_url: 'user/users/edit',
                    del_url: 'user/users/del',
                    multi_url: 'user/users/multi',
                    import_url: 'user/users/import',
                    table: 'users',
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
                        // {checkbox: true},
                        // {field: 'id', title: __('Id')},
                        {field: 'phone', title: __('Phone'), operate: 'LIKE'},
                        {field: 'nickName', title: __('Nickname'), operate: 'LIKE'},
                        {field: 'avatarUrl', title: __('Avatarurl'), operate: false, events: Table.api.events.image, formatter: Table.api.formatter.image},
                        {field: 'powers', title: __('Powers'), operate: false},
                        {field: 'balance', title: __('Balance'), operate: false},
                        {field: 'freeze_balance', title: __('Freeze_balance'), operate: false},
                        {field: 'total_balance', title: __('Total_balance'), operate: false},
                        {field: 'gender', title: __('Gender'), operate: false},
                        {field: 'country', title: __('Country'), operate: false},
                        {field: 'province', title: __('Province'), operate: false},
                        {field: 'city', title: __('City'), operate: false},
                        // {field: 'address_id', title: __('Address_id'), operate: false},
                        // {field: 'points', title: __('Points')},
                        // {field: 'pay_money', title: __('Pay_money'), operate:'BETWEEN'},
                        // {field: 'expend_money', title: __('Expend_money'), operate:'BETWEEN'},
                        // {field: 'grade_id', title: __('Grade_id')},
                        // {field: 'is_staff', title: __('Is_staff')},
                        {field: 'is_dealer', title: __('Is_dealer')},
                        // {field: 'is_shopkeeper', title: __('Is_shopkeeper')},
                        // {field: 'company_id', title: __('Company_id')},
                        {field: 'createtime', title: __('Createtime'), operate: false, addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        // {field: 'updatetime', title: __('Updatetime'), operate: false, addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'open_id', title: __('Open_id')},
                        {field: 'company.shortname', title: __('Company.shortname'), operate: 'LIKE'},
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
                url: 'user/users/recyclebin' + location.search,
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
                                    url: 'user/users/restore',
                                    refresh: true
                                },
                                {
                                    name: 'Destroy',
                                    text: __('Destroy'),
                                    classname: 'btn btn-xs btn-danger btn-ajax btn-destroyit',
                                    icon: 'fa fa-times',
                                    url: 'user/users/destroy',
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
