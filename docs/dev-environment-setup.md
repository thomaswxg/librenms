# LibreNMS 中文增强版 — 本地运行与验收环境指南

> 适用场景：在 Windows 宿主机（`G:\librenms`）完成前端构建与源码开发后，通过 **WSL2 (Ubuntu)** 运行 PHP 8.4/8.5、MariaDB、Redis、RRDtool 与完整自动化验收。

## 1. 在 WSL2 中安装基础环境（Windows PowerShell 管理员）

```powershell
wsl --install -d Ubuntu-24.04
```

进入 Ubuntu 后执行依赖安装：

```bash
sudo apt update && sudo apt install -y \
  software-properties-common curl git unzip \
  mariadb-server redis-server rrdtool fping snmp snmpd \
  php8.4 php8.4-cli php8.4-fpm php8.4-mysql php8.4-snmp \
  php8.4-xml php8.4-mbstring php8.4-curl php8.4-zip \
  php8.4-gd php8.4-gmp php8.4-bcmath php8.4-ldap php8.4-redis

# 安装 Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
```

## 2. 初始化项目与数据库

```bash
cd /mnt/g/librenms
composer install
cp .env.example .env
php artisan key:generate
```

在 `.env` 中配置数据库与队列（批量导入需使用异步队列）：

```ini
APP_LOCALE=zh-CN
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=librenms
DB_USERNAME=librenms
DB_PASSWORD=your_password
QUEUE_CONNECTION=database
```

创建数据库并执行迁移：

```bash
sudo mysql -e "CREATE DATABASE IF NOT EXISTS librenms CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'librenms'@'127.0.0.1' IDENTIFIED BY 'your_password';
GRANT ALL PRIVILEGES ON librenms.* TO 'librenms'@'127.0.0.1';
FLUSH PRIVILEGES;"

php artisan migrate --force
```

## 3. 启动本地开发服务与队列

```bash
# 终端 1：Web 服务
php artisan serve --host=0.0.0.0 --port=8000

# 终端 2：队列工作进程（用于批量设备导入）
php artisan queue:work --tries=1
```

## 4. 代码质量与测试验收清单

```bash
# 1. 代码格式检查与自动修复
vendor/bin/pint --dirty --format agent

# 2. 新增 PHP 文件静态类型检查 (PHPStan Level 6)
composer test:types-new

# 3. 运行新增功能测试
vendor/bin/phpunit tests/Feature/Http/CockpitControllerTest.php
vendor/bin/phpunit tests/Feature/Http/ReportCenterControllerTest.php
vendor/bin/phpunit tests/Feature/Http/DeviceImportControllerTest.php

# 4. LibreNMS 官方全量检查
./lnms dev:check
```
