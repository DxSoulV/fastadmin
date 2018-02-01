define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'company/companyset/index',
                    add_url: 'company/companyset/add',
                    edit_url: 'company/companyset/edit',
                    del_url: 'company/companyset/del',
                    multi_url: 'company/companyset/multi',
                    table: 'company_set',
                }
            });

            var table = $("#table");

            // 初始化表格
            table.bootstrapTable({
                url: $.fn.bootstrapTable.defaults.extend.index_url,
                pk: 'id',
                sortName: 'id',
                columns: [
                    [
                        {checkbox: true},
                        {field: 'id', title: __('Id')},
                        {field: 'name', title: __('Name')},
                        {field: 'storename', title: __('Storename')},
                        {field: 'storeavatar', title: __('Storeavatar')},
                        {field: 'serveavatar', title: __('Serveavatar')},
                        {field: 'companyscaledata', title: __('Companyscaledata'), visible:false, searchList: {"companyscaledata 1":__('Companyscaledata 1'),"companyscaledata 2":__('Companyscaledata 2'),"companyscaledata 3":__('Companyscaledata 3'),"companyscaledata 4":__('Companyscaledata 4'),"companyscaledata 5":__('Companyscaledata 5')}},
                        {field: 'companyscaledata_text', title: __('Companyscaledata'), operate:false},
                        {field: 'companytime', title: __('Companytime'), operate:'RANGE', addclass:'datetimerange'},
                        {field: 'companyaddress', title: __('Companyaddress')},
                        {field: 'companyhttp', title: __('Companyhttp')},
                        {field: 'companresourcesdata', title: __('Companresourcesdata'), visible:false, searchList: {"companresourcesdata 1":__('Companresourcesdata 1'),"companresourcesdata 2":__('Companresourcesdata 2'),"companresourcesdata 3":__('Companresourcesdata 3'),"companresourcesdata 4":__('Companresourcesdata 4'),"companresourcesdata 5":__('Companresourcesdata 5'),"companresourcesdata 6":__('Companresourcesdata 6'),"companresourcesdata 7":__('Companresourcesdata 7'),"companresourcesdata 8":__('Companresourcesdata 8'),"companresourcesdata 9":__('Companresourcesdata 9')}},
                        {field: 'companresourcesdata_text', title: __('Companresourcesdata'), operate:false, formatter: Table.api.formatter.label},
                        {field: 'resourcessuperiority', title: __('Resourcessuperiority')},
                        {field: 'offlinestoredata', title: __('Offlinestoredata'), visible:false, searchList: {"offlinestoredata 1":__('Offlinestoredata 1'),"offlinestoredata 2":__('Offlinestoredata 2'),"offlinestoredata 3":__('Offlinestoredata 3'),"offlinestoredata 4":__('Offlinestoredata 4'),"offlinestoredata 5":__('Offlinestoredata 5'),"offlinestoredata 6":__('Offlinestoredata 6')}},
                        {field: 'offlinestoredata_text', title: __('Offlinestoredata'), operate:false},
                        {field: 'cooperationplatformdata', title: __('Cooperationplatformdata'), visible:false, searchList: {"cooperationplatformdata 1":__('Cooperationplatformdata 1'),"cooperationplatformdata 2":__('Cooperationplatformdata 2'),"cooperationplatformdata 3":__('Cooperationplatformdata 3'),"cooperationplatformdata 4":__('Cooperationplatformdata 4'),"cooperationplatformdata 5":__('Cooperationplatformdata 5'),"cooperationplatformdata 6":__('Cooperationplatformdata 6'),"cooperationplatformdata 7":__('Cooperationplatformdata 7'),"cooperationplatformdata 8":__('Cooperationplatformdata 8'),"cooperationplatformdata 9":__('Cooperationplatformdata 9'),"cooperationplatformdata 10":__('Cooperationplatformdata 10')}},
                        {field: 'cooperationplatformdata_text', title: __('Cooperationplatformdata'), operate:false, formatter: Table.api.formatter.label},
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