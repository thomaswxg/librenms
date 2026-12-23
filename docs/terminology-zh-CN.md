# LibreNMS 中文增强版术语表（zh-CN）

> 适用范围：`lang/zh-CN/`、`lang/zh-CN.json`、Blade 视图、前端 JS 文案及后续中文增强功能模块。  
> 目标：统一简体中文运维术语，消除繁简混用、机翻与一词多译问题。

## 1. 核心实体与导航术语

| 英文原文 | 规范中文 | 禁用/修正旧译 | 说明 |
|---|---|---|---|
| Overview | 概览 | 概况 | 首页及总览入口 |
| Dashboard | 仪表盘 | 信息看版 / 控制台 | 支持多仪表盘与驾驶舱 |
| Cockpit | 运行驾驶舱 | — | 首页动态运行驾驶舱 |
| Device | 设备 | — | 网络设备/主机/服务器统称 |
| Device Group | 设备分组 | 设备群组 | `device_groups` |
| Port / Interface | 端口 | 接口 / 连接端口 | 统一使用“端口”（SNMP MIB 原文语境除外） |
| Port Group | 端口分组 | 端口群组 | `port_groups` |
| Inventory | 硬件清单 | 设备 | 设备实体/板卡/硬件清单 |
| Location | 位置 / 站点 | — | 地理位置或机房站点 |
| Link / Neighbor | 链路 / 邻居 | — | CDP/LLDP/FDB 自动发现链路 |
| Custom Map | 自定义拓扑图 | 自定义地图 | `custom_maps` |
| Availability Map | 可用性视图 | 可用性地图 | 设备/服务可用性状态矩阵 |
| World Map / Globe Map | 世界地图 / 地球视图 | — | 地理坐标地图 |
| Outage | 故障中断 / 停机 | — | `device_outages` |
| Availability | 可用率 / 可用性 | — | 百分比指标用“可用率”，功能模块用“可用性” |

## 2. 告警与状态术语

| 英文原文 | 规范中文 | 禁用/修正旧译 | 说明 |
|---|---|---|---|
| Alert | 告警 | 报警 / 警告（作名词统称时） | 告警事件、告警规则、告警模板等 |
| Alert Rule | 告警规则 | 报警规则 | `alert_rules` |
| Alert History / Alert Log | 告警历史 / 告警日志 | 报警历史 / 警告历史记录 | `alert_log` |
| Alert Template | 告警模板 | 报警模板 | `alert_templates` |
| Alert Transport | 告警通知通道 | 报警传送 | `alert_transports` |
| Alert Schedule / Maintenance | 维护窗口 / 告警静默 | 定期维护 | `alert_schedule` |
| Acknowledge (Ack) | 确认（已确认） | 已通知 | 运维接手确认告警 |
| Unacknowledge | 取消确认 | — | — |
| Mute alerts | 静默通知 | — | 触发告警但不发送外部通知 |
| Skip alerts | 跳过告警 | — | 维护期内不产生新告警 |
| Severity | 严重级别 | 严重程度 | — |
| Ok / Normal | 正常 | 确认（状态时） | 状态徽章用“正常”，按钮用“确定” |
| Warning | 警告 | 告警（作级别时） | 区分 Alert（告警）与 Warning（警告级别） |
| Critical | 严重 | — | 最高告警级别 |
| Up / Down | 在线 / 离线 | 已关闭（设备状态时） | 端口管理状态禁用用“已停用” |
| Disabled | 已停用 | 已取消 | 设备或端口被人工停用 |
| Ignored | 已忽略 | — | 设备或端口被标记忽略 |
| Errored | 存在错误 / 异常 | 已错误 | 端口存在错包/丢包 |

## 3. 采集、监控与性能术语

| 英文原文 | 规范中文 | 禁用/修正旧译 | 说明 |
|---|---|---|---|
| Poller | 轮询器 | — | 负责定时采集数据的节点/进程 |
| Polling | 轮询 | — | 定时采集周期 |
| Discovery | 自动发现 | 自动探索 | SNMP 设备与组件发现 |
| Sensor | 传感器 | — | 温度、风扇、电压、电流、功率等 |
| Health | 健康状态 | 健康情况 | 处理器、内存、存储、传感器总称 |
| Processor | 处理器 | — | CPU 指标 |
| Memory / Mempool | 内存 | — | 内存池 |
| Storage | 存储 | — | 磁盘/分区容量 |
| Syslog | 系统日志 | Syslog 项目 | — |
| Eventlog | 事件日志 | 事件记录 | — |
| Authlog / Auth History | 认证日志 | 验证历史 | 登录与认证审计 |
| Traffic / Bits | 流量 | — | 网络吞吐量 |
| Bill / Billing | 流量计费 / 账单 | — | 计费统计模块 |
| Top Devices / Top Interfaces | Top 设备 / Top 端口 | 顶级设备 / 顶级接口 | 排行榜组件 |
| Top Errors | Top 错误端口 | 顶级错误 | 错包排行 |
| Uptime | 运行时长 | 运作时间 | 设备连续运行时长 |
| Latency / RTT | 延迟 / 往返时延 | — | ICMP/SLA 指标 |
| Packet Loss | 丢包率 | — | ICMP/SLA 指标 |

## 4. 通用 UI、权限与操作术语

| 英文原文 | 规范中文 | 禁用/修正旧译 | 说明 |
|---|---|---|---|
| Save | 保存 | 存储 | 按钮/表单提交动作 |
| Cancel | 取消 | — | — |
| Add / Create | 添加 / 创建 | 新增 / 建立 | 统一使用简体习惯 |
| Edit / Update | 编辑 / 更新 | — | — |
| Delete / Remove | 删除 / 移除 | — | 永久删除用“删除”，从列表移出用“移除” |
| Purge | 清理 | — | 清理残留/孤立数据 |
| Refresh | 刷新 | — | — |
| Export | 导出 | — | CSV/图表导出 |
| Import | 导入 | — | 批量导入 |
| Filter | 筛选 | 过滤 | 前端筛选栏 |
| Search | 搜索 | — | — |
| Settings / Preferences | 设置 / 偏好设置 | 喜好设置 | 全局设置 vs 个人偏好 |
| Default | 默认 | 预设 | — |
| Custom | 自定义 | 自订 | — |
| Docs | 文档 | 文件 | — |
| File | 文件 | 档案 | — |
| Message | 消息 | 讯息 | — |
| Token | 令牌 | 权仗 | API Token / 两步验证令牌 |
| Two-Factor Authentication | 双因素认证 | 双因素验证 | 2FA |
| Role / Permission | 角色 / 权限 | — | RBAC 权限体系 |
| Queue Worker | 队列工作进程 | — | Laravel Queue Worker |
| Ascending / Descending | 升序 / 降序 | 升幂 | 排序方向 |
| Widget | 组件 / 小组件 | 小工具 | 仪表盘组件 |
| Config Backup | 配置备份 | — | Oxidized / RANCID 等 |
| Diff | 差异对比 | — | 配置文件版本对比 |
