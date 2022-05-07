<?php

namespace app\common\service;

use app\common\library\wechat\WxSubMsg;
use app\common\model\User as UserModel;
use app\common\model\Wxapp as WxappModel;
use app\common\model\WechatSubscribeTemplate as WechatSubscribeTemplateModel;
use app\common\model\Setting as SettingModel;
use app\common\model\dealer\Setting as DealerSettingModel;
use app\common\model\sharing\Setting as SharingSettingModel;
use app\common\service\wxapp\FormId as FormIdService;
use app\common\enum\OrderType as OrderTypeEnum;
use app\common\library\wechat\WxTplMsg;
use app\common\library\sms\Driver as SmsDriver;
use think\Request;

/**
 * 消息通知服务
 * Class Message
 * @package app\common\service
 */
class Message
{
    private $env = "prod";

    private $wechatSubTmpl = null;

    // 页面链接
    private $urls = [
        OrderTypeEnum::MASTER => 'pages/order/index',
        OrderTypeEnum::CHARGE => 'pages/order/index',
        OrderTypeEnum::SHARING => 'pages/sharing/order/detail/detail',
    ];

    /**
     * 构造方法
     * Device constructor.
     * @throws \think\exception\DbException
     */
    public function __construct($company_id)
    {
        $domain = Request::instance()->domain();
        log_write("the domain in message is: " . $domain);
        if(strpos($domain, 'dev.')!==false) {
            $this->env = 'dev';
        } else if(strpos($domain, 'stage.')!==false) {
            $this->env = 'stage';
        }
        $this->wechatSubTmpl = WechatSubscribeTemplateModel::get(['company_id'=>$company_id]);
    }

    /**
     * 设备充电启动通知
     * @param \think\Model $order
     * @param int $orderType 订单类型 (10商城订单 20拼团订单)
     * @return bool
     * @throws \app\common\exception\BaseException
     * @throws \think\Exception
     * @throws \think\exception\DbException
     */
    public function chargeStart($order, $user, $orderType = OrderTypeEnum::MASTER)
    {
        // 1. 微信订阅消息消息
        if ($this->wechatSubTmpl==null || empty($this->wechatSubTmpl['charge_start_template'])) {
            return false;
        }
        // 发送订阅消息
        $this->sendSubscribeMessage($order['company_id'], [
            'touser' => $user['open_id'],
            'template_id' => $this->wechatSubTmpl['charge_start_template'],
            'page' => $this->urls[$orderType] . '?order_no=' . $order['order_no'],
            'data' => [
                // 订单编号
                'character_string1' => $order['order_no'],
                // 设备编号
                'character_string6' => $order['serial_no'],
                // 开始时间
                'time4' => date('Y-m-d H:i:s', $order['createtime']),
                // 订单内容
                'thing10' => '充电' . $order['charge_times'] . "小时",
                // 备注
                'thing12' => "已启动充电，请检查车辆是否在充电！",
            ],
            'miniprogram_state' => $this->env == 'prod' ? 'formal' : ($this->env == 'stage' ? 'trial' : 'developer')
        ]);
    }

    /**
     * 设备充电异常通知
     * @param \think\Model $order
     * @param \think\Model $user
     * @param int $orderType 订单类型 (10商城订单 20拼团订单)
     * @return bool
     * @throws \app\common\exception\BaseException
     * @throws \think\Exception
     * @throws \think\exception\DbException
     */
    public function chargeException($order, $user, $orderType = OrderTypeEnum::MASTER)
    {
        // 1. 微信订阅消息消息
        if ($this->wechatSubTmpl==null || empty($this->wechatSubTmpl['charge_exception_template'])) {
            return false;
        }
        // 发送订阅消息
        $this->sendSubscribeMessage($order['company_id'], [
            'touser' => $user['open_id'],
            'template_id' => $this->wechatSubTmpl['charge_exception_template'],
            'page' => $this->urls[$orderType] . '?order_no=' . $order['order_no'],
            'data' => [
                // 订单编号
                'character_string5' => $order['order_no'],
                // 充电桩编号 - todo
//                'number1' => $order['serial_no'],
                'number1' => $order['order_no'],
                // 异常信息
                'thing3' => $order['exception'],
                // 异常时间
                'time2' => date('Y-m-d H:i:s'),
                // 温馨提示
                'thing6' => '请联系在线客服或者线下物业进行处理',
            ],
            'miniprogram_state' => $this->env == 'prod' ? 'formal' : ($this->env == 'stage' ? 'trial' : 'developer')
        ]);
    }

