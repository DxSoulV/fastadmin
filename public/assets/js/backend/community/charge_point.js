define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'community/charge_point/index' + location.search,
                    add_url: 'community/charge_point/add',
                    edit_url: 'community/charge_point/edit',
                    del_url: 'community/charge_point/del',
                    multi_url: 'community/charge_point/multi',
                    import_url: 'community/charge_point/import',
                    table: 'community_charge_point',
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
                        // {field: 'community_id', title: __('Community_id')},
                        {field: 'community.name', title: __('Community.name'), operate: 'LIKE'},
                        {field: 'address', title: __('Address'), operate: 'LIKE'},
                        {field: 'lng', title: __('Lng'), operate: false},
                        {field: 'lat', title: __('Lat'), operate: false},
                        {field: 'port_num', title: __('Port_num'), operate: false},
                        // {field: 'is_delete', title: __('Is_delete'), formatter: Table.api.formatter.status,
                        //     custom: {1: 'danger', 0: 'success'},
                        //     searchList: {1: '已删除', 0: '未删除'}},
                        // {field: 'company_id', title: __('Company_id')},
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
                url: 'community/charge_point/recyclebin' + location.search,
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
                                    url: 'community/charge_point/restore',
                                    refresh: true
                                },
                                {
                                    name: 'Destroy',
                                    text: __('Destroy'),
                                    classname: 'btn btn-xs btn-danger btn-ajax btn-destroyit',
                                    icon: 'fa fa-times',
                                    url: 'community/charge_point/destroy',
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
                })
                $("#c-community_id").data("params", function (obj) {
                    return {custom: {company_id: $("#c-company_id").val()}};
                });
            }
        },

    };
    return Controller;
});
