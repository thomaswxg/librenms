# 阶段一源码调查报告（Phase 0 Source Audit）

> 调查日期：2026-12-23  
> 目标仓库：`https://github.com/thomaswxg/librenms.git`（基于 `https://github.com/librenms/librenms` Fork）  
> 本地目录：`G:\librenms`  
> 执行原则：只读源码调查，未修改任何业务代码，未安装/升级依赖，未执行数据库迁移。

---

## 1. 仓库状态与依赖基线（Task 1 & Task 2）

### 1.1 Git 基线

- `git remote -v`：仅存在 `origin` -> `https://github.com/thomaswxg/librenms.git`（尚未配置 `upstream`）
- `git branch --show-current`：`master`
- `git rev-parse HEAD`：`9bfa9414fecfc04e31cc1e3c047c35f2eac52ebb`
- 最近提交：`2026-12-23 00:01:02 +0000 Add ability to filter devices based on cve data (#21801)`
- `git describe --tags --always`：`9bfa9414`（说明：全量克隆在 OpenSSL TLS 流读取时多次出现 `RPC failed; curl 56 OpenSSL SSL_read ... early EOF`，当前本地为 `git clone --depth 1` 浅克隆，尚未拉取历史 tag 与完整 commit 图）
- `git status --short`：克隆后工作区干净（本次仅新增 `docs/project-baseline.md` 与 `docs/phase-0-source-audit.md`）

### 1.2 本地工具链与依赖版本

- 本地 Windows 宿主机已检测：`git 2.53.0.windows.1`、`node v25.6.0`、`npm 11.8.0`、`python 3.10`、`wsl.exe`。
- 本地 Windows 宿主机 **未检测**到 `php`、`composer`、`docker`（需在 WSL 或 Linux/Docker 环境中运行 LibreNMS、SNMP、RRD、MariaDB 与 PHPUnit/PHPStan）。
- 源码声明与锁定版本详见 [project-baseline.md](file:///G:/librenms/docs/project-baseline.md)：
  - PHP `^8.4`、Laravel `v13.48.0`、Sanctum `v4.5.0`、Spatie Permission `8.6.5`、Ziggy `v2.7.0`
  - Vite `8.4.4`、Tailwind CSS `4.3.3`（`tw:` 前缀）、Alpine.js `3.17.5`、GridStack `12.6.0`、uPlot `1.6.32`、Bootstrap `4.6.2`、jQuery `3.7.1`
  - **注意**：开发规范第 2.2 节中曾提及“Vue 2.7”，但经核实当前仓库 `package.json` 与 `package-lock.json`，**前端并未使用 Vue**，而是采用 **Blade + Alpine.js + jQuery/Bootgrid + GridStack + uPlot + Tailwind CSS v4**。

---

## 2. 实际目录树与架构概况

根目录核心目录及入口文件（已通过目录扫描确认）：

```text
G:\librenms\
├── app/
│   ├── Actions/Device/            # 设备创建/发现/可用性/分组等动作类（如 ValidateDeviceAndCreate, AddFoundDevice）
│   ├── Console/Commands/          # lnms / Artisan 命令（如 DevCheckCommand, DeviceAdd, ReportDevices）
│   ├── Http/
│   │   ├── Controllers/           # Web 控制器（Overview, Dashboard, Devices, Ports, Faults, Bill, Graph 等）
│   │   │   ├── Ajax/              # Ajax 控制器（Session, Search/*, AlertDetails）
│   │   │   ├── Api/V0/            # LegacyApiController（转发至 includes/html/api_functions.inc.php）
│   │   │   ├── Api/V1/            # 现代 JSON:API 控制器（Device, Port, DeviceGroup, Location 等）
│   │   │   ├── Device/            # 设备新增、编辑、Tab、Debug 子控制器
│   │   │   ├── Maps/              # NetMap, CustomMap, MapData, AvailabilityMap, FullscreenMap, DeviceDependency
│   │   │   ├── Select/            # Select2 下拉数据源控制器（28+ 个）
│   │   │   ├── Table/             # Bootgrid 表格与 CSV export() 控制器（30+ 个，继承 TableController）
│   │   │   └── Widgets/           # Dashboard 25 个 Widget 控制器（继承 WidgetController）
│   │   ├── Middleware/            # LoadUserPreferences, EnforceJson, FormatJsonApiError, MergeSavedFilter 等
│   │   └── ViewComposers/         # MenuComposer（向 layouts.menu 注入导航数据与权限状态）
│   ├── Jobs/                      # 队列任务（AddScannedHost, DiscoverDevice, PollDevice, ScanNetworks 等）
│   ├── Models/                    # 100+ Eloquent 模型（Device, Port, Alert, AlertFault, Link, CustomMap, Availability 等）
│   └── Providers/                 # AppServiceProvider（含 Sanctum token 提取与 jsonApiResource 宏）, ComposerServiceProvider 等
├── bootstrap/app.php              # Laravel 13 路由/中间件/异常配置（注册 web, api, api/v1）
├── config/                        # app.php, queue.php 等（注意 .ai/rules 不存在）
├── database/
│   ├── migrations/                # 数据库迁移脚本
│   └── schema/                    # mysql-schema.sql, testing-schema.sql, testing_persistent-schema.sql
├── html/                          # Web 根目录（index.php, graph.php, api_v0.php, 静态 css/js/images/plugins）
├── includes/                      # 传统 PHP 发现/轮询/告警/HTML 辅助（discovery/, polling/, html/api_functions.inc.php 等）
├── lang/                          # 语言包目录（含 en/ 30 个文件、zh-CN/ 25 个文件及 zh-CN.json）
├── LibreNMS/                      # 非 Laravel 核心类（Util/ObjectCache, Alert/AlertRules, Polling/ 等）
├── resources/
│   ├── css/app.css                # Tailwind v4 (@import "tailwindcss" prefix(tw)) + Bootstrap 兼容层
│   ├── js/                        # Vite 入口 app.js, graphs.js, timeSeriesChart.js(uPlot), components/alpine/*
│   └── views/                     # Blade 模板（layouts/, overview/, device/, port/, alerts/, map/, widgets/, user/）
├── routes/                        # web.php (698 行), api.php (297 行), api-v1.php (43 行), console.php
├── tests/                         # PHPUnit 测试（Unit/, Feature/, Browser/；phpunit.xml 配置）
├── AGENTS.md                      # 仓库内开发规则与检查指令（./lnms dev:check, composer test:types-new）
├── composer.json / package.json / vite.config.mjs / phpstan.neon / phpunit.xml
```

---

## 3. 首页、Dashboard、Widget 与刷新机制（Task 3）

### 3.1 首页路由与入口调用链

- **路由定义**（`routes/web.php:272-273`）：
  - `GET /`（路由名 `home`）和 `GET /overview`（路由名 `overview`）均指向 `App\Http\Controllers\OverviewController@index`。
  - Dashboard CRUD 与 Widget 路由位于 `routes/web.php:435-441`：
    - `Route::resource('dashboard', DashboardController::class)->except(['create', 'edit'])`
    - `POST dashboard/{dashboard}/copy` -> `DashboardController@copy`
    - `POST|DELETE|PUT dashboard/{dashboard}/widgets` -> `DashboardWidgetController@{add,clear,update}`
    - `DELETE dashboard/widgets/{widget}` -> `DashboardWidgetController@remove`
    - `PUT dashboard/widgets/{widget}` -> `WidgetSettingsController@update`
  - Widget 数据加载路由位于 `routes/web.php:645-670`（前缀 `ajax/dash`，路由名前缀 `widget.`），共 24 个 POST 端点。

- **控制器逻辑**：
  1. `OverviewController::index()`（`app/Http/Controllers/OverviewController.php:19-38`）：
     - 鉴权：`$this->authorize('viewAny', Dashboard::class)`
     - 首次运行检查：`FirstRunController::shouldShow($request->user())` -> 重定向 `first-run`
     - 读取配置 `LibrenmsConfig::get('front_page')`：
       - 若存在视图 `overview.custom.$view` 则渲染自定义视图（当前 `resources/views/overview/custom/` 下仅 `.gitignore`）
       - 若 `OverviewController` 存在同名方法（例如 `simple()`）则调用之（`resources/views/overview/simple.blade.php`）
       - 默认回退：`return new DashboardController()->index($request)`
  2. `DashboardController::index()`（`app/Http/Controllers/DashboardController.php:65-107`）：
     - 依次按优先级选择要展示的 Dashboard：
       1. 请求参数 `?dashboard=<id>`
       2. 用户偏好 `UserPref::getPref($user, 'dashboard')`
       3. 全局默认 `LibrenmsConfig::get('webui.default_dashboard_id')`
       4. 用户自己创建的第一个 Dashboard
       5. 若均无则自动创建名为 `Default` 的 `Dashboard` 记录
     - 调用 `DashboardController::show()`，渲染 `resources/views/overview/default.blade.php`。

### 3.2 布局与导航入口

- 主布局：`resources/views/layouts/librenmsv1.blade.php`
  - 通过 `@vite(['resources/js/app.js'])` 引入 Alpine.js、GridStack 与 Tailwind（`tw:` 前缀），同时静态引入 jQuery、Bootstrap、Bootgrid、Select2、Moment、Toastr、Handlebars 等传统脚本与样式。
  - 明暗主题切换：由会话 `applied_site_style` / `preferences.site_style`（支持 `light` / `dark` / `device`）与 `html/css/tw_dark.css`、Tailwind `@custom-variant dark` 控制，AJAX 接口 `POST ajax/set_style`。
- 顶部导航栏：`resources/views/layouts/menu.blade.php`（数据由 `App\Http\ViewComposers\MenuComposer` 注入，绑定在 `App\Providers\ComposerServiceProvider`）。
  - 当前为 **顶部水平导航栏**（Overview、Devices、Maps、Ports、Health、Wireless、Services、Apps、Routing、Alerts、Global Search、User/Notifications、Settings），并非左侧边栏。

### 3.3 Dashboard GridStack 与 Widget 刷新机制

- **画布机制**（`resources/views/overview/default.blade.php:194-248, 518-655`）：
  - 使用 GridStack v12（20 列网格，`cellHeight: 100`），默认处于锁定查看模式（`enableMove(false)`, `enableResize(false)`）。
  - 每个 Widget 通过 `grab_data(id, data_type)` 循环调度 `setTimeout` 调用 `widget_reload(id, data_type)`：
    - 默认刷新周期为 `settings.refresh`（未设置时默认为 `60` 秒，见 `WidgetController::getSettings()` 与前端回退 `60 * 1000`）。
    - **重要细节**：当 Widget 根元素设置 `data-reload="false"` 时（如 `resources/views/widgets/alerts.blade.php:1`），`widget_reload()` 不会重新替换 DOM，而是触发 `$widget.trigger('refresh')`，由内部组件（如 Bootgrid）自行刷新。
    - **现有缺陷（对照规范第 4.5 / 4.7 节）**：目前 `grab_data()` 使用裸 `setTimeout` + `$.ajax`，**未处理** `document.hidden` 页面隐藏降频/暂停、**无** `AbortController` 请求防重/超时取消、**无** 全局数据新鲜度（`generated_at`）或统一 KPI 汇总接口。
- **独立页面倒计时刷新组件**：`resources/views/components/refresh-timer.blade.php` 配合顶部设置菜单中的 `#countdown_timer_menu` 提供全页 `location.reload` 或自定义回调的倒计时暂停/手动刷新。

### 3.4 现有 24 个可添加 Widget 与数据来源

通过 `DashboardController::listWidgets()`（`routes/web.php:645-670`）及 `app/Http/Controllers/Widgets/` 确认：
- **核心可复用数据源**：
  - `DeviceSummaryHorizController` / `DeviceSummaryVertController` -> 调用 `LibreNMS\Util\ObjectCache::deviceCounts()`、`portCounts()`、`serviceCounts()`、`sensorCounts()`（基于 `Cache::many`，默认 TTL `300` 秒，按用户权限 `auth()->id()` 隔离缓存键）。
  - `TopInterfacesController` -> 查询 `Port::hasAccess($user)`，按 `ifInOctets_rate + ifOutOctets_rate` 排序（近 N 分钟 `poll_time`）。
  - `TopDevicesController` -> 支持 `traffic`、`uptime`、`ping`、`cpu`、`ram`、`poller`、`storage` 排行。
  - `TopErrorsController` -> 查询 `ifInErrors_rate + ifOutErrors_rate > 0` 的端口。
  - `AlertsController` -> 渲染 Bootgrid 表格，数据源为 `POST ajax/table/alerts`（`App\Http\Controllers\Table\AlertsController`）。
  - `EventlogController`、`SyslogController`、`AlertlogController`、`AlertlogStatsController`、`AvailabilityMapController`、`AlertMapController`、`CustomMapController`、`DeviceTypeController`、`HealthSensorsController`、`ServerStatsController`、`GraphController`、`ComponentStatusController`、`GlobeController`、`WorldMapController`、`GraylogController`、`ImageController`、`NotesController`。

---

## 4. 中文化机制与语言包现状（Task 4）

### 4.1 Locale 配置与切换链路

1. **系统默认 Locale**：`config/app.php:17` -> `'default_locale' => env('APP_LOCALE', 'en')`
2. **请求级 Locale 注入**：`App\Http\Middleware\LoadUserPreferences`（注册于 `bootstrap/app.php:38` 的 `web` 中间件组）：
   - 对已登录用户，从 `users_prefs` 表读取 `['locale', 'site_style', 'timezone']` 并缓存至 Session。
   - 若存在 `preferences.locale`，执行 `app()->setLocale($locale)`。
3. **用户切换入口**：`App\Http\Controllers\UserPreferencesController`（路由 `GET /preferences`, `POST /preferences`）与视图 `resources/views/user/preferences.blade.php:82-93`：
   - 扫描 `base_path('lang')/*` 下所有目录作为合法 locale，并读取各语言的 `preferences.lang` 作为显示名称（`lang/zh-CN/preferences.php` 中为 `'简体中文'`）。
   - **关键注意**：合法目录名为 **`zh-CN`**（连字符），而不是 `zh_CN`（下划线）。开发规范第 5.2 节要求确认仓库认可的 locale 标识，此处已确认为 **`zh-CN`**。

### 4.2 语言文件分布与缺口盘点

- 仓库语言目录为根目录 `lang/`（非 `resources/lang/`）：
  - `lang/en/`：共 **30 个** PHP 语言文件。
  - `lang/zh-CN/`：共 **25 个** PHP 语言文件 + `lang/zh-CN.json`（**384 个键**）。
- **缺失的 PHP 语言文件（`en` 有而 `zh-CN` 缺失，共 7 个）**：
  1. `alerting.php`（告警规则/操作核心术语）
  2. `config_backups.php`
  3. `dashboard.php`（仪表盘编辑器与按钮）
  4. `first_run.php`
  5. `graph.php`（图表错误提示等）
  6. `permissions.php`（权限项名称）
  7. `tools.php`
  - （另：`lang/zh-CN/` 中多出 `pagination.php` 与 `passwords.php` 2 个框架文件。）
- **现有翻译质量与硬编码问题（经源码抽样确认）**：
  - `lang/zh-CN.json` 存在术语不统一、繁体/机翻痕迹及错别字，例如：
    - `"Inventory": "设备"`（应为“资产清单/硬件清单”）
    - `"Docs": "文件"`（应为“文档”）
    - `"Alerts": "报警"`、`lang/zh-CN/widgets.php` 中 `"alerts": "警告"`、`lang/zh-CN.json` 中 `"Warning": "告警"`（告警/警告/报警混用）
    - `"Too many two-factor failures...": "双因素验证失败次数太多，请年系..."`（错字“年系”及“权仗”）
    - `"Top Devices": "顶级设备"`、`"Top Interfaces": "顶级接口"`（机翻“顶级”，运维术语应为“流量/负载排行”或“Top 设备/端口”）
  - `lang/zh-CN/widgets.php` 缺少 `alert-map`、`custom-map`、`health-sensors`、`placeholder`、`world-map`（现有文件键为 `worldmap` 与英文不一致）以及 `server-stats` 子键。
  - 部分控制器/模板存在硬编码英文未走 `__()` / `trans()`：例如 `DashboardController` 的 JSON 响应 message（`'Dashboard ... created'`）、`DevicesController` 的 `$nav` / `$graphNav` 标签（`'Detail'`, `'Basic'`, `'Bits'`, `'CPU'` 等）、`PortsController` 的 `$nav` / `$graphNav`、以及 `resources/views/overview/simple.blade.php` 中的空状态英文段落。
  - **前端 JS 翻译机制**：目前无独立的 `vue-i18n` 或前端字典加载器；Blade 模板（如 `menu.blade.php`、`alerts.blade.php`、`default.blade.php`）通过 `@js(__('...'))` 或 `{{ __('...') }}` 将翻译文本内联传入 Alpine/jQuery 组件；`resources/js/timeSeriesChart.js` 中 `TIME_AXIS` 等日期格式由 `LibreNMSDate`（基于 `luxon`）及英文月日模板处理，需进一步检查本地化支持。

---

## 5. 重点业务模块与 API 源码入口定位（Task 5）

| 模块 | Web 路由 & 控制器 | 数据查询 / Ajax / Service | 核心 Model & 数据表 | 视图 / JS 入口 |
|---|---|---|---|---|
| **设备管理** | `GET devices/{view?}/{graph?}/{vars?}` -> `DevicesController@index`<br>`GET/POST /device/add` -> `Device\AddDeviceController`<br>`GET /device/{device}` -> `DeviceController@index`<br>`GET /device/{device}/edit/*` -> `Device\Edit*Controller`<br>`resource device-groups` -> `DeviceGroupController` | `POST ajax/table/device` -> `Table\DeviceController`（含 `export()`）<br>`GET ajax/search/devices` -> `Ajax\Search\DevicesSearchController`<br>`app/Actions/Device/ValidateDeviceAndCreate.php`、`AddFoundDevice.php` | `App\Models\Device` (`devices`)<br>`DeviceGroup` (`device_groups`, `device_group_device`)<br>`Location` (`locations`)<br>`Availability` (`availability`)<br>`DeviceOutage` (`device_outages`) | `resources/views/device/index.blade.php`、`add.blade.php`、`tabs/*`<br>Alpine `filterBarComponent`、`deviceLink` |
| **端口管理** | `GET ports/{view?}/{graph?}` -> `PortsController@index`<br>`DELETE ports/purge` -> `PortsController@purge`<br>`PUT port/{port}`, `PUT port/{port}/notes` -> `PortController`<br>`resource port-groups` -> `PortGroupController`<br>`GET /device/{device}/port/{port}` -> `Device\Tabs\PortController@show` | `POST ajax/table/ports` -> `Table\PortsController`（含 `export()`）<br>`GET ajax/search/ports` -> `Ajax\Search\PortsSearchController`<br>`GET realtime/graph/{port}`, `realtime/data/{port}` -> `RealtimeGraphController`, `RealtimeDataController` | `App\Models\Port` (`ports`)<br>`PortGroup` (`port_groups`, `port_group_port`)<br>`PortStatistic` (`ports_statistics`)<br>`PortsFdb` (`ports_fdb`)<br>`Transceiver` (`transceivers`) | `resources/views/port/index.blade.php`、设备端口 Tab 视图<br>Alpine `portLink` |
| **网络拓扑** | `GET map/{vars?}` -> `Maps\NetMapController@netMap`<br>`GET availability-map` -> `Maps\AvailabilityMapController`<br>`GET fullscreenmap` -> `Maps\FullscreenMapController`<br>`GET maps/devicedependency` -> `Maps\DeviceDependencyController`<br>`resource maps/custom` -> `Maps\CustomMapController` | `POST maps/getdevices`, `getdevicelinks`, `getgeolinks`, `getservices` -> `Maps\MapDataController`<br>`GET/POST maps/custom/{map}/data` -> `Maps\CustomMapDataController` | **自动邻居**：`App\Models\Link` (`links`)<br>**自定义拓扑**：`CustomMap` (`custom_maps`)、`CustomMapNode` (`custom_map_nodes`)、`CustomMapEdge` (`custom_map_edges`)<br>`DeviceRelationship` (`device_relationships`) | `resources/views/map/netmap.blade.php`、`custom-*.blade.php`<br>（基于 `vis.min.js` / `leaflet.js`） |
| **告警管理** | `GET faults/{vars?}` (`alerts/{vars?}`) -> `FaultsController@index`<br>`POST fault/{fault}/ack`, `GET/PATCH fault/{fault}/notes` -> `AlertController`<br>`GET alert-log/{vars?}` -> `AlertHistoryController`<br>`GET alert-stats` -> `AlertStatsController`<br>`GET alert-rules`, `resource alert-rule` -> `AlertRuleController`<br>`alert-schedule`, `alert-templates`, `alert-transports`, `alert-operations` | `POST ajax/table/alerts` -> `Table\AlertsController`<br>`POST ajax/table/alertlog` (+ `export`) -> `Table\AlertLogController`<br>`POST ajax/table/alertlog-stats` -> `Table\AlertLogStatsController`<br>`GET alertlog/{alertLog}/details` -> `Ajax\AlertDetailsController` | `App\Models\Alert` (`alerts`)<br>`AlertFault` (`alerts` 视图/状态模型)<br>`AlertRule` (`alert_rules`)<br>`AlertLog` (`alert_log`)<br>`AlertSchedule` (`alert_schedule`)<br>`AlertTemplate` / `AlertTransport` / `AlertOperation` | `resources/views/alerts/index.blade.php`、`modals/{ack,notes,details}.blade.php`<br>`resources/views/alert-rules/`、`alert/` |
| **流量分析与计费** | `GET graphs/{path?}` -> `GraphsPageController`<br>`GET graph/{path?}` -> `GraphController`（图片输出）<br>`GET graph-data` -> `GraphDataController`（JSON 时序数据）<br>`GET bills`, `resource bill`, `bill/{bill}/{accurate,transfer,history}` -> `BillController` | `App\Graphs\AbstractSeriesGraph`、RRD 数据读取与 `LibreNMS\Billing`<br>`GET graph-annotations` -> `GraphAnnotationsController` | `App\Models\Port`（`ifInOctets_rate`, `ifOutOctets_rate`, `poll_time`）<br>`App\Models\Bill` (`bills`), `BillData` (`bill_data`), `BillHistory` (`bill_history`), `BillPort` (`bill_ports`) | `resources/views/graphs/`、`bill/`<br>`resources/js/timeSeriesChart.js`（uPlot 渲染交互式曲线）<br>`resources/js/graphPopup.js` |
| **报表与导出** | 暂无独立“报表中心”Web 页面；现有分散页面：`GET outages` -> `OutagesController`、`GET alert-stats` -> `AlertStatsController`、`GET bills` -> `BillController`；CLI 报表：`lnms report:devices` (`App\Console\Commands\ReportDevices`) | 各 `Table\*Controller::export()` 方法已提供 CSV 导出端点：`table.device.export`、`table.ports.export`、`table.alertlog.export`、`table.outages.export`、`table.sensors.export`、`table.mempools.export`、`table.processors.export`、`table.storages.export`、`table.location.export` 等 | 复用 `devices`、`ports`、`availability`、`device_outages`、`alert_log`、`bills`、`sensors`、`processors`、`mempools`、`storage` | `resources/views/outages/index.blade.php`、`alerts/stats.blade.php` |
| **批量管理** | 暂无 CSV 批量导入 UI；现有基础能力：<br>1. 端口批量设置：`POST /device/{device}/edit/ports/bulk` -> `Device\EditPortsController@bulk`<br>2. 设备自动扫描入库队列：`App\Jobs\AddScannedHost`、`ScanNetworks`<br>3. API Token & 权限：`api-access`, `users`, `roles`, `secrets` | `App\Actions\Device\ValidateDeviceAndCreate`（验证与创建单台设备）<br>`App\Jobs\AddScannedHost`（`ShouldQueue` 队列任务）<br>队列管理：`GET poller/queues` -> `QueueController`（基于 `database` 或 `redis` 队列，见 `config/queue.php`） | `devices`、`device_polling_methods`、`secrets`、`jobs` / `failed_jobs` | `resources/views/poller/queues.blade.php`、`device/add.blade.php` |
| **API** | **v0（传统全量 API）**：`routes/api.php`（前缀 `/api/v0`）-> `Api\V0\LegacyApiController` -> `includes/html/api_functions.inc.php`<br>**v1（现代 JSON:API）**：`routes/api-v1.php`（前缀 `/api/v1`，需启用 `api.v1.enabled`）-> `Api\V1\*Controller`（当前仅覆盖 `health`, `system`, `devices`, `device-groups`, `locations`, `ports`, `fdb-entries`, `arp-entries`, `routing/isis-adjacencies`） | 鉴权：`auth:sanctum`（`AppServiceProvider` 支持 `/api/v0` 从 Header `X-Auth-Token` 或参数 `api_token` 提取 token，见 `AppServiceProvider.php:333-338`）；v1 额外要求 `can:api.access` 与 `EnsureApiV1Enabled` | `api_tokens`（注：`LegacyApiController` 与 Sanctum 兼容）、`permissions` / `roles`（Spatie Permission） | API 文档：`GET /api-docs/v1`（`resources/openapi/v1.yaml`）<br>Token 管理：`GET /api-access` (`ApiAccessController`) |

### 5.1 传统 `html/` 页面状态说明

经检查 `html/` 目录，遗留脚本已大幅收敛为少数入口：`index.php`（Laravel 前端控制器）、`graph.php`、`api_v0.php`、`service-worker.js`、`.htaccess`、`robots.txt`，其余 Web 页面均已迁移至 Laravel 路由 + Blade。但 `LegacyApiController` 仍桥接了 `includes/init.php` 与 `includes/html/api_functions.inc.php`。

### 5.2 现有测试与质量检查入口

- `composer.json` 定义脚本：
  - `composer test:unit` -> `phpunit`（读取 `phpunit.xml`：包含 `tests/Unit`、`tests/Feature`、`tests/Browser`，默认排除 `browser`、`mibs`、`external-dependencies` 组，使用 `DB_CONNECTION=testing` 与 `testing-schema.sql`）
  - `composer test:lint` -> `pint --test --parallel` + `rector --dry-run`
  - `composer test:types` -> `phpstan`（`phpstan.neon` Level 5）
  - `composer test:types-new` -> 对新增 PHP 文件执行 `phpstan analyse -l 6`
- `./lnms dev:check`（`App\Console\Commands\DevCheckCommand`）：LibreNMS 官方 CI 检查命令，支持 `all` / `unit` / `lint` / `style` / `web`。

---

## 6. 复用与扩展分析

### 6.1 可直接复用的原有能力

1. **权限与多租户隔离**：所有主要模型均实现 `hasAccess($user)` 作用域，配合 `Gate` / Spatie `laravel-permission` 与 Sanctum。
2. **首页聚合缓存**：`LibreNMS\Util\ObjectCache` 已提供带用户权限隔离的 `deviceCounts`、`portCounts`、`serviceCounts`、`sensorCounts`（需注意其默认 TTL 为 300s，驾驶舱需评估使用 10-30s 短 TTL 聚合服务或细化键）。
3. **可用率与停机记录**：`availability` 表（`App\Models\Availability`，按 `duration` 如 86400s 记录 `availability_perc`）和 `device_outages` 表（`App\Models\DeviceOutage`）可直接作为首页“24 小时可用率”及可用性报表数据源。
4. **拓扑双轨体系**：`links`（`Link` 模型，XDP/MAC 自动发现）+ `custom_maps` / `custom_map_nodes` / `custom_map_edges`（`CustomMap*` 模型与编辑器）天然符合规范“自动发现与人工链路分开存储”的要求。
5. **现代图表引擎**：`GraphDataController`（`/graph-data`）+ `resources/js/timeSeriesChart.js`（`uPlot`）已实现前后端分离的 JSON 时序图表渲染，可复用于驾驶舱流量趋势图（无需仅依赖静态 PNG）。
6. **过滤与导出基建**：`Filterable` Trait + Alpine `filterBarComponent` + `TableController::export()` CSV 导出体系。
7. **设备创建与异步队列**：`ValidateDeviceAndCreate` Action + `AddScannedHost` / `DiscoverDevice` / `PollDevice` Queue Job。

### 6.2 需要新增或重点改造的功能

1. **中文化补齐与术语统一**：补齐 `lang/zh-CN/` 缺失的 7 个 PHP 文件，修正 `zh-CN.json` 与 `widgets.php` 的错漏、繁简混用及术语不一致问题；将控制器硬编码英文（如 `$nav`, `$graphNav`, JSON toast 消息）抽离为翻译键；建立 `docs/terminology-zh-CN.md`。
2. **动态网络运行驾驶舱（首页）**：
   - 在不破坏原有 `DashboardController` 的前提下，新增/扩展受 Session 认证保护的汇总服务与接口（如 `/overview` 驾驶舱模式或前端 AJAX 聚合接口），提供带 `generated_at`、权限过滤与短 TTL 缓存的 KPI、设备状态分布、活动告警、Top 流量、最新事件、设备健康数据。
   - 前端实现基于 `AbortController`、页面可见性（`visibilitychange`）、防重入、错误退避、手动暂停/周期切换的稳定刷新器，并支持深色科技风与浅色主题切换。
3. **导航体系中文增强**：基于 `resources/views/layouts/menu.blade.php` 优化中文导航入口与响应式布局（或评估以 CSS/Blade 布局实现规范要求的左侧导航+顶部栏方案，同时保留无回归切换能力）。
4. **批量设备管理（CSV 导入）**：基于 `ValidateDeviceAndCreate` 与 Laravel Queue 新增 CSV 上传预览、校验、异步导入任务表（如 `device_import_tasks` / `device_import_rows`，需先设计 migration）及脱敏审计日志。
5. **报表中心**：整合现有设备状态、`availability` 可用率、`ports` 流量排行/错误丢弃、`alert_log` 告警统计与 `TableController` CSV 导出，提供统一中文筛选、预览与异步大报表生成能力。

### 6.3 第一版首页组件数据源与可行性评估

| 规范组件 ID | 真实数据源（已核实表/服务） | 可行性 | 说明 / 注意事项 |
|---|---|---|---|
| `overview-kpi` | `devices`（`ObjectCache::deviceCounts`）、`alerts`（`Alert::active()`）、`availability`（`duration = 86400`） | **高** | `availability` 表需确认轮询/daily 计算是否稳定写入 86400 秒周期记录；告警需按 `hasAccess($user)` 过滤 |
| `traffic-trend` | `GraphDataController`（`/graph-data`）或端口聚合 RRD/速率 | **中-高** | 单设备/单端口/PortGroup 聚合可复用 `GraphDataController` + `uPlot`；**全网总流量趋势**若涉及数百端口实时读取 RRD 会有 I/O 压力，需先确定聚合口径（如指定核心上联 PortGroup 或后端缓存聚合） |
| `device-status` | `devices`（`status`, `ignore`, `disabled`） | **高** | 口径明确且可直接按权限汇总 |
| `alert-summary` | `alerts` join `alert_rules`（`state`: active/acknowledged，`severity`: critical/warning） | **高** | 复用 `Alert`、`AlertFault` 与 `AlertRule` 现有语义 |
| `topology-preview` | `links`（自动邻居）或 `custom_maps`（核心地图） | **中-高** | `links` 仅在开启/跑通 xDP/FDB 发现时有数据；建议支持选取指定 `CustomMap` 或核心设备组子图预览，避免全网节点一次渲染 |
| `top-traffic` | `ports`（`ifInOctets_rate`, `ifOutOctets_rate`, `poll_time`）及 `TopDevicesController` | **高** | 直接复用 `TopInterfacesController` / `TopDevicesController` 查询逻辑，区分入/出方向 |
| `device-health` | `processors`、`mempools`、`sensors`（仅支持设备） | **高** | 按设备/传感器实际存在记录展示，无数据时明确提示 |
| `event-timeline` | `eventlog`（`Eventlog` 模型）+ `alert_log` | **高** | 已有 `eventlog(device_id, datetime)` 索引，按时间倒序增量查询性能可控 |
| `refresh-status` | 聚合接口返回 `generated_at` + 前端 `visibilitychange` 状态机 | **高** | 纯前端+后端时间戳驱动，需严格禁止多请求并发叠加 |

### 6.4 兼容性与工程风险

1. **上游合并冲突风险**：直接大改 `layouts/menu.blade.php`、`overview/default.blade.php` 或 `routes/web.php` 会增加后续合并 `librenms/librenms` 更新的冲突面。建议定制路由放在独立路由文件（如 `routes/custom.php` 并在 `bootstrap/app.php` 引入）或独立前缀下，视图与控制逻辑优先新增而非覆盖上游核心文件。
2. **本地运行环境缺失**：当前 Windows 主机缺少 PHP 8.4/8.5、Composer、MariaDB、RRDtool 与 SNMP 测试环境，无法直接在 Windows 原生运行 `./lnms dev:check`、PHPUnit 与真实轮询。必须先通过 WSL2 或 Docker 建立完整运行环境。
3. **Git 浅克隆限制**：当前 `--depth 1` 无法直接计算上游共同祖先（merge-base），后续需要配置 `upstream` 并拉取完整历史或合理浅层深度以支持 `upstream/master` 同步及 `composer test:types-new`（该脚本依赖 `git diff master...`）。
4. **队列运行前提**：批量导入与异步报表依赖队列 Worker（`lnms worker` 或 `horizon`）；默认 `.env` 若使用 `sync` 驱动则无法异步执行，部署时需确认 `QUEUE_CONNECTION=database` 或 `redis`。
5. **导航栏布局改造风险**：LibreNMS 现有 CSS/Bootstrap/JS 深度依赖顶部 `.navbar-fixed-top` 与顶部间距；若改为左侧固定导航栏，需同步适配所有现有页面及 Bootgrid 弹窗/Sticky 表头样式，避免破坏原版设备详情、设置等 100+ 页面。

---

## 7. 建议修改与新增文件清单（初步规划，本阶段未修改）

- **文档与术语（阶段一/二）**：
  - `docs/project-baseline.md`（已输出）
  - `docs/phase-0-source-audit.md`（本报告）
  - `docs/terminology-zh-CN.md`（待建立）
- **中文化资源（阶段二）**：
  - `lang/zh-CN.json`、`lang/zh-CN/*.php`（补全缺失的 7 个文件及 `widgets.php` 等）
  - 少量存在硬编码英文的控制器/Blade（如 `DevicesController.php`、`PortsController.php`、`DashboardController.php`、`resources/views/overview/simple.blade.php`）
- **扩展路由与业务代码（阶段三及后续，优先隔离新增）**：
  - 新增 `routes/custom.php`（或独立前缀路由组）
  - 新增 `app/Services/Dashboard/`、`app/Http/Controllers/Custom/`（如驾驶舱、报表中心、批量导入）
  - 新增对应 Blade 视图与前端 JS 模块（`resources/js/` 下按需加载）
  - 新增必要表结构的 `database/migrations/`（批量导入任务、报表任务等，先设计评审后创建）

---

## 8. 尚未确定 / 需确认的问题

1. **本地开发与运行环境方案**：您计划在 **WSL2（Ubuntu + PHP 8.4/8.5 + MariaDB + RRDtool）** 还是 **Docker（LibreNMS 官方或定制 Compose）** 中运行 LibreNMS 服务与测试？
2. **首页替代策略**：新“动态网络运行驾驶舱”是作为默认的 `front_page` 新模式（例如通过 `front_page=cockpit` 保留原版 `DashboardController` 可切换回退），还是直接替换原版 `overview.default`？
3. **导航栏布局形式**：规范第 4.2 节示意图为“左侧固定导航 + 顶部栏”，而原版为顶部水平导航。第一版是先保持顶部导航中文化 + 驾驶舱内容区，还是在全站改造为左侧边栏布局？
4. **全网流量趋势口径**：驾驶舱的“全网流量趋势”曲线希望基于 **核心出口/指定端口组（PortGroup）的 RRD 时序聚合**，还是基于 **轮询周期内全网端口 `ifInOctets_rate + ifOutOctets_rate` 的数据库快照累加**？
5. **Git 历史拉取**：是否需要配置 `upstream`（`https://github.com/librenms/librenms.git`）并在网络允许时补全 Git 历史与 `main` 分支？

---

## 9. 下一阶段实施建议（阶段 1 & 阶段 2）

> 根据第 17 章要求，以下仅为建议，未自动开始代码修改：

1. **环境就绪（对应第 11 章“阶段 1”）**：
   - 在 WSL2 或 Docker 中搭建 PHP 8.4/8.5、Composer、MariaDB、Redis、RRDtool 环境，执行 `composer install` 与 `npm install && npm run build`，完成 `.env` 配置并启动原版 LibreNMS、调度器/轮询与至少 1 台测试设备（或 `snmpsim` 模拟设备），验证 `./lnms dev:check` 可执行。
   - 建立推荐分支模型：保留 `master` 跟踪上游，创建 `main` 作为中文增强版主分支，后续按 `feature/i18n-zh-cn`、`feature/dashboard-v1` 等特性分支推进。
2. **确认上述 5 个待定问题后进入“阶段 2：中文化基础”**：
   - 在 `feature/i18n-zh-cn` 分支上建立 `docs/terminology-zh-CN.md`。
   - 系统性补齐 `lang/zh-CN/` 缺失文件并治理 `lang/zh-CN.json` 术语。
   - 修复核心导航、首页、设备、端口、告警页面中的硬编码英文，并校验中文布局兼容。