    /**
     * 设备充电结算通知
     * @param \think\Model $order
     * @param \think\Model $user
     * @param int $orderType
     * @return bool
     * @throws \app\common\exception\BaseException
     * @throws \think\Exception
     * @throws \think\exception\DbException
     */
    public function chargeComplete($order, $user, $orderType = OrderTypeEnum::CHARGE)
    {
        // 1. 微信订阅消息消息
        if ($this->wechatSubTmpl==null || empty($this->wechatSubTmpl['charge_complete_template'])) {
            return false;
        }
        // 发送订阅消息
        $this->sendSubscribeMessage($order['company_id'], [
            'touser' => $user['open_id'],
            'template_id' => $this->wechatSubTmpl['charge_complete_template'],
            'page' => $this->urls[$orderType] . '?order_no=' . $order['order_no'],
            'data' => [
                // 订单编号
                'character_string9' => $order['order_no'],
                // 充电桩编号
                'character_string12' => $order['serial_no'],
                // 充电时长
                'thing6' => $order['settle_charge_times'],
                // 断电方式
                'thing7' => $order['power_num'] <= $order['settle_power_num'] ? "充满自停" : "手动停止",
                // 温馨提示
                'amount4' => $order['settle_power_num'],
            ],
            'miniprogram_state' => $this->env == 'prod' ? 'formal' : ($this->env == 'stage' ? 'trial' : 'developer')
        ]);
    }

    /**
     * 电单车监控告警通知
     * @param \think\Model $order
     * @param \think\Model $user
     * @param int $orderType
     * @return bool
     * @throws \app\common\exception\BaseException
     * @throws \think\Exception
     * @throws \think\exception\DbException
     */
    public function monitorAlarm($order, $user, $orderType = OrderTypeEnum::CHARGE)
    {
        // 1. 微信订阅消息消息
        if ($this->wechatSubTmpl==null || empty($this->wechatSubTmpl['monitor_alarm_template'])) {
            return false;
        }
        // 发送订阅消息
        $this->sendSubscribeMessage($order['company_id'], [
            'touser' => $user['open_id'],
            'template_id' => $this->wechatSubTmpl['monitor_alarm_template'],
            'page' => $this->urls[$orderType] . '?order_no=' . $order['order_no'],
            'data' => [
                // 订单编号
                'character_string9' => $order['order_no'],
                // 充电桩编号
                'character_string12' => $order['serial_no'],
                // 充电时长
                'thing6' => $order['settle_charge_times'],
                // 断电方式
                'thing7' => $order['power_num'] <= $order['settle_power_num'] ? "充满自停" : "手动停止",
                // 温馨提示
                'amount4' => $order['settle_power_num'],
            ],
            'miniprogram_state' => $this->env == 'prod' ? 'formal' : ($this->env == 'stage' ? 'trial' : 'developer')
        ]);
    }

    /**
     * 订单支付成功后通知
     * @param \think\Model $order
     * @param int $orderType 订单类型 (10商城订单 20拼团订单)
     * @return bool
     * @throws \app\common\exception\BaseException
     * @throws \think\Exception
     * @throws \think\exception\DbException
     */
    public function payment($order, $orderType = OrderTypeEnum::MASTER)
    {
        // 1. 微信模板消息
        $template = SettingModel::getItem('tplMsg', $order['wxapp_id'])['payment'];
        if (!$template['is_enable'] || empty($template['template_id'])) {
            return false;
        }
        // 获取可用的formid
        if (!$formId = FormIdService::getAvailableFormId($order['user_id'])) {
            return false;
        }
        // 页面链接
        $urls = [
            OrderTypeEnum::MASTER => 'pages/order/detail',
            OrderTypeEnum::SHARING => 'pages/sharing/order/detail/detail',
        ];
        // 发送模板消息
        $status = $this->sendTemplateMessage($order['wxapp_id'], [
            'touser' => $order['user']['open_id'],
            'template_id' => $template['template_id'],
            'page' => $urls[$orderType] . '?order_id=' . $order['order_id'],
            'form_id' => $formId['form_id'],
            'data' => [
                // 订单编号
                'keyword1' => $order['order_no'],
                // 支付时间
                'keyword2' => date('Y-m-d H:i:s', $order['pay_time']),
                // 订单金额
                'keyword3' => $order['pay_price'],
                // 商品名称
                'keyword4' => $this->formatGoodsName($order['goods']),
            ]
        ]);
        // 标记formid已使用
        $status === true && FormIdService::setIsUsed($formId['id']);
        // 2. 商家短信通知
        $smsConfig = SettingModel::getItem('sms', $order['wxapp_id']);
        $SmsDriver = new SmsDriver($smsConfig);
        return $SmsDriver->sendSms('order_pay', ['order_no' => $order['order_no']]);
    }

