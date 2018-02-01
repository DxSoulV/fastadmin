<?php if (!defined('THINK_PATH')) exit(); /*a:4:{s:84:"/home/default/fastadmin/public/../application/admin/view/product/productday/add.html";i:1517369971;s:66:"/home/default/fastadmin/application/admin/view/layout/default.html";i:1517369971;s:63:"/home/default/fastadmin/application/admin/view/common/meta.html";i:1517369971;s:65:"/home/default/fastadmin/application/admin/view/common/script.html";i:1517369971;}*/ ?>
<!DOCTYPE html>
<html lang="<?php echo $config['language']; ?>">
    <head>
        <meta charset="utf-8">
<title><?php echo (isset($title) && ($title !== '')?$title:''); ?></title>
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
<meta name="renderer" content="webkit">

<link rel="shortcut icon" href="/assets/img/favicon.ico" />
<!-- Loading Bootstrap -->
<link href="/assets/css/backend<?php echo \think\Config::get('app_debug')?'':'.min'; ?>.css?v=<?php echo \think\Config::get('site.version'); ?>" rel="stylesheet">

<!-- HTML5 shim, for IE6-8 support of HTML5 elements. All other JS at the end of file. -->
<!--[if lt IE 9]>
  <script src="/assets/js/html5shiv.js"></script>
  <script src="/assets/js/respond.min.js"></script>
<![endif]-->
<script type="text/javascript">
    var require = {
        config:  <?php echo json_encode($config); ?>
    };
