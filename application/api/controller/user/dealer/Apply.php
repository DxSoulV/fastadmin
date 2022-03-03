<?php

namespace app\api\controller\user\dealer;

use app\common\controller\Api;
use app\common\exception\BaseException;
use app\api\model\dealer\Apply as DealerApplyModel;
use app\api\model\staff\Referee as RefereeModel;

/**
 * 分销商申请
 * Class Apply
 * @package app\api\controller\user\dealer
 */
class Apply extends Api
{
    /* @var \app\api\model\User $user */
    private $user;

    /**
     * 构造方法
     * @throws \app\common\exception\BaseException
     * @throws \think\exception\DbException
     */
    public function _initialize()
    {
        parent::_initialize();
        $this->user = $this->getUser();   // 用户信息
    }

    /**
     * 提交分销商申请
     * @param string $name
     * @param string $mobile
     * @return array
     * @throws \think\exception\DbException
     * @throws \think\exception\PDOException
     */
    public function submit($name = '', $mobile = '', $referee_id = 0)
    {
        if(empty($name) || empty($mobile)) {
            $this->error('参数错误');
        }
        $model = new DealerApplyModel;
        if ($referee_id > 0) {
            // 记录推荐人关系
            $model->startTrans();
            try {
                RefereeModel::createRelation($this->user['id'], $referee_id);
                $model->commit();
            } catch (\Exception $e) {
                $model->rollback();
                $this->error($e->getMessage());
            }
        }
        if ($model->submit($this->user, $name, $mobile)) {
            return $this->renderSuccess();
        }
        return $this->error($model->getError() ?: '提交失败');
    }

    /**
     * 分销商绑定下级
     * @param string $name
     * @param string $mobile
     * @return array
     * @throws \think\exception\DbException
     * @throws \think\exception\PDOException
     */
    public function bind($referee_id = 0)
    {
        $model = new DealerApplyModel;
        if ($referee_id > 0) {
            // 记录推荐人关系
            $model->startTrans();
            try {
                $result = RefereeModel::createRelation($this->user['user_id'], $referee_id);
                $model->commit();
            } catch (\Exception $e) {
                $model->rollback();
//                throw new BaseException(['msg' => $e->getMessage()]);
                return $this->renderSuccess([], $e->getMessage());
            }
            if($result) {
                return $this->renderSuccess();
            }
        }
        return $this->renderSuccess([], $model->getError());
    }

}