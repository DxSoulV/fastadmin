define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'finance/community_dealer_setting/index' + location.search,
                    add_url: 'finance/community_dealer_setting/add',
                    edit_url: 'finance/community_dealer_setting/edit',
                    del_url: 'finance/community_dealer_setting/del',
                    multi_url: 'finance/community_dealer_setting/multi',
                    import_url: 'finance/community_dealer_setting/import',
                    table: 'community_dealer_setting',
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
                        {field: 'community.name', title: __('Community.name'), operate: 'LIKE'},
                        {field: 'partner_num', title: __('Partner_num')},
                        {field: 'first_partner_type_text', title: __('First_partner_type'), operate:false, formatter: Table.api.formatter.label},
                        // {field: 'first_partner_admin_id', title: __('First_partner_admin_id')},
                        // {field: 'first_partner_users_id', title: __('First_partner_users_id')},
                        {field: 'users.phone', title: __('Users.phone'), operate: 'LIKE'},
                        {field: 'users.nickName', title: __('Users.nickname'), operate: 'LIKE'},
                        {field: 'admin.nickname', title: __('Admin.nickname'), operate: 'LIKE'},
                        {field: 'first_partner_percent', title: __('First_partner_percent'), operate: false},
                        {field: 'second_partner_type_text', title: __('Second_partner_type'), operate:false, formatter: Table.api.formatter.label},
                        // {field: 'second_partner_admin_id', title: __('Second_partner_admin_id')},
                        // {field: 'second_partner_users_id', title: __('Second_partner_users_id')},
                        {field: 'users_two.phone', title: __('Users.phone'), operate: 'LIKE'},
                        {field: 'users_two.nickName', title: __('Users.nickname'), operate: 'LIKE'},
                        {field: 'admin_two.nickname', title: __('Admin.nickname'), operate: 'LIKE'},
                        {field: 'second_partner_percent', title: __('Second_partner_percent'), operate: false},
                        {field: 'third_partner_type_text', title: __('Third_partner_type'), operate:false, formatter: Table.api.formatter.label},
                        // {field: 'third_partner_admin_id', title: __('Third_partner_admin_id')},
                        // {field: 'third_partner_users_id', title: __('Third_partner_users_id')},
                        {field: 'users_three.phone', title: __('Users.phone'), operate: 'LIKE'},
                        {field: 'users_three.nickName', title: __('Users.nickname'), operate: 'LIKE'},
                        {field: 'admin_three.nickname', title: __('Admin.nickname'), operate: 'LIKE'},
                        {field: 'third_partner_percent', title: __('Third_partner_percent'), operate: false},
                        {field: 'fourth_partner_type_text', title: __('Fourth_partner_type'), operate:false, formatter: Table.api.formatter.label},
                        // {field: 'fourth_partner_admin_id', title: __('Fourth_partner_admin_id')},
                        // {field: 'fourth_partner_users_id', title: __('Fourth_partner_users_id')},
                        {field: 'users_four.phone', title: __('Users.phone'), operate: 'LIKE'},
                        {field: 'users_four.nickName', title: __('Users.nickname'), operate: 'LIKE'},
                        {field: 'admin_four.nickname', title: __('Admin.nickname'), operate: 'LIKE'},
                        {field: 'fourth_partner_percent', title: __('Fourth_partner_percent'), operate: false},
                        {field: 'fifth_partner_type_text', title: __('Fifth_partner_type'), operate:false, formatter: Table.api.formatter.label},
                        // {field: 'fifth_partner_admin_id', title: __('Fifth_partner_admin_id')},
                        // {field: 'fifth_partner_users_id', title: __('Fifth_partner_users_id')},
                        {field: 'users_five.phone', title: __('Users.phone'), operate: 'LIKE'},
                        {field: 'users_five.nickName', title: __('Users.nickname'), operate: 'LIKE'},
                        {field: 'admin_five.nickname', title: __('Admin.nickname'), operate: 'LIKE'},
                        {field: 'fifth_partner_percent', title: __('Fifth_partner_percent'), operate: false},
                        // {field: 'community_id', title: __('Community_id')},
                        // {field: 'company_id', title: __('Company_id')},
                        // {field: 'is_delete', title: __('Is_delete'), formatter: Table.api.formatter.status,
                        //     custom: {1: 'danger', 0: 'success'},
                        //     searchList: {1: '已删除', 0: '未删除'}},
                        {field: 'createtime', title: __('Createtime'), operate: false, addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'updatetime', title: __('Updatetime'), operate: false, addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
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
                url: 'device/communit_dealer_setting/recyclebin' + location.search,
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
                                    url: 'device/communit_dealer_setting/restore',
                                    refresh: true
                                },
                                {
                                    name: 'Destroy',
                                    text: __('Destroy'),
                                    classname: 'btn btn-xs btn-danger btn-ajax btn-destroyit',
                                    icon: 'fa fa-times',
                                    url: 'device/communit_dealer_setting/destroy',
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
            // company, community 联动
            $(document).on("change", "#c-company_id", function() {
                if($("#c-community_id").val()) {
                    $("#c-community_id").selectPageClear();
                }
            })
            $("#c-community_id").data("params", function () {
                return {custom: {company_id: $("#c-company_id").val()}};
            });
            Controller.api.bindevent();
        },
        edit: function () {
            // company, community 联动
            $(document).on("change", "#c-company_id", function() {
                if($("#c-community_id").val()) {
                    $("#c-community_id").selectPageClear();
                }
            })
            $("#c-community_id").data("params", function () {
                return {custom: {company_id: $("#c-company_id").val()}};
            });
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
