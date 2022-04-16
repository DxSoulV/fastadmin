<?php

return [
    [
        'name' => 'customtext',
        'title' => '自定义验证文字',
        'type' => 'text',
        'content' => [],
        'value' => '西游记'."\r\n"
            .'孙悟空'."\r\n"
            .'猪八戒'."\r\n"
            .'沙和尚'."\r\n"
            .'唐三藏'."\r\n"
            .'白龙马',
        'rule' => 'required',
        'msg' => '',
        'tip' => '一行一个词语,单行中请勿出现重复文字<br>建议不超过6个汉字',
        'ok' => '',
        'extend' => '',
    ],
];
