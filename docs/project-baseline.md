# LibreNMS 中文增强版 — 项目基线记录

> 记录日期：2026-12-23  
> 本地工作区：`G:\librenms`

## 1. Git 基线信息

- **Origin Remote**：`https://github.com/thomaswxg/librenms.git`（fetch / push）
- **Upstream Remote**：尚未配置（建议下一阶段添加 `https://github.com/librenms/librenms.git`）
- **当前分支**：`master`
- **Commit SHA**：`9bfa9414fecfc04e31cc1e3c047c35f2eac52ebb`
- **最近提交信息**：`2026-12-23 00:01:02 +0000 Add ability to filter devices based on cve data (#21801)`
- **Tag / Describe**：`9bfa9414`（注：本次因大包全量克隆在 OpenSSL TLS 流读取处多次中断，采用 `git clone --depth 1` 浅克隆；如需完整提交历史与上游 tag 以便 `upstream/master` 合并，需在网络稳定时执行 `git fetch --unshallow` 或分批拉取）

## 2. 本机运行环境清单（Windows 宿主机）

| 工具 | 状态 | 版本 / 路径 |
|---|---|---|
| Git | 已安装 | `git version 2.53.0.windows.1` |
| Node.js | 已安装 | `v25.6.0` |
| npm | 已安装 | `11.8.0` |
| Python | 已安装 | `C:\Users\thoma\AppData\Local\Programs\Python\Python310\python.exe` |
| WSL | 可用 | `C:\WINDOWS\system32\wsl.exe`（发行版与内部环境未确认） |
| PHP | 未安装 / 未加入 PATH | —（`composer.json` 要求 `^8.4`；`AGENTS.md` 标注目标运行 PHP 8.5） |
| Composer | 未安装 / 未加入 PATH | — |
| Docker | 未安装 / 未加入 PATH | — |

## 3. 项目依赖基线（源自源码 Manifest 与 Lockfile）

### 3.1 PHP / Composer（`composer.json` & `composer.lock`）

- PHP 约束：`^8.4`（`phpstan.neon` 配置 `phpVersion: 80400..80599`）
- `laravel/framework`：`^13.32`（锁定 `v13.48.0`）
- `laravel/sanctum`：`^4.3.1`（锁定 `v4.5.0`）
- `spatie/laravel-permission`：`^8.5`（锁定 `8.6.5`）
- `tightenco/ziggy`：`^2.0`（锁定 `v2.7.0`）
- `coding-socks/lost-in-translation`：`^0.3.5`（锁定 `v0.3.6`）
- 开发/检查工具：
  - `phpunit/phpunit`：`^13.4`（锁定 `13.4.7`）
  - `larastan/larastan`：`^3.13`（锁定 `v3.16.0`）
  - `laravel/pint`：`^1.30`（锁定 `v1.33.0`）
  - `rector/rector`：`^2.6`（锁定 `2.9.6`）

### 3.2 前端 / NPM（`package.json` & `package-lock.json`）

> 关键发现：当前代码库 **不包含 Vue**，前端交互基于 **Blade + Alpine.js + Tailwind CSS v4 + Bootstrap 4 + jQuery + GridStack + uPlot**。

- `vite`：`^8.4`（锁定 `8.4.4`）
- `laravel-vite-plugin`：`^3.1`
- `tailwindcss` / `@tailwindcss/vite`：`^4.2.0`（锁定 `4.3.3`，配置前缀 `prefix(tw)`）
- `alpinejs`：`^3.14.9`（锁定 `3.17.5`），含 `@alpinejs/collapse`、`@alpinejs/intersect`、`@alpinejs/sort`
- `gridstack`：`^12.6.0`（锁定 `12.6.0`）
- `uplot`：`^1.6.32`（锁定 `1.6.32`）
- `bootstrap`：`^4.5.3`（锁定 `4.6.2`）
- `jquery`：`^3.5.1`（锁定 `3.7.1`）
- `axios`：`^1.20.0`（锁定 `1.20.0`）
- `luxon`：`^3.7.2`（锁定 `3.7.2`）