    /**
     * 后台发货通知
     * @param \think\Model $order
     * @param int $orderType 订单类型 (10商城订单 20拼团订单)
     * @return bool
     * @throws \app\common\exception\BaseException
     * @throws \think\Exception
     * @throws \think\exception\DbException
     */
    public function delivery($order, $orderType = OrderTypeEnum::MASTER)
    {
        // 微信模板消息
        $template = SettingModel::getItem('tplMsg', $order['wxapp_id'])['delivery'];
        if (!$template['is_enable'] || empty($template['template_id'])) {
            return false;
        }
        // 获取可用的formid
        if (!$formId = FormIdService::getAvailableFormId($order['user_id'])) {
            return false;
        }
        // 页面链接
        $urls = [
            OrderTypeEnum::MASTER => 'pages/order/detail',
            OrderTypeEnum::SHARING => 'pages/sharing/order/detail/detail',
        ];
        // 发送模板消息
        $status = $this->sendTemplateMessage($order['wxapp_id'], [
            'touser' => $order['user']['open_id'],
            'template_id' => $template['template_id'],
            'page' => $urls[$orderType] . '?order_id=' . $order['order_id'],
            'form_id' => $formId['form_id'],
            'data' => [
                // 订单编号
                'keyword1' => $order['order_no'],
                // 商品信息
                'keyword2' => $this->formatGoodsName($order['goods']),
                // 收货人
                'keyword3' => $order['address']['name'],
                // 收货地址
                'keyword4' => implode('', $order['address']['region']) . $order['address']['detail'],
                // 物流公司
                'keyword5' => $order['express']['express_name'],
                // 物流单号
                'keyword6' => $order['express_no'],
            ]
        ]);
        // 标记formid已使用
        $status === true && FormIdService::setIsUsed($formId['id']);
        return $status;
    }

    /**
     * 后台售后单状态通知
     * @param \think\Model $refund
     * @param $order_no
     * @param int $orderType 订单类型 (10商城订单 20拼团订单)
     * @return bool
     * @throws \app\common\exception\BaseException
     * @throws \think\Exception
     * @throws \think\exception\DbException
     */
    public function refund($refund, $order_no, $orderType = OrderTypeEnum::MASTER)
    {
        // 微信模板消息
        $template = SettingModel::getItem('tplMsg', $refund['wxapp_id'])['refund'];
        if (!$template['is_enable'] || empty($template['template_id'])) {
            return false;
        }
        // 获取可用的formid
        if (!$formId = FormIdService::getAvailableFormId($refund['user_id'])) {
            return false;
        }
        // 页面链接
        $urls = [
            OrderTypeEnum::MASTER => 'pages/order/refund/index',
            OrderTypeEnum::SHARING => 'pages/sharing/order/refund/index',
        ];
        // 发送模板消息
        $status = $this->sendTemplateMessage($refund['wxapp_id'], [
            'touser' => $refund['user']['open_id'],
            'template_id' => $template['template_id'],
            'page' => $urls[$orderType],
            'form_id' => $formId['form_id'],
            'data' => [
                // 售后类型
                'keyword1' => $refund['type']['text'],
                // 状态
                'keyword2' => $refund['status']['text'],
                // 订单号
                'keyword3' => $order_no,
                // 商品名称
                'keyword4' => $refund['order_goods']['goods_name'],
                // 申请时间
                'keyword5' => $refund['create_time'],
                // 申请原因
                'keyword6' => $refund['apply_desc'],
            ]
        ]);
        // 标记formid已使用
        FormIdService::setIsUsed($formId['id']);
        return $status;
    }

