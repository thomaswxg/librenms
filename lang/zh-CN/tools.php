<?php

declare(strict_types=1);

return [
    'oui' => [
        'title' => 'MAC OUI 厂商查询',
        'lookup' => 'OUI 查询',
        'prompt' => '输入要查询的 MAC 地址：',
        'no_db' => '当前安装缺少厂商数据。每日定时任务会自动获取该数据，您也可以手动运行 :command。',
        'not_enabled' => '必须启用 :setting 才能使用此功能。',
    ],
];
