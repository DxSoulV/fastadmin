define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'travelnotes/travelnotes/index',
                    add_url: 'travelnotes/travelnotes/add',
                    edit_url: 'travelnotes/travelnotes/edit',
                    del_url: 'travelnotes/travelnotes/del',
                    multi_url: 'travelnotes/travelnotes/multi',
                    table: 'travelnotes',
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
                        {field: 'image', title: __('Image'), formatter: Table.api.formatter.image},
                        {field: 'title', title: __('Title')},
                        {field: 'userid', title: __('Userid')},
                        {field: 'create_time', title: __('Create_time'), operate:'RANGE', addclass:'datetimerange', formatter: Table.api.formatter.datetime},
                        {field: 'update_time', title: __('Update_time'), operate:'RANGE', addclass:'datetimerange', formatter: Table.api.formatter.datetime},
                        {field: 'read_number', title: __('Read_number')},
                        {field: 'star', title: __('Star'), visible:false, searchList: {"star 1":__('Star 1'),"star 2":__('Star 2'),"star 3":__('Star 3'),"star 4":__('Star 4'),"star 5":__('Star 5')}},
                        {field: 'star_text', title: __('Star'), operate:false},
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