    /**
     * 拼团拼单状态通知
     * @param \app\common\model\sharing\Active $active
     * @param string $status_text
     * @return bool
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function sharingActive($active, $status_text)
    {
        // 微信模板消息
        $config = SharingSettingModel::getItem('basic', $active['wxapp_id']);
        if (empty($config['tpl_msg_id'])) {
            return false;
        }
        foreach ($active['users'] as $item) {
            // 获取可用的formid
            if (!$formId = FormIdService::getAvailableFormId($item['user']['user_id'])) {
                continue;
            }
            // 发送模板消息
            $this->sendTemplateMessage($active['wxapp_id'], [
                'touser' => $item['user']['open_id'],
                'template_id' => $config['tpl_msg_id'],
                'page' => 'pages/sharing/active/index?active_id=' . $active['active_id'],
                'form_id' => $formId['form_id'],
                'data' => [
                    // 订单编号
                    'keyword1' => $item['sharing_order']['order_no'],
                    // 商品名称
                    'keyword2' => $active['goods']['goods_name'],
                    // 拼团价格
                    'keyword3' => $item['sharing_order']['pay_price'],
                    // 拼团人数
                    'keyword4' => $active['people'],
                    // 拼团时间
                    'keyword5' => $item['create_time'],
                    // 拼团结果
                    'keyword6' => $status_text,
                ]
            ]);
            // 标记formid已使用
            FormIdService::setIsUsed($formId['id']);
        }
        return true;
    }

    /**
     * 分销商提现审核通知
     * @param \app\common\model\dealer\Withdraw $withdraw
     * @return bool
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function withdraw($withdraw)
    {
        // 模板消息id
        $template = DealerSettingModel::getItem('template_msg', $withdraw['wxapp_id']);
        if (empty($template['withdraw_tpl'])) {
            return false;
        }
        // 获取可用的formid
        if (!$formId = FormIdService::getAvailableFormId($withdraw['user_id'])) {
            return false;
        }
        // 获取用户信息
        $user = UserModel::detail($withdraw['user_id']);
        // 发送模板消息
        $remark = '无';
        if ($withdraw['apply_status'] == 30) {
            $remark = $withdraw['reject_reason'];
        }
        $status = $this->sendTemplateMessage($withdraw['wxapp_id'], [
            'touser' => $user['open_id'],
            'template_id' => $template['withdraw_tpl'],
            'page' => 'pages/dealer/withdraw/list/list',
            'form_id' => $formId['form_id'],
            'data' => [
                // 提现时间
                'keyword1' => $withdraw['create_time'],
                // 提现方式
                'keyword2' => $withdraw['pay_type']['text'],
                // 提现金额
                'keyword3' => $withdraw['money'],
                // 提现状态
                'keyword4' => $withdraw->applyStatus[$withdraw['apply_status']],
                // 备注
                'keyword5' => $remark,
            ]
        ]);
        // 标记formid已使用
        FormIdService::setIsUsed($formId['id']);
        return $status;
    }

    /**
     * 分销商入驻审核通知
     * @param \app\common\model\dealer\Apply $dealer
     * @return bool
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function dealer($dealer)
    {
        // 模板消息id
        $template = DealerSettingModel::getItem('template_msg', $dealer['wxapp_id']);
        if (empty($template['apply_tpl'])) {
            return false;
        }
        // 获取可用的formid
        if (!$formId = FormIdService::getAvailableFormId($dealer['user_id'])) {
            return false;
        }
        // 获取用户信息
        $user = UserModel::detail($dealer['user_id']);
        // 发送模板消息
        $remark = '分销商入驻审核通知';
        if ($dealer['apply_status'] == 30) {
            $remark .= "\n\n驳回原因：" . $dealer['reject_reason'];
        }
        $status = $this->sendTemplateMessage($dealer['wxapp_id'], [
            'touser' => $user['open_id'],
            'template_id' => $template['apply_tpl'],
            'page' => 'pages/dealer/index/index',
            'form_id' => $formId['form_id'],
            'data' => [
                // 申请时间
                'keyword1' => $dealer['apply_time'],
                // 审核状态
                'keyword2' => $dealer->applyStatus[$dealer['apply_status']],
                // 审核时间
                'keyword3' => $dealer['audit_time'],
                // 备注信息
                'keyword4' => $remark,
            ]
        ]);
        // 标记formid已使用
        FormIdService::setIsUsed($formId['id']);
        return $status;
    }

    /**
     * 发送模板消息
     * @param $wxappId
     * @param $params
     * @return bool
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    private function sendTemplateMessage($wxappId, $params)
    {
        // 微信模板消息
        $wxConfig = WxappModel::getWxappCache($wxappId);
        $WxTplMsg = new WxTplMsg($wxConfig['app_id'], $wxConfig['app_secret']);
        return $WxTplMsg->sendTemplateMessage($params);
    }

    /**
     * 发送订阅消息
     * @param $companyId
     * @param $params
     * @return bool
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    private function sendSubscribeMessage($companyId, $params)
    {
        // 微信模板消息
        $wxappId = WxappModel::getMappingWxappId(['company_id'=>$companyId]);
        $wxConfig = WxappModel::getWxappCache($wxappId);
        $WxSubMsg = new WxSubMsg($wxConfig['app_id'], $wxConfig['app_secret']);
        return $WxSubMsg->sendSubscribeMessage($params);
    }

    /**
     * 格式化商品名称
     * @param $goodsData
     * @return string
     */
    private function formatGoodsName($goodsData)
    {
        $str = '';
        foreach ($goodsData as $goods) {
            $str .= $goods['goods_name'] . ' ';
        }
        return $str;
    }

}