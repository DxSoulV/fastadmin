define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'community/community_monitor_device/index' + location.search,
                    add_url: 'community/community_monitor_device/add',
                    edit_url: 'community/community_monitor_device/edit',
                    del_url: 'community/community_monitor_device/del',
                    multi_url: 'community/community_monitor_device/multi',
                    import_url: 'community/community_monitor_device/import',
                    table: 'community_monitor_device',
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
                        {field: 'serial_no', title: __('Serial_no'), operate: 'LIKE'},
                        {field: 'version', title: __('Version'), operate: false},
                        {field: 'work_mode', title: __('Work_mode'), searchList: {10: '小区门禁模式', 20: '入梯监控模式'},
                            formatter: function (value) {
                                if (value === 10) return '小区门禁模式';
                                if (value === 20) return '入梯监控模式';
                            }},
                        {field: 'point.name', title: __('Point.name'), operate: 'LIKE'},
                        {field: 'community.name', title: __('Community.name'), operate: 'LIKE'},
                        // {field: 'community_id', title: __('Community_id')},
                        // {field: 'company_id', title: __('Company_id')},
                        {field: 'createtime', title: __('Createtime'), operate:'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'updatetime', title: __('Updatetime'), operate:'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'company.shortname', title: __('Company.shortname')},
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
                url: 'community/community_monitor_device/recyclebin' + location.search,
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
                                    url: 'community/community_monitor_device/restore',
                                    refresh: true
                                },
                                {
                                    name: 'Destroy',
                                    text: __('Destroy'),
                                    classname: 'btn btn-xs btn-danger btn-ajax btn-destroyit',
                                    icon: 'fa fa-times',
                                    url: 'community/community_monitor_device/destroy',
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
            Controller.api.ccprelation();
            Controller.api.bindevent();
        },
        edit: function () {
            Controller.api.ccprelation();
            Controller.api.bindevent();
        },
        api: {
            bindevent: function () {
                Form.api.bindevent($("form[role=form]"));
            },
            ccprelation: function() {
                // company, community and community monitor point 联动
                $(document).on("change", "#c-company_id", function() {
                    if($("#c-community_id").val()) {
                        $("#c-community_id").selectPageClear();
                    }
                })
                $(document).on("change", "#c-community_id", function() {
                    if($("#c-community_monitor_point_id").val()) {
                        $("#c-community_monitor_point_id").selectPageClear();
                    }
                })
                $("#c-community_id").data("params", function (obj) {
                    return {custom: {company_id: $("#c-company_id").val()}};
                });
                $("#c-community_monitor_point_id").data("params", function (obj) {
                    return {custom: {community_id: $("#c-community_id").val()}};
                });
            }
        }
    };
    return Controller;
});
