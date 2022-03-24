<?php

namespace app\common\service;

class Basics
{
    // 错误信息
    protected $error;

    // 错误码
    protected $errorCode = 0;

    // 所属企业id
    protected $companyId;

    /**
     * 获取错误信息
     * @return mixed
     */
    public function getError()
    {
        return $this->error;
    }

    /**
     * 获取错误码
     * @return mixed
     */
    public function getErrorCode()
    {
        return $this->errorCode;
    }

    /**
     * 是否存在错误
     * @return bool
     */
    public function hasError()
    {
        return !empty($this->error);
    }

}