<?php

return [
    [
        'name' => 'appid',
        'title' => '极验应用ID',
        'type' => 'string',
        'content' => [],
        'value' => '25f828e2d323a66b082cc98fa70aa583',
        'rule' => 'required',
        'msg' => '',
        'tip' => '',
        'ok' => '',
        'extend' => '',
    ],
    [
        'name' => 'appkey',
        'title' => '极验应用KEY',
        'type' => 'string',
        'content' => [],
        'value' => '4a0329c4838b282398754d828614bf19',
        'rule' => 'required',
        'msg' => '',
        'tip' => '',
        'ok' => '',
        'extend' => '',
    ],
    [
        'name' => 'product',
        'title' => '极验产品形式',
        'type' => 'select',
        'content' => [
            'float' => '浮动式',
            'embed' => '嵌入式',
            'popup' => '弹出式',
        ],
        'value' => 'embed',
        'rule' => 'required',
        'msg' => '',
        'tip' => '',
        'ok' => '',
        'extend' => '',
    ],
];
