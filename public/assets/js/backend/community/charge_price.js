define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            // 初始化表格参数配置
            Table.api.init({
                extend: {
                    index_url: 'community/charge_price/index' + location.search,
                    add_url: 'community/charge_price/add',
                    edit_url: 'community/charge_price/edit',
                    del_url: 'community/charge_price/del',
                    multi_url: 'community/charge_price/multi',
                    import_url: 'community/charge_price/import',
                    table: 'community_charge_price',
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
                        {field: 'time_unit', title: __('Time_unit'), operate: false},
                        {field: 'time_num', title: __('Time_num'), operate: false},
                        {field: 'price_unit', title: __('Price_unit'), operate: false},
                        {field: 'price_num', title: __('Price_num'), operate: false},
                        // {field: 'community_id', title: __('Community_id')},
                        // {field: 'company_id', title: __('Company_id')},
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
                url: 'community/charge_price/recyclebin' + location.search,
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
                                    url: 'community/charge_price/restore',
                                    refresh: true
                                },
                                {
                                    name: 'Destroy',
                                    text: __('Destroy'),
                                    classname: 'btn btn-xs btn-danger btn-ajax btn-destroyit',
                                    icon: 'fa fa-times',
                                    url: 'community/charge_price/destroy',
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
            $(document).on("fa.event.appendfieldlist", '.btn-append', function(){
                //通用的表单组件事件绑定和组件渲染
                Form.events.datetimepicker($("form"));
            });
            console.log($(".add-form .fieldlist .form-inline").size());
            console.log($(".add-form .fieldlist .form-inline").last());
            console.log($(".add-form .fieldlist .form-inline").last().find('input[id="end"]'));
            console.log($(".add-form .fieldlist .form-inline").last().find('input[id="end"]').val());
            $(".add-form .fieldlist .form-inline").last().find('input[id="end"]').attr("disabled", "true");
            $(".add-form .fieldlist .form-inline").last().find('input[id="end"]').val("23:59");
            console.log("comes here end");
        },
        edit: function () {
            Controller.api.bindevent();
            $(document).on("fa.event.appendfieldlist", '.btn-append', function(){
                //通用的表单组件事件绑定和组件渲染
                Form.events.datetimepicker($("form"));
            });
        },
        api: {
            bindevent: function () {
                Form.api.bindevent($("form[role=form]"));
            }
        }
    };
    return Controller;
});
