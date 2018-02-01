<?php if (!defined('THINK_PATH')) exit(); /*a:4:{s:85:"/home/default/fastadmin/public/../application/admin/view/company/companyset/edit.html";i:1517369971;s:66:"/home/default/fastadmin/application/admin/view/layout/default.html";i:1517369971;s:63:"/home/default/fastadmin/application/admin/view/common/meta.html";i:1517369971;s:65:"/home/default/fastadmin/application/admin/view/common/script.html";i:1517369971;}*/ ?>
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
                                <form id="edit-form" class="form-horizontal" role="form" data-toggle="validator" method="POST" action="">

    <div class="form-group">
        <label for="c-name" class="control-label col-xs-12 col-sm-2"><?php echo __('Name'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-name" class="form-control" name="row[name]" type="text" value="<?php echo $row['name']; ?>">
        </div>
    </div>
    <div class="form-group">
        <label for="c-storename" class="control-label col-xs-12 col-sm-2"><?php echo __('Storename'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-storename" class="form-control" name="row[storename]" type="text" value="<?php echo $row['storename']; ?>">
        </div>
    </div>
    <div class="form-group">
        <label for="c-storeavatar" class="control-label col-xs-12 col-sm-2"><?php echo __('Storeavatar'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <div class="input-group">
                <input id="c-storeavatar" class="form-control" size="50" name="row[storeavatar]" type="text" value="<?php echo $row['storeavatar']; ?>">
                <div class="input-group-addon no-border no-padding">
                    <span><button type="button" id="plupload-storeavatar" class="btn btn-danger plupload" data-input-id="c-storeavatar" data-mimetype="image/gif,image/jpeg,image/png,image/jpg,image/bmp" data-multiple="false" data-preview-id="p-storeavatar"><i class="fa fa-upload"></i> <?php echo __('Upload'); ?></button></span>
                    <span><button type="button" id="fachoose-storeavatar" class="btn btn-primary fachoose" data-input-id="c-storeavatar" data-mimetype="image/*" data-multiple="false"><i class="fa fa-list"></i> <?php echo __('Choose'); ?></button></span>
                </div>
                <span class="msg-box n-right" for="c-storeavatar"></span>
            </div>
            <ul class="row list-inline plupload-preview" id="p-storeavatar"></ul>
        </div>
    </div>
    <div class="form-group">
        <label for="c-serveavatar" class="control-label col-xs-12 col-sm-2"><?php echo __('Serveavatar'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <div class="input-group">
                <input id="c-serveavatar" class="form-control" size="50" name="row[serveavatar]" type="text" value="<?php echo $row['serveavatar']; ?>">
                <div class="input-group-addon no-border no-padding">
                    <span><button type="button" id="plupload-serveavatar" class="btn btn-danger plupload" data-input-id="c-serveavatar" data-mimetype="image/gif,image/jpeg,image/png,image/jpg,image/bmp" data-multiple="false" data-preview-id="p-serveavatar"><i class="fa fa-upload"></i> <?php echo __('Upload'); ?></button></span>
                    <span><button type="button" id="fachoose-serveavatar" class="btn btn-primary fachoose" data-input-id="c-serveavatar" data-mimetype="image/*" data-multiple="false"><i class="fa fa-list"></i> <?php echo __('Choose'); ?></button></span>
                </div>
                <span class="msg-box n-right" for="c-serveavatar"></span>
            </div>
            <ul class="row list-inline plupload-preview" id="p-serveavatar"></ul>
        </div>
    </div>
    <div class="form-group">
        <label for="c-companyscaledata" class="control-label col-xs-12 col-sm-2"><?php echo __('Companyscaledata'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            
            <div class="radio">
            <?php if(is_array($companyscaledataList) || $companyscaledataList instanceof \think\Collection || $companyscaledataList instanceof \think\Paginator): if( count($companyscaledataList)==0 ) : echo "" ;else: foreach($companyscaledataList as $key=>$vo): ?>
            <label for="row[companyscaledata]-<?php echo $key; ?>"><input id="row[companyscaledata]-<?php echo $key; ?>" name="row[companyscaledata]" type="radio" value="<?php echo $key; ?>" <?php if(in_array(($key), is_array($row['companyscaledata'])?$row['companyscaledata']:explode(',',$row['companyscaledata']))): ?>checked<?php endif; ?> /> <?php echo $vo; ?></label> 
            <?php endforeach; endif; else: echo "" ;endif; ?>
            </div>

        </div>
    </div>
    <div class="form-group">
        <label for="c-companytime" class="control-label col-xs-12 col-sm-2"><?php echo __('Companytime'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-companytime" class="form-control datetimepicker" data-date-format="YYYY-MM-DD" data-use-current="true" name="row[companytime]" type="text" value="<?php echo $row['companytime']; ?>">
        </div>
    </div>
    <div class="form-group">
        <label for="c-companyaddress" class="control-label col-xs-12 col-sm-2"><?php echo __('Companyaddress'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <textarea id="c-companyaddress" class="form-control " rows="5" name="row[companyaddress]" cols="50"><?php echo $row['companyaddress']; ?></textarea>
        </div>
    </div>
    <div class="form-group">
        <label for="c-companyhttp" class="control-label col-xs-12 col-sm-2"><?php echo __('Companyhttp'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <input id="c-companyhttp" class="form-control" name="row[companyhttp]" type="text" value="<?php echo $row['companyhttp']; ?>">
        </div>
    </div>
    <div class="form-group">
        <label for="c-companresourcesdata" class="control-label col-xs-12 col-sm-2"><?php echo __('Companresourcesdata'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            
            <div class="checkbox">
            <?php if(is_array($companresourcesdataList) || $companresourcesdataList instanceof \think\Collection || $companresourcesdataList instanceof \think\Paginator): if( count($companresourcesdataList)==0 ) : echo "" ;else: foreach($companresourcesdataList as $key=>$vo): ?>
            <label for="row[companresourcesdata][]-<?php echo $key; ?>"><input id="row[companresourcesdata][]-<?php echo $key; ?>" name="row[companresourcesdata][]" type="checkbox" value="<?php echo $key; ?>" <?php if(in_array(($key), is_array($row['companresourcesdata'])?$row['companresourcesdata']:explode(',',$row['companresourcesdata']))): ?>checked<?php endif; ?> /> <?php echo $vo; ?></label> 
            <?php endforeach; endif; else: echo "" ;endif; ?>
            </div>

        </div>
    </div>
    <div class="form-group">
        <label for="c-resourcessuperiority" class="control-label col-xs-12 col-sm-2"><?php echo __('Resourcessuperiority'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            <textarea id="c-resourcessuperiority" class="form-control " rows="5" name="row[resourcessuperiority]" cols="50"><?php echo $row['resourcessuperiority']; ?></textarea>
        </div>
    </div>
    <div class="form-group">
        <label for="c-offlinestoredata" class="control-label col-xs-12 col-sm-2"><?php echo __('Offlinestoredata'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            
            <div class="radio">
            <?php if(is_array($offlinestoredataList) || $offlinestoredataList instanceof \think\Collection || $offlinestoredataList instanceof \think\Paginator): if( count($offlinestoredataList)==0 ) : echo "" ;else: foreach($offlinestoredataList as $key=>$vo): ?>
            <label for="row[offlinestoredata]-<?php echo $key; ?>"><input id="row[offlinestoredata]-<?php echo $key; ?>" name="row[offlinestoredata]" type="radio" value="<?php echo $key; ?>" <?php if(in_array(($key), is_array($row['offlinestoredata'])?$row['offlinestoredata']:explode(',',$row['offlinestoredata']))): ?>checked<?php endif; ?> /> <?php echo $vo; ?></label> 
            <?php endforeach; endif; else: echo "" ;endif; ?>
            </div>

        </div>
    </div>
    <div class="form-group">
        <label for="c-cooperationplatformdata" class="control-label col-xs-12 col-sm-2"><?php echo __('Cooperationplatformdata'); ?>:</label>
        <div class="col-xs-12 col-sm-8">
            
            <div class="checkbox">
            <?php if(is_array($cooperationplatformdataList) || $cooperationplatformdataList instanceof \think\Collection || $cooperationplatformdataList instanceof \think\Paginator): if( count($cooperationplatformdataList)==0 ) : echo "" ;else: foreach($cooperationplatformdataList as $key=>$vo): ?>
            <label for="row[cooperationplatformdata][]-<?php echo $key; ?>"><input id="row[cooperationplatformdata][]-<?php echo $key; ?>" name="row[cooperationplatformdata][]" type="checkbox" value="<?php echo $key; ?>" <?php if(in_array(($key), is_array($row['cooperationplatformdata'])?$row['cooperationplatformdata']:explode(',',$row['cooperationplatformdata']))): ?>checked<?php endif; ?> /> <?php echo $vo; ?></label> 
            <?php endforeach; endif; else: echo "" ;endif; ?>
            </div>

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