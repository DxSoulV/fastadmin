define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'monitor/monitor_device_alarm/index' + location.search,
                    add_url: 'monitor/monitor_device_alarm/add',
                    edit_url: 'monitor/monitor_device_alarm/edit',
                    del_url: 'monitor/monitor_device_alarm/del',
                    multi_url: 'monitor/monitor_device_alarm/multi',
                    import_url: 'monitor/monitor_device_alarm/import',
                    table: 'monitor_device_alarm',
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
                        {field: 'id', title: __('Id'), operate: 'LIKE'},
                        {field: 'event_id', title: __('Event_id'), operate: false},
                        {field: 'community.name', title: __('Community.name'), operate: 'LIKE'},
                        {field: 'point.name', title: __('Point.name'), operate: 'LIKE'},
                        {field: 'label.resident_name', title: __('Label.resident_name'), operate: 'LIKE'},
                        {field: 'label.room_no', title: __('Label.room_no'), operate: 'LIKE'},
                        // {field: 'serial_no', title: __('Serial_no'), operate: 'LIKE'},
                        {field: 'monitor_labels', title: __('Monitor_labels'), operate: 'LIKE'},
                        // {field: 'community_monitor_label_ids', title: __('Community_monitor_label_ids')},
                        // {field: 'alarm_image', title: __('Alarm_image'), operate: false, events: Table.api.events.image, formatter: Table.api.formatter.image},

                        {field: 'all_images', title: __('Alarm_image'), operate: false, events: Table.api.events.image, formatter: Table.api.formatter.images},
                        {field: 'snaptime', title: __('Snaptime'), operate: 'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        // {field: 'users_id', title: __('Users_id')},
                        {field: 'users.phone', title: __('Users.phone'), operate: 'LIKE'},
                        {field: 'users.nickName', title: __('Users.nickname'), operate: 'LIKE'},
                        {field: 'evidence_images', title: __('Evidence_images'), operate: false, events: Table.api.events.image, formatter: Table.api.formatter.images},
                        {field: 'check_time', title: __('Check_time'), operate:'RANGE', addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        // {field: 'community_monitor_point_id', title: __('Community_monitor_point_id')},
                        // {field: 'community_id', title: __('Community_id')},
                        // {field: 'company_id', title: __('Company_id')},
                        {field: 'createtime', title: __('Createtime'), operate: false, addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'updatetime', title: __('Updatetime'), operate: false, addclass:'datetimerange', autocomplete:false, formatter: Table.api.formatter.datetime},
                        {field: 'label.label_no', title: __('Label.label_no')},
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
                url: 'monitor/monitor_device_alarm/recyclebin' + location.search,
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
                                    url: 'monitor/monitor_device_alarm/restore',
                                    refresh: true
                                },
                                {
                                    name: 'Destroy',
                                    text: __('Destroy'),
                                    classname: 'btn btn-xs btn-danger btn-ajax btn-destroyit',
                                    icon: 'fa fa-times',
                                    url: 'monitor/monitor_device_alarm/destroy',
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
