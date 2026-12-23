<?php

declare(strict_types=1);

return [
    'maintenance' => [
        'maintenance' => '维护窗口',
        'behavior' => [
            'options' => [
                'skip_alerts' => '跳过告警',
                'mute_alerts' => '静默通知',
                'run_alerts' => '正常运行告警',
            ],
            'tooltip' => '- 跳过告警：不创建新告警，也不自动恢复现有告警。
        - 静默通知：正常创建和恢复告警，但抑制邮件等所有用户通知。
        - 正常运行告警：告警与用户通知均正常执行，此选项仅作维护标记。',
        ],
        'title' => '标题',
    ],
];
