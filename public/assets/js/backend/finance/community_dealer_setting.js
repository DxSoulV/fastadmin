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
                fixedColumns: true,
                fixedRightNumber: 1,
                columns: [
                    [
                        {checkbox: true},
                        {field: 'id', title: __('Id')},
                        {field: 'partner_num', title: __('Partner_num')},
                        {field: 'first_partner_type', title: __('First_partner_type')},
                        {field: 'first_partner_admin_id', title: __('First_partner_admin_id')},
                        {field: 'first_partner_users_id', title: __('First_partner_users_id')},
                        {field: 'first_partner_percent', title: __('First_partner_percent')},
                        {field: 'second_partner_type', title: __('Second_partner_type')},
                        {field: 'second_partner_admin_id', title: __('Second_partner_admin_id')},
                        {field: 'second_partner_users_id', title: __('Second_partner_users_id')},
                        {field: 'second_partner_percent', title: __('Second_partner_percent')},
                        {field: 'third_partner_type', title: __('Third_partner_type')},
                        {field: 'third_partner_admin_id', title: __('Third_partner_admin_id')},
                        {field: 'third_partner_users_id', title: __('Third_partner_users_id')},
                        {field: 'third_partner_percent', title: __('Third_partner_percent')},
                        {field: 'fourth_partner_type', title: __('Fourth_partner_type')},
                        {field: 'fourth_partner_admin_id', title: __('Fourth_partner_admin_id')},
                        {field: 'fourth_partner_users_id', title: __('Fourth_partner_users_id')},
                        {field: 'fourth_partner_percent', title: __('Fourth_partner_percent')},
                        {field: 'fifth_partner_type', title: __('Fifth_partner_type')},
                        {field: 'fifth_partner_admin_id', title: __('Fifth_partner_admin_id')},
                        {field: 'fifth_partner_users_id', title: __('Fifth_partner_users_id')},
                        {field: 'fifth_partner_percent', title: __('Fifth_partner_percent')},
                        {field: 'community_id', title: __('Community_id')},
                        {field: 'company_id', title: __('Company_id')},
                        {field: 'is_delete', title: __('Is_delete')},
                        {field: 'createtime', title: __('Createtime'), operate:'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'updatetime', title: __('Updatetime'), operate:'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'company.shortname', title: __('Company.shortname')},
                        {field: 'community.name', title: __('Community.name')},
                        {field: 'admin.nickname', title: __('Admin.nickname'), operate: 'LIKE'},
                        {field: 'users.phone', title: __('Users.phone')},
                        {field: 'users.nickName', title: __('Users.nickname'), operate: 'LIKE'},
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
