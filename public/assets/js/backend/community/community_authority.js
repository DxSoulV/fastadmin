define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    // 小区Id search list
    const community_ids = function () {
        return new Promise(resolve => {
            $.getJSON('community/community/searchList').done(res => {
                resolve(res)
            })
        })
    }
    // 后台管理员search list
    const admin_ids = function () {
        return new Promise(resolve => {
            $.getJSON('auth/admin/searchList').done(res => {
                resolve(res)
            })
        })
    }
    // 小程序用户search list
    const users_ids = function () {
        return new Promise(resolve => {
            $.getJSON('user/users/searchList').done(res => {
                resolve(res)
            })
        })
    }

    var Controller = {
        index: async function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'community/community_authority/index' + location.search,
                    add_url: 'community/community_authority/add',
                    edit_url: 'community/community_authority/edit',
                    del_url: 'community/community_authority/del',
                    multi_url: 'community/community_authority/multi',
                    import_url: 'community/community_authority/import',
                    table: 'community_authority',
                }
            });

            var table = $("#table");

            // 初始化表格
            table.bootstrapTable({
                url: $.fn.bootstrapTable.defaults.extend.index_url,
                pk: 'id',
                search: false,
                sortName: 'id',
                fixedColumns: true,
                fixedRightNumber: 1,
                columns: [
                    [
                        // {checkbox: true},
                        // {field: 'id', title: __('Id')},
                        {field: 'name', title: __('Name'), operate: 'LIKE'},
                        {field: 'community_ids', title: __('Community_ids'),
                            searchList: await community_ids(),
                            formatter: Table.api.formatter.label,
                            custom:{"":"info"}},
                        {field: 'admin_ids', title: __('Admin_ids'),
                            searchList: await admin_ids(),
                            formatter: Table.api.formatter.label,
                            custom:{"":"info"}},
                        {field: 'users_ids', title: __('Users_ids'),
                            searchList: await users_ids(),
                            formatter: Table.api.formatter.label,
                            custom:{"":"info"}},
                        {field: 'company.shortname', title: __('Company.shortname'), operate: 'LIKE'},
                        // {field: 'company_id', title: __('Company_id')},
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
                url: 'community/community_authority/recyclebin' + location.search,
                pk: 'id',
                sortName: 'id',
                columns: [
                    [
                        {checkbox: true},
                        {field: 'id', title: __('Id')},
                        {field: 'name', title: __('Name'), align: 'left'},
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
                                    url: 'community/community_authority/restore',
                                    refresh: true
                                },
                                {
                                    name: 'Destroy',
                                    text: __('Destroy'),
                                    classname: 'btn btn-xs btn-danger btn-ajax btn-destroyit',
                                    icon: 'fa fa-times',
                                    url: 'community/community_authority/destroy',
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
