define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    // 施工类型list
    const type_list = function () {
        return new Promise(resolve => {
            $.getJSON('operation/community_task/getTypeList').done(res => {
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
                    index_url: 'operation/community_task/index' + location.search,
                    add_url: 'operation/community_task/add',
                    edit_url: 'operation/community_task/edit',
                    del_url: 'operation/community_task/del',
                    multi_url: 'operation/community_task/multi',
                    import_url: 'operation/community_task/import',
                    table: 'community_task',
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
                        {field: 'community.name', title: __('Community.name'), operate:'LIKE'},
                        {field: 'users_ids', title: __('Users_ids'), searchList: await users_ids(),
                            formatter: Table.api.formatter.label,
                            custom:{"":"info"}},
                        {field: 'type', title: __('Type'), searchList: await type_list(),
                            formatter: Table.api.formatter.label,
                            custom:{"":"info"}},
                        {field: 'end_time', title: __('End_time'), operate: false, addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'task_title', title: __('Task_title'), operate:'LIKE'},
                        {field: 'task_desc', title: __('Task_desc'), operate: false, cellStyle: {css: {"min-width": "60px"}}},
                        // {field: 'community_id', title: __('Community_id')},
                        // {field: 'company_id', title: __('Company_id')},
                        {field: 'company.shortname', title: __('Company.shortname'), operate: 'LIKE'},
                        {field: 'createtime', title: __('Createtime'), operate:'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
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
                url: 'operation/community_task/recyclebin' + location.search,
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
                                    url: 'operation/community_task/restore',
                                    refresh: true
                                },
                                {
                                    name: 'Destroy',
                                    text: __('Destroy'),
                                    classname: 'btn btn-xs btn-danger btn-ajax btn-destroyit',
                                    icon: 'fa fa-times',
                                    url: 'operation/community_task/destroy',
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
            Controller.api.ccrelation();
            Controller.api.bindevent();
        },
        edit: function () {
            Controller.api.ccrelation();
            Controller.api.bindevent();
        },
        api: {
            bindevent: function () {
                Form.api.bindevent($("form[role=form]"));
            },
            ccrelation: function () {
                // company, community 联动
                $(document).on("change", "#c-company_id", function() {
                    if($("#c-community_id").val()) {
                        $("#c-community_id").selectPageClear();
                    }
                    if($("#c-users_ids").val()) {
                        $("#c-users_ids").selectPageClear();
                    }
                })
                $("#c-community_id").data("params", function (obj) {
                    return {custom: {company_id: $("#c-company_id").val()}};
                });
                $("#c-users_ids").data("params", function (obj) {
                    return {custom: {company_id: $("#c-company_id").val()}};
                });
            }
        }
    };
    return Controller;
});
