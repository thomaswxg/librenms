<?php

declare(strict_types=1);

return [
    'alert' => [
        'title' => '告警',
        'viewAll' => ['label' => '查看所有告警', 'description' => '查看全部设备的告警信息。'],
        'view' => ['label' => '查看告警', 'description' => '查看用户有权访问设备的告警。'],
        'detail' => ['label' => '查看告警详情', 'description' => '查看告警的完整详细信息。'],
        'update' => ['label' => '确认告警', 'description' => '确认、取消确认告警并添加备注。'],
        'delete' => ['label' => '删除告警', 'description' => '从告警历史中移除告警记录。'],
    ],

    'alert-log' => [
        'title' => '告警日志',
        'viewAll' => ['label' => '查看全部告警日志', 'description' => '查看所有设备的告警历史。'],
        'view' => ['label' => '查看告警日志', 'description' => '查看用户有权访问设备的告警历史。'],
    ],

    'alert-rule' => [
        'title' => '告警规则',
        'viewAll' => ['label' => '查看所有告警规则', 'description' => '查看全部告警规则。'],
        'view' => ['label' => '查看告警规则', 'description' => '查看用户有权访问设备的告警规则。'],
        'create' => ['label' => '创建告警规则', 'description' => '添加新的告警规则。', 'risk' => '规则中可包含直接运行于数据库的原生 SQL。'],
        'update' => ['label' => '编辑告警规则', 'description' => '修改现有告警规则。', 'risk' => '规则中可包含直接运行于数据库的原生 SQL。'],
        'delete' => ['label' => '删除告警规则', 'description' => '移除告警规则。'],
    ],

    'alert-schedule' => [
        'title' => '维护窗口',
        'view' => ['label' => '查看维护窗口', 'description' => '查看计划维护窗口。'],
        'create' => ['label' => '创建维护窗口', 'description' => '安排维护窗口以静默告警。'],
        'update' => ['label' => '编辑维护窗口', 'description' => '修改计划维护窗口。'],
        'delete' => ['label' => '删除维护窗口', 'description' => '移除计划维护窗口。'],
    ],

    'alert-template' => [
        'title' => '告警模板',
        'view' => ['label' => '查看告警模板', 'description' => '查看用于告警消息的模板。'],
        'create' => ['label' => '创建告警模板', 'description' => '添加新的告警模板。', 'risk' => '模板为 Blade 代码，可在服务器上执行 PHP。'],
        'update' => ['label' => '编辑告警模板', 'description' => '修改现有告警模板。', 'risk' => '模板为 Blade 代码，可在服务器上执行 PHP。'],
        'delete' => ['label' => '删除告警模板', 'description' => '移除告警模板。'],
    ],

    'alert-transport' => [
        'title' => '告警通知通道',
        'view' => ['label' => '查看告警通知通道', 'description' => '查看告警发送目标及已保存的凭据。'],
        'create' => ['label' => '创建告警通知通道', 'description' => '添加新的告警发送目标。', 'risk' => '通知通道可在服务器上运行程序并向任意地址发送数据。'],
        'update' => ['label' => '编辑告警通知通道', 'description' => '修改告警发送目标。', 'risk' => '通知通道可在服务器上运行程序并向任意地址发送数据。'],
        'delete' => ['label' => '删除告警通知通道', 'description' => '移除告警通知通道。'],
    ],

    'api' => [
        'title' => 'API',
        'access' => ['label' => '使用 API', 'description' => '使用 API 令牌。API 仍会校验其他对应权限。'],
    ],

    'application' => [
        'title' => '应用监控',
        'viewAll' => ['label' => '查看所有应用', 'description' => '查看所有设备上的应用。'],
        'view' => ['label' => '查看应用', 'description' => '查看用户有权访问设备上的应用。'],
        'update' => ['label' => '编辑应用', 'description' => '修改应用监控数据。'],
    ],

    'auth-log' => [
        'title' => '认证日志',
        'view' => ['label' => '查看认证日志', 'description' => '查看用户登录记录、来源 IP 与时间。'],
    ],

    'bill' => [
        'title' => '流量计费',
        'viewAll' => ['label' => '查看所有计费', 'description' => '查看全部流量计费账单。'],
        'view' => ['label' => '查看计费', 'description' => '查看用户有权访问的流量计费账单。'],
        'create' => ['label' => '创建计费', 'description' => '添加新的流量计费账单。'],
        'update' => ['label' => '编辑计费', 'description' => '修改流量计费设置。'],
        'delete' => ['label' => '删除计费', 'description' => '移除流量计费账单及其历史记录。'],
    ],

    'component' => [
        'title' => '组件',
        'viewAll' => ['label' => '查看所有组件', 'description' => '查看所有设备上的组件。'],
        'view' => ['label' => '查看组件', 'description' => '查看用户有权访问设备上的组件。'],
        'create' => ['label' => '创建组件', 'description' => '添加新组件。'],
        'update' => ['label' => '编辑组件', 'description' => '修改组件数据。'],
        'delete' => ['label' => '删除组件', 'description' => '移除组件。'],
    ],

    'config-backup' => [
        'title' => '配置备份',
        'view' => ['label' => '查看设备配置', 'description' => '查看已备份的设备配置。', 'risk' => '配置文件中通常包含密码与密钥。'],
        'refresh' => ['label' => '刷新设备配置', 'description' => '立即触发一次新的配置备份。'],
    ],

    'custom-map' => [
        'title' => '自定义拓扑图',
        'viewAll' => ['label' => '查看所有拓扑图', 'description' => '查看全部自定义拓扑图。'],
        'view' => ['label' => '查看拓扑图', 'description' => '查看包含用户有权访问设备的拓扑图。'],
        'create' => ['label' => '创建拓扑图', 'description' => '添加新的自定义拓扑图。'],
        'update' => ['label' => '编辑拓扑图', 'description' => '修改自定义拓扑图。'],
        'delete' => ['label' => '删除拓扑图', 'description' => '移除自定义拓扑图。'],
    ],

    'customoid' => [
        'title' => '自定义 OID',
        'viewAll' => ['label' => '查看所有自定义 OID', 'description' => '查看所有设备上的自定义 OID。'],
        'view' => ['label' => '查看自定义 OID', 'description' => '查看用户有权访问设备上的自定义 OID。'],
        'create' => ['label' => '创建自定义 OID', 'description' => '添加新的自定义 OID。'],
        'update' => ['label' => '编辑自定义 OID', 'description' => '修改自定义 OID。'],
        'delete' => ['label' => '删除自定义 OID', 'description' => '移除自定义 OID。'],
    ],

    'dashboard' => [
        'title' => '仪表盘',
        'update' => ['label' => '编辑共享仪表盘', 'description' => '修改其他用户共享为可编辑的仪表盘。'],
        'delete' => ['label' => '删除任意仪表盘', 'description' => '移除归属于其他用户的仪表盘。'],
        'copy' => ['label' => '复制仪表盘', 'description' => '将仪表盘复制给其他用户。'],
    ],

    'device' => [
        'title' => '设备',
        'viewAll' => ['label' => '查看所有设备', 'description' => '查看系统中的全部设备。'],
        'view' => ['label' => '查看设备', 'description' => '查看用户有权访问的设备。'],
        'create' => ['label' => '添加设备', 'description' => '添加新设备。'],
        'update' => ['label' => '编辑设备', 'description' => '修改设备设置。'],
        'delete' => ['label' => '删除设备', 'description' => '移除设备及其全部历史数据。'],
        'debug' => ['label' => '调试设备', 'description' => '手动执行 snmpwalk、轮询与自动发现。', 'risk' => '调试输出可能包含 SNMP 凭据信息。'],
        'updateNotes' => ['label' => '编辑设备备注', 'description' => '修改设备备注信息。'],
    ],

    'device-group' => [
        'title' => '设备分组',
        'viewAll' => ['label' => '查看所有设备分组', 'description' => '查看全部设备分组。'],
        'view' => ['label' => '查看设备分组', 'description' => '查看包含用户有权访问设备的分组。'],
        'create' => ['label' => '创建设备分组', 'description' => '添加新的设备分组。'],
        'update' => ['label' => '编辑设备分组', 'description' => '修改设备分组。'],
        'delete' => ['label' => '删除设备分组', 'description' => '移除设备分组。'],
    ],

    'diskio' => [
        'title' => '磁盘 I/O',
        'viewAll' => ['label' => '查看所有磁盘 I/O', 'description' => '查看所有设备的磁盘 I/O。'],
        'view' => ['label' => '查看磁盘 I/O', 'description' => '查看用户有权访问设备的磁盘 I/O。'],
    ],

    'eventlog' => [
        'title' => '事件日志',
        'viewAll' => ['label' => '查看全部事件日志', 'description' => '查看所有设备的事件记录。'],
        'view' => ['label' => '查看事件日志', 'description' => '查看用户有权访问设备的事件记录。'],
        'create' => ['label' => '添加事件日志条目', 'description' => '通过 API 为用户有权访问的设备追加事件记录。'],
    ],

    'inventory' => [
        'title' => '硬件清单',
        'viewAll' => ['label' => '查看所有硬件清单', 'description' => '查看所有设备的硬件清单。'],
        'view' => ['label' => '查看硬件清单', 'description' => '查看用户有权访问设备的硬件清单。'],
        'purge' => ['label' => '清理硬件清单', 'description' => '清理已删除设备遗留的硬件清单数据。'],
    ],

    'irc' => [
        'title' => 'IRC 机器人',
        'join' => ['label' => '加入频道', 'description' => '控制 IRC 机器人加入指定频道。'],
        'quit' => ['label' => '断开连接', 'description' => '控制 IRC 机器人断开连接。'],
        'reload' => ['label' => '重载配置', 'description' => '控制 IRC 机器人重新加载设置。'],
    ],

    'link' => [
        'title' => '链路',
        'viewAll' => ['label' => '查看所有链路', 'description' => '查看全部邻居发现链路（CDP、LLDP 等）。'],
        'view' => ['label' => '查看链路', 'description' => '查看用户有权访问设备的链路。'],
    ],

    'location' => [
        'title' => '位置',
        'viewAll' => ['label' => '查看所有位置', 'description' => '查看全部位置信息。'],
        'view' => ['label' => '查看位置', 'description' => '查看用户有权访问设备的位置。'],
        'create' => ['label' => '创建位置', 'description' => '添加新的位置。'],
        'update' => ['label' => '编辑位置', 'description' => '修改位置及其经纬度坐标。'],
        'delete' => ['label' => '删除位置', 'description' => '移除位置。'],
    ],

    'mempool' => [
        'title' => '内存',
        'viewAll' => ['label' => '查看所有内存', 'description' => '查看所有设备的内存使用情况。'],
        'view' => ['label' => '查看内存', 'description' => '查看用户有权访问设备的内存使用情况。'],
        'update' => ['label' => '编辑内存', 'description' => '修改内存告警阈值。'],
    ],

    'notification' => [
        'title' => '系统通知',
        'create' => ['label' => '创建通知', 'description' => '向所有用户发布系统通知。'],
        'update' => ['label' => '编辑通知', 'description' => '修改系统通知。'],
        'delete' => ['label' => '删除通知', 'description' => '移除系统通知。'],
    ],

    'outage' => [
        'title' => '故障中断',
        'viewAll' => ['label' => '查看所有故障中断', 'description' => '查看所有设备的故障中断历史。'],
        'view' => ['label' => '查看故障中断', 'description' => '查看用户有权访问设备的故障中断历史。'],
    ],

    'oxidized' => [
        'title' => 'Oxidized',
        'search' => ['label' => '搜索配置', 'description' => '全文检索 Oxidized 配置备份内容。'],
    ],

    'peering-db' => [
        'title' => 'PeeringDB',
        'view' => ['label' => '查看 PeeringDB', 'description' => '查看 PeeringDB 对等互联数据。'],
    ],

    'plugin' => [
        'title' => '插件',
        'admin' => ['label' => '管理插件', 'description' => '启用或停用插件并修改其设置。', 'risk' => '插件会在服务器上执行 PHP 代码。'],
    ],

    'poller' => [
        'title' => '轮询器',
        'view' => ['label' => '查看轮询器', 'description' => '查看轮询器及其运行状态。'],
        'update' => ['label' => '编辑轮询器', 'description' => '修改轮询器设置。'],
        'delete' => ['label' => '删除轮询器', 'description' => '移除轮询器。'],
    ],

    'poller-group' => [
        'title' => '轮询器分组',
        'create' => ['label' => '创建轮询器分组', 'description' => '添加新的轮询器分组。'],
        'update' => ['label' => '编辑轮询器分组', 'description' => '修改轮询器分组。'],
        'delete' => ['label' => '删除轮询器分组', 'description' => '移除轮询器分组。'],
    ],

    'port' => [
        'title' => '端口',
        'viewAll' => ['label' => '查看所有端口', 'description' => '查看全部端口及其地址、VLAN 与 FDB 表。'],
        'view' => ['label' => '查看端口', 'description' => '查看用户有权访问的端口及其地址、VLAN 与 FDB 表。'],
        'update' => ['label' => '编辑端口', 'description' => '修改端口描述和设置。'],
        'delete' => ['label' => '删除端口', 'description' => '移除端口及其全部数据。'],
    ],

    'port-group' => [
        'title' => '端口分组',
        'viewAll' => ['label' => '查看所有端口分组', 'description' => '查看全部端口分组。'],
        'view' => ['label' => '查看端口分组', 'description' => '查看包含用户有权访问端口的分组。'],
        'create' => ['label' => '创建端口分组', 'description' => '添加新的端口分组。'],
        'update' => ['label' => '编辑端口分组', 'description' => '修改端口分组。'],
        'delete' => ['label' => '删除端口分组', 'description' => '移除端口分组。'],
    ],

    'processor' => [
        'title' => '处理器',
        'viewAll' => ['label' => '查看所有处理器', 'description' => '查看所有设备的 CPU 使用率。'],
        'view' => ['label' => '查看处理器', 'description' => '查看用户有权访问设备的 CPU 使用率。'],
        'update' => ['label' => '编辑处理器', 'description' => '修改处理器告警阈值。'],
    ],

    'reporting' => [
        'title' => '使用情况上报',
        'update' => ['label' => '修改使用情况上报', 'description' => '开启或关闭匿名使用情况统计上报。'],
    ],

    'role' => [
        'title' => '角色',
        'view' => ['label' => '查看角色', 'description' => '查看角色及其权限配置。'],
        'create' => ['label' => '创建角色', 'description' => '添加新角色。', 'risk' => '可创建拥有任意权限的角色。'],
        'update' => ['label' => '编辑角色', 'description' => '修改角色包含的权限。', 'risk' => '可为任意角色（包括自身）授予任意权限。'],
        'delete' => ['label' => '删除角色', 'description' => '移除角色。'],
    ],

    'routing' => [
        'title' => '路由',
        'viewAll' => ['label' => '查看所有路由', 'description' => '查看所有设备的 BGP、OSPF、MPLS、VRF 与路由表。'],
        'view' => ['label' => '查看路由', 'description' => '查看用户有权访问设备的 BGP、OSPF、MPLS、VRF 与路由表。'],
        'update' => ['label' => '编辑路由', 'description' => '修改路由数据，如 BGP 对等体描述。'],
    ],

    'secret' => [
        'title' => '凭据密钥',
        'viewAll' => ['label' => '查看所有凭据密钥', 'description' => '查看全部凭据密钥'],
        'view' => ['label' => '查看凭据密钥', 'description' => '查看用户有权访问设备使用的凭据密钥'],
        'create' => ['label' => '添加凭据密钥', 'description' => '添加新的凭据密钥'],
        'update' => ['label' => '编辑凭据密钥', 'description' => '修改凭据密钥'],
        'delete' => ['label' => '删除凭据密钥', 'description' => '移除未使用的凭据密钥'],
        'unmask' => ['label' => '显示凭据明文', 'description' => '查看密码和团体字等凭据明文值', 'risk' => '将以明文形式暴露凭据。'],
    ],

    'sensor' => [
        'title' => '传感器',
        'viewAll' => ['label' => '查看所有传感器', 'description' => '查看所有设备的健康传感器。'],
        'view' => ['label' => '查看传感器', 'description' => '查看用户有权访问设备的健康传感器。'],
        'update' => ['label' => '编辑传感器', 'description' => '修改传感器阈值与告警设置。'],
    ],

    'service' => [
        'title' => '服务监控',
        'viewAll' => ['label' => '查看所有服务', 'description' => '查看全部服务检查项。'],
        'view' => ['label' => '查看服务', 'description' => '查看用户有权访问设备的服务检查项。'],
        'create' => ['label' => '添加服务', 'description' => '为设备添加服务检查项。', 'risk' => '服务检查会在轮询器上执行命令。'],
        'update' => ['label' => '编辑服务', 'description' => '修改服务检查项。', 'risk' => '服务检查会在轮询器上执行命令。'],
        'delete' => ['label' => '删除服务', 'description' => '移除服务检查项。'],
    ],

    'service-template' => [
        'title' => '服务模板',
        'view' => ['label' => '查看服务模板', 'description' => '查看服务模板。'],
        'create' => ['label' => '创建服务模板', 'description' => '添加新的服务模板。', 'risk' => '服务检查会在轮询器上执行命令。'],
        'update' => ['label' => '编辑服务模板', 'description' => '修改服务模板。', 'risk' => '服务检查会在轮询器上执行命令。'],
        'delete' => ['label' => '删除服务模板', 'description' => '移除服务模板。'],
    ],

    'settings' => [
        'title' => '系统设置',
        'view' => ['label' => '查看设置', 'description' => '查看全局系统设置。'],
        'update' => ['label' => '编辑设置', 'description' => '修改全局系统设置。', 'risk' => '设置中包含程序路径和凭据，权限接近完全控制。'],
    ],

    'ssl-certificate' => [
        'title' => 'SSL 证书',
        'viewAll' => ['label' => '查看所有证书', 'description' => '查看全部受监控的 SSL 证书。'],
        'view' => ['label' => '查看证书', 'description' => '查看用户有权访问设备上的证书以及未绑定设备的证书。'],
        'create' => ['label' => '添加证书', 'description' => '开始监控新的 SSL 证书。'],
        'update' => ['label' => '编辑证书', 'description' => '修改受监控的 SSL 证书。'],
        'delete' => ['label' => '删除证书', 'description' => '停止监控 SSL 证书。'],
    ],

    'storage' => [
        'title' => '存储',
        'viewAll' => ['label' => '查看所有存储', 'description' => '查看所有设备的磁盘使用情况。'],
        'view' => ['label' => '查看存储', 'description' => '查看用户有权访问设备的磁盘使用情况。'],
        'update' => ['label' => '编辑存储', 'description' => '修改存储告警阈值。'],
    ],

    'syslog' => [
        'title' => '系统日志',
        'viewAll' => ['label' => '查看全部系统日志', 'description' => '查看所有设备的 Syslog。'],
        'view' => ['label' => '查看系统日志', 'description' => '查看用户有权访问设备的 Syslog。'],
        'delete' => ['label' => '删除系统日志', 'description' => '清理 Syslog 历史记录。'],
    ],

    'tools' => [
        'title' => '实用工具',
        'oui' => ['label' => 'MAC 厂商查询', 'description' => '查询 MAC 地址对应的设备厂商。'],
        'ripe' => ['label' => 'RIPE 查询', 'description' => '在 RIPE 数据库中查询 IP 与 ASN 详细信息。'],
    ],

    'user' => [
        'title' => '用户',
        'view' => ['label' => '查看用户', 'description' => '查看用户账号。'],
        'create' => ['label' => '创建用户', 'description' => '添加新用户账号。', 'risk' => '可创建任意角色的账号。'],
        'update' => ['label' => '编辑用户', 'description' => '修改用户账号及其角色。', 'risk' => '可为任意用户（包括自身）分配任意角色。'],
        'delete' => ['label' => '删除用户', 'description' => '移除用户账号。'],
        'manage' => ['label' => '管理用户访问权限', 'description' => '指定用户可访问的设备、端口和计费账单。', 'risk' => '可为任意用户（包括自身）授予全部资源的访问权限。'],
        'updatePassword' => ['label' => '修改密码', 'description' => '修改其他用户的登录密码。', 'risk' => '可接管其他用户账号。'],
    ],

    'vlan' => [
        'title' => 'VLAN',
        'viewAll' => ['label' => '查看所有 VLAN', 'description' => '查看所有设备的 VLAN 信息。'],
    ],

    'vminfo' => [
        'title' => '虚拟机',
        'viewAll' => ['label' => '查看所有虚拟机', 'description' => '查看所有宿主机上的虚拟机。'],
        'view' => ['label' => '查看虚拟机', 'description' => '查看用户有权访问宿主机上的虚拟机。'],
        'update' => ['label' => '编辑虚拟机', 'description' => '修改虚拟机数据。'],
    ],

    'vulnerability' => [
        'title' => '安全漏洞',
        'view' => ['label' => '查看安全漏洞', 'description' => '在漏洞页面及用户有权访问的设备上查看已知 CVE 漏洞。'],
    ],

    'wireless-sensor' => [
        'title' => '无线传感器',
        'viewAll' => ['label' => '查看所有无线传感器', 'description' => '查看所有设备的无线传感器。'],
        'view' => ['label' => '查看无线传感器', 'description' => '查看用户有权访问设备的无线传感器。'],
        'update' => ['label' => '编辑无线传感器', 'description' => '修改无线传感器阈值。'],
        'delete' => ['label' => '删除无线传感器', 'description' => '移除无线传感器。'],
    ],

    'worker' => [
        'title' => '队列工作进程',
        'view' => ['label' => '查看队列', 'description' => '查看队列、工作进程以及失败的轮询和发现任务。'],
        'update' => ['label' => '管理队列任务', 'description' => '重试或删除失败任务，以及记录设备任务。'],
        'horizon' => ['label' => '使用 Horizon', 'description' => '打开 Horizon 面板查看并管理全部队列任务。'],
    ],

    'rbac' => [
        'title' => '角色与权限',
        'beta_warning_title' => 'Beta 功能',
        'beta_warning_message' => '此功能处于测试阶段，权限应用可能存在偏差。如发现问题请及时反馈。',
        'manage_users' => '管理用户',
        'manage_roles' => '管理角色',
        'add_role' => '添加角色',
        'create_role' => '创建角色',
        'create_new_role' => '创建新角色',
        'edit_role' => '编辑角色',
        'delete_role' => '删除角色',
        'role_name' => '角色名称',
        'permissions' => '权限',
        'actions' => '操作',
        'all_permissions' => '全部权限',
        'view_all_permissions' => '查看全部权限',
        'view_permissions' => '查看权限',
        'no_permissions' => '尚未分配权限',
        'confirm_delete' => '确定要删除此角色吗？',
        'role_name_placeholder' => '例如：network-engineer',
        'search_permissions' => '搜索权限...',
        'select_all' => '全选',
        'clear_all' => '清空',
        'save_role' => '保存角色',
        'update_role' => '更新角色',
        'created' => '角色 :name 创建成功',
        'updated' => '角色 :name 更新成功',
        'deleted' => '角色 :name 删除成功',
        'role_name_regex' => '角色名称只能包含小写字母和连字符 (-)。',
        'risky' => '高风险',
        'required_by_update' => '更新或删除操作依赖此权限',
    ],
    'permissions' => [
        'user_permissons' => ':name 的权限',
        'bill_access' => '计费权限 (:count)',
        'device_access' => '设备权限 (:count)',
        'device_group_access' => '设备分组权限 (:count)',
        'port_access' => '端口权限 (:count)',
        'bill_all' => '全部计费',
        'device_all' => '全部设备',
        'device_group_all' => '全部设备分组',
        'port_all' => '全部端口',
        'none_configured' => '未配置',
    ],
];
