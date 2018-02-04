<?php

namespace app\common\model;

use think\Model;

class ProductManydays extends Model
{
    // 表名
    protected $name = 'product_manydays';
    
    // 自动写入时间戳字段
    protected $autoWriteTimestamp = false;

    // 定义时间戳字段名
    protected $createTime = false;
    protected $updateTime = false;
    
    // 追加属性
    protected $append = [
        'advancedata_text',
        'out_data_text',
        'hotel_list_text',
        'list_text',
        'status_text'
    ];
    

    
    public function getAdvancedataList()
    {
        return ['0' => __('Advancedata 0'),'1' => __('Advancedata 1'),'2' => __('Advancedata 2'),'3' => __('Advancedata 3')];
    }     

    public function getOutDataList()
    {
        return ['0' => __('Out_data 0'),'1' => __('Out_data 1'),'2' => __('Out_data 2'),'3' => __('Out_data 3'),'4' => __('Out_data 4'),'5' => __('Out_data 5'),'6' => __('Out_data 6'),'7' => __('Out_data 7'),'8' => __('Out_data 8'),'9' => __('Out_data 9'),'10' => __('Out_data 10'),'11' => __('Out_data 11'),'12' => __('Out_data 12'),'13' => __('Out_data 13'),'14' => __('Out_data 14'),'15' => __('Out_data 15')];
    }     

    public function getHotelListList()
    {
        return ['0' => __('Hotel_list 0'),'1' => __('Hotel_list 1')];
    }     

    public function getListList()
    {
        return ['0' => __('List 0'),'1' => __('List 1'),'2' => __('List 2'),'3' => __('List 3'),'4' => __('List 4')];
    }     

    public function getStatusList()
    {
        return ['normal' => __('Normal'),'hidden' => __('Hidden')];
    }     


    public function getAdvancedataTextAttr($value, $data)
    {        
        $value = $value ? $value : $data['advancedata'];
        $list = $this->getAdvancedataList();
        return isset($list[$value]) ? $list[$value] : '';
    }


    public function getOutDataTextAttr($value, $data)
    {        
        $value = $value ? $value : $data['out_data'];
        $list = $this->getOutDataList();
        return isset($list[$value]) ? $list[$value] : '';
    }


    public function getHotelListTextAttr($value, $data)
    {        
        $value = $value ? $value : $data['hotel_list'];
        $list = $this->getHotelListList();
        return isset($list[$value]) ? $list[$value] : '';
    }


    public function getListTextAttr($value, $data)
    {        
        $value = $value ? $value : $data['list'];
        $list = $this->getListList();
        return isset($list[$value]) ? $list[$value] : '';
    }


    public function getStatusTextAttr($value, $data)
    {        
        $value = $value ? $value : $data['status'];
        $list = $this->getStatusList();
        return isset($list[$value]) ? $list[$value] : '';
    }




}
