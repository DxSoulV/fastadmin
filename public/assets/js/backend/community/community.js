define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'community/community/index' + location.search,
                    add_url: 'community/community/add',
                    edit_url: 'community/community/edit',
                    del_url: 'community/community/del',
                    multi_url: 'community/community/multi',
                    import_url: 'community/community/import',
                    table: 'community',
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
                        {field: 'name', title: __('Name'), operate: 'LIKE'},
                        {field: 'address', title: __('Address'), operate: 'LIKE'},
                        {field: 'lng', title: __('Lng'), operate: false},
                        {field: 'lat', title: __('Lat'), operate: false},
                        {field: 'geostr', title: __('Geostr'), operate: 'LIKE'},
                        // {field: 'admin_ids', title: __('Admin_ids')},
                        // {field: 'users_ids', title: __('Users_ids')},
                        // {field: 'is_delete', title: __('Is_delete'), formatter: Table.api.formatter.status,
                        //     custom: {1: 'danger', 0: 'success'},
                        //     searchList: {1: '已删除', 0: '未删除'}},
                        // {field: 'company_id', title: __('Company_id')},
                        {field: 'price.name', title: __('Price.name'), operate: 'LIKE'},
                        {field: 'price.time_unit', title: __('Price.time_unit'), operate: false},
                        {field: 'price.time_num', title: __('Price.time_num'), operate: false},
                        {field: 'price.price_unit', title: __('Price.price_unit'), operate: false},
                        {field: 'price.price_num', title: __('Price.price_num'), operate: false},
                        {field: 'carprice.name', title: __('Carprice.name'), operate: 'LIKE'},
                        {field: 'carprice.price_list', title: __('Carprice.price_list'), operate: false},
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
                url: 'community/community/recyclebin' + location.search,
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
                                    url: 'community/community/restore',
                                    refresh: true
                                },
                                {
                                    name: 'Destroy',
                                    text: __('Destroy'),
                                    classname: 'btn btn-xs btn-danger btn-ajax btn-destroyit',
                                    icon: 'fa fa-times',
                                    url: 'community/community/destroy',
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