</script>
    </head>

    <body class="inside-header inside-aside <?php echo defined('IS_DIALOG') && IS_DIALOG ? 'is-dialog' : ''; ?>">
        <div id="main" role="main">
            <div class="tab-content tab-addtabs">
                <div id="content">
                    <div class="row">
                        <div class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
                            <section class="content-header hide">
                                <h1>
                                    <?php echo __('Dashboard'); ?>
                                    <small><?php echo __('Control panel'); ?></small>
                                </h1>
                            </section>
                            <?php if(!IS_DIALOG): ?>
                            <!-- RIBBON -->
                            <div id="ribbon">
                                <ol class="breadcrumb pull-left">
                                    <li><a href="dashboard" class="addtabsit"><i class="fa fa-dashboard"></i> <?php echo __('Dashboard'); ?></a></li>
                                </ol>
                                <ol class="breadcrumb pull-right">
                                    <?php foreach($breadcrumb as $vo): ?>
                                    <li><a href="javascript:;" data-url="<?php echo $vo['url']; ?>"><?php echo $vo['title']; ?></a></li>
                                    <?php endforeach; ?>
                                </ol>
                            </div>
                            <!-- END RIBBON -->
                            <?php endif; ?>
                            <div class="content">
                                <form id="add-form" class="form-horizontal" role="form" data-toggle="validator" method="POST" action="">

    <div class="form-group">
        <label for="c-name" class="control-label col-xs-12 col-sm-2"><?php echo __('Name'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-name" class="form-control" name="row[name]" type="text">
        </div>
    </div>
    <div class="form-group">
        <label for="c-lightwords" class="control-label col-xs-12 col-sm-2"><?php echo __('Lightwords'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-lightwords" class="form-control" name="row[lightwords]" type="text">
        </div>
    </div>
    <div class="form-group">
        <label for="c-destination" class="control-label col-xs-12 col-sm-2"><?php echo __('Destination'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-destination" class="form-control" name="row[destination]" type="text">
        </div>
    </div>
    <div class="form-group">
        <label for="c-homeimages" class="control-label col-xs-12 col-sm-2"><?php echo __('Homeimages'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <div class="input-group">
                <input id="c-homeimages" class="form-control" size="50" name="row[homeimages]" type="text">
                <div class="input-group-addon no-border no-padding">
                    <span><button type="button" id="plupload-homeimages" class="btn btn-danger plupload" data-input-id="c-homeimages" data-mimetype="image/gif,image/jpeg,image/png,image/jpg,image/bmp" data-multiple="true" data-preview-id="p-homeimages"><i class="fa fa-upload"></i> <?php echo __('Upload'); ?></button></span>
                    <span><button type="button" id="fachoose-homeimages" class="btn btn-primary fachoose" data-input-id="c-homeimages" data-mimetype="image/*" data-multiple="true"><i class="fa fa-list"></i> <?php echo __('Choose'); ?></button></span>
                </div>
                <span class="msg-box n-right" for="c-homeimages"></span>
            </div>
            <ul class="row list-inline plupload-preview" id="p-homeimages"></ul>
        </div>
    </div>
    <div class="form-group">
        <label for="c-cost_production" class="control-label col-xs-12 col-sm-2"><?php echo __('Cost_production'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-cost_production" class="form-control" name="row[cost_production]" type="number">
        </div>
    </div>
    <div class="form-group">
        <label for="c-advancedata" class="control-label col-xs-12 col-sm-2"><?php echo __('Advancedata'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            
            <div class="radio">
            <?php if(is_array($advancedataList) || $advancedataList instanceof \think\Collection || $advancedataList instanceof \think\Paginator): if( count($advancedataList)==0 ) : echo "" ;else: foreach($advancedataList as $key=>$vo): ?>
            <label for="row[advancedata]-<?php echo $key; ?>"><input id="row[advancedata]-<?php echo $key; ?>" name="row[advancedata]" type="radio" value="<?php echo $key; ?>" <?php if(in_array(($key), explode(',',"advancedata 0"))): ?>checked<?php endif; ?> /> <?php echo $vo; ?></label> 
            <?php endforeach; endif; else: echo "" ;endif; ?>
            </div>

        </div>
    </div>
    <div class="form-group">
        <label for="c-explanation" class="control-label col-xs-12 col-sm-2"><?php echo __('Explanation'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-explanation" class="form-control" name="row[explanation]" type="text">
        </div>
    </div>
    <div class="form-group">
        <label for="c-travel_template_information" class="control-label col-xs-12 col-sm-2"><?php echo __('Travel_template_information'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-travel_template_information" class="form-control" name="row[travel_template_information]" type="text">
        </div>
    </div>
    <div class="form-group">
        <label for="c-out_postion" class="control-label col-xs-12 col-sm-2"><?php echo __('Out_postion'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-out_postion" class="form-control" name="row[out_postion]" type="text">
        </div>
    </div>
    <div class="form-group">
        <label for="c-supplier" class="control-label col-xs-12 col-sm-2"><?php echo __('Supplier'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-supplier" class="form-control" name="row[supplier]" type="text">
        </div>
    </div>
    <div class="form-group">
        <label for="c-supplier_price" class="control-label col-xs-12 col-sm-2"><?php echo __('Supplier_price'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-supplier_price" class="form-control" name="row[supplier_price]" type="number">
        </div>
    </div>
    <div class="form-group">
        <label for="c-supplier_start" class="control-label col-xs-12 col-sm-2"><?php echo __('Supplier_start'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-supplier_start" class="form-control datetimepicker" data-date-format="YYYY-MM-DD" data-use-current="true" name="row[supplier_start]" type="text" value="<?php echo date('Y-m-d'); ?>">
        </div>
    </div>
    <div class="form-group">
        <label for="c-supplier_end" class="control-label col-xs-12 col-sm-2"><?php echo __('Supplier_end'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-supplier_end" class="form-control datetimepicker" data-date-format="YYYY-MM-DD" data-use-current="true" name="row[supplier_end]" type="text" value="<?php echo date('Y-m-d'); ?>">
        </div>
    </div>
    <div class="form-group">
        <label for="c-introductioncontent" class="control-label col-xs-12 col-sm-2"><?php echo __('Introductioncontent'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <textarea id="c-introductioncontent" class="form-control editor" rows="5" name="row[introductioncontent]" cols="50"></textarea>
        </div>
    </div>
    <div class="form-group">
        <label for="c-trip_length" class="control-label col-xs-12 col-sm-2"><?php echo __('Trip_length'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-trip_length" class="form-control" name="row[trip_length]" type="number">
        </div>
    </div>
    <div class="form-group">
        <label for="c-trip_theme" class="control-label col-xs-12 col-sm-2"><?php echo __('Trip_theme'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-trip_theme" class="form-control" name="row[trip_theme]" type="text">
        </div>
    </div>
    <div class="form-group">
        <label for="c-images" class="control-label col-xs-12 col-sm-2"><?php echo __('Images'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <div class="input-group">
                <input id="c-images" class="form-control" size="50" name="row[images]" type="text">
                <div class="input-group-addon no-border no-padding">
                    <span><button type="button" id="plupload-images" class="btn btn-danger plupload" data-input-id="c-images" data-mimetype="image/gif,image/jpeg,image/png,image/jpg,image/bmp" data-multiple="true" data-preview-id="p-images"><i class="fa fa-upload"></i> <?php echo __('Upload'); ?></button></span>
                    <span><button type="button" id="fachoose-images" class="btn btn-primary fachoose" data-input-id="c-images" data-mimetype="image/*" data-multiple="true"><i class="fa fa-list"></i> <?php echo __('Choose'); ?></button></span>
                </div>
                <span class="msg-box n-right" for="c-images"></span>
            </div>
            <ul class="row list-inline plupload-preview" id="p-images"></ul>
        </div>
    </div>
    <div class="form-group">
        <label for="c-infomation" class="control-label col-xs-12 col-sm-2"><?php echo __('Infomation'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <textarea id="c-infomation" class="form-control " rows="5" name="row[infomation]" cols="50"></textarea>
        </div>
    </div>
    <div class="form-group">
        <label for="c-descriptioncontent" class="control-label col-xs-12 col-sm-2"><?php echo __('Descriptioncontent'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <textarea id="c-descriptioncontent" class="form-control editor" rows="5" name="row[descriptioncontent]" cols="50"></textarea>
        </div>
    </div>
    <div class="form-group">
        <label for="c-useinfocontent" class="control-label col-xs-12 col-sm-2"><?php echo __('Useinfocontent'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <textarea id="c-useinfocontent" class="form-control editor" rows="5" name="row[useinfocontent]" cols="50"></textarea>
        </div>
    </div>
    <div class="form-group">
        <label for="c-informationcontent" class="control-label col-xs-12 col-sm-2"><?php echo __('Informationcontent'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <textarea id="c-informationcontent" class="form-control editor" rows="5" name="row[informationcontent]" cols="50"></textarea>
        </div>
    </div>
    <div class="form-group">
        <label for="c-in_stock" class="control-label col-xs-12 col-sm-2"><?php echo __('In_stock'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-in_stock" class="form-control" name="row[in_stock]" type="number">
        </div>
    </div>
    <div class="form-group">
        <label for="c-list" class="control-label col-xs-12 col-sm-2"><?php echo __('List'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
                        
            <select  id="c-list" class="form-control selectpicker" name="row[list]">
                <?php if(is_array($listList) || $listList instanceof \think\Collection || $listList instanceof \think\Paginator): if( count($listList)==0 ) : echo "" ;else: foreach($listList as $key=>$vo): ?>
                    <option value="<?php echo $key; ?>" <?php if(in_array(($key), explode(',',"0"))): ?>selected<?php endif; ?>><?php echo $vo; ?></option>
                <?php endforeach; endif; else: echo "" ;endif; ?>
            </select>

        </div>
    </div>
    <div class="form-group layer-footer">
        <label class="control-label col-xs-12 col-sm-2"></label>
        <div class="col-xs-12 col-sm-8">
            <button type="submit" class="btn btn-success btn-embossed disabled"><?php echo __('OK'); ?></button>
            <button type="reset" class="btn btn-default btn-embossed"><?php echo __('Reset'); ?></button>
        </div>
    </div>
</form>

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <script src="/assets/js/require.js" data-main="/assets/js/require-backend<?php echo \think\Config::get('app_debug')?'':'.min'; ?>.js?v=<?php echo $site['version']; ?>"></script>
    </body>
</html>