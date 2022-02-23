define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'dealer/dealer_user/index' + location.search,
                    add_url: 'dealer/dealer_user/add',
                    edit_url: 'dealer/dealer_user/edit',
                    del_url: 'dealer/dealer_user/del',
                    multi_url: 'dealer/dealer_user/multi',
                    import_url: 'dealer/dealer_user/import',
                    table: 'dealer_user',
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
                        {field: 'users_id', title: __('Users_id')},
                        {field: 'real_name', title: __('Real_name')},
                        {field: 'mobile', title: __('Mobile')},
                        {field: 'money', title: __('Money'), operate:'BETWEEN'},
                        {field: 'freeze_money', title: __('Freeze_money'), operate:'BETWEEN'},
                        {field: 'total_money', title: __('Total_money'), operate:'BETWEEN'},
                        {field: 'deal_group_id', title: __('Deal_group_id')},
                        {field: 'first_num', title: __('First_num')},
                        {field: 'second_num', title: __('Second_num')},
                        {field: 'third_num', title: __('Third_num')},
                        {field: 'is_group_owner', title: __('Is_group_owner')},
                        {field: 'is_group_admin', title: __('Is_group_admin')},
                        {field: 'is_delete', title: __('Is_delete')},
                        {field: 'company_id', title: __('Company_id')},
                        {field: 'referee_id', title: __('Referee_id')},
                        {field: 'create_time', title: __('Create_time'), operate:'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'update_time', title: __('Update_time'), operate:'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'company.id', title: __('Company.id')},
                        {field: 'company.name', title: __('Company.name')},
                        {field: 'company.shortname', title: __('Company.shortname')},
                        {field: 'company.contact', title: __('Company.contact')},
                        {field: 'company.mail', title: __('Company.mail')},
                        {field: 'company.address', title: __('Company.address')},
                        {field: 'company.clientId', title: __('Company.clientid')},
                        {field: 'company.clientSecret', title: __('Company.clientsecret')},
                        {field: 'company.logo_image', title: __('Company.logo_image'), operate: false, events: Table.api.events.image, formatter: Table.api.formatter.image},
                        {field: 'company.is_delete', title: __('Company.is_delete')},
                        {field: 'company.createtime', title: __('Company.createtime'), operate:'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'company.updatetime', title: __('Company.updatetime'), operate:'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'users.id', title: __('Users.id')},
                        {field: 'users.open_id', title: __('Users.open_id'), operate: 'LIKE'},
                        {field: 'users.phone', title: __('Users.phone')},
                        {field: 'users.nickName', title: __('Users.nickname'), operate: 'LIKE'},
                        {field: 'users.avatarUrl', title: __('Users.avatarurl'), operate: 'LIKE', formatter: Table.api.formatter.url},
                        {field: 'users.gender', title: __('Users.gender')},
                        {field: 'users.country', title: __('Users.country'), operate: 'LIKE'},
                        {field: 'users.province', title: __('Users.province'), operate: 'LIKE'},
                        {field: 'users.city', title: __('Users.city'), operate: 'LIKE'},
                        {field: 'users.address_id', title: __('Users.address_id')},
                        {field: 'users.balance', title: __('Users.balance'), operate:'BETWEEN'},
                        {field: 'users.powers', title: __('Users.powers')},
                        {field: 'users.points', title: __('Users.points')},
                        {field: 'users.pay_money', title: __('Users.pay_money'), operate:'BETWEEN'},
                        {field: 'users.expend_money', title: __('Users.expend_money'), operate:'BETWEEN'},
                        {field: 'users.grade_id', title: __('Users.grade_id')},
                        {field: 'users.is_dealer', title: __('Users.is_dealer')},
                        {field: 'users.is_shopkeeper', title: __('Users.is_shopkeeper')},
                        {field: 'users.is_delete', title: __('Users.is_delete')},
                        {field: 'users.company_id', title: __('Users.company_id')},
                        {field: 'users.create_time', title: __('Users.create_time'), operate:'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'users.update_time', title: __('Users.update_time'), operate:'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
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
