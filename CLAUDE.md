## 项目简介

TXTCMS 是一个不依赖数据库、用序列化文本文件模拟数据表的 PHP 内容管理系统（MVC）。当前代码是 2014
年前后的遗留框架（`Core/` 目录），`composer.json` 中同时声明了一套 PHP 8 依赖，是尚未接入运行时的
新脚手架，两者共存于同一仓库，务必先分清改的是哪一层（见下方“新旧并存”一节）。

## 常用命令

```bash
composer install          # 安装依赖（vendor/ 已 gitignore）
vendor/bin/mago lint       # 代码检查
vendor/bin/mago format     # 代码格式化（mago.toml 中 print-width=120, 4空格）
vendor/bin/mago analyze    # 静态分析
php -S localhost:8000      # 临时开发服务器（在仓库根目录下执行，index.php 为入口）
```

- 没有测试框架（未引入 phpunit，仓库内没有测试目录），因此没有可运行的测试命令。
- 生产部署需要 `temp/`（即 `Temp/`）与 `storage/` 目录可写；`nginx.conf` 只是一条重写规则片段
  （`rewrite ^/(.*)$ /index.php?$1 last;`），需要嵌入到实际的 server 配置里，本身不能直接使用。

## 架构

### 新旧并存，改代码前先确认层级

- **实际运行的是 `Core/` 下的遗留框架**（入口 `index.php` → `Core/Txtcms/TXTCMS.php`）。
- `composer.json` 里的 `topthink/think-template`、`league/route`、`league/container`、
  `melbahja/seo`，以及仓库根目录的 `app/Helpers/functions.php`（一套 `*_path()` 路径助手，通过
  composer `autoload.files` 全局加载）、空的 `routes/`、`config/` 目录，都是尚未被任何代码引用的
  现代化脚手架——`grep` 全仓库确认目前没有 `League\Route`、`League\Container`、
  `think\Template`、`Melbahja` 的实际调用。不要假设这些包已经接入。

### 请求生命周期（遗留框架）

1. `index.php` 定义 `APP_ROOT`，require `Core/Txtcms/TXTCMS.php`。
2. `TXTCMS.php` 定义 `TXTCMS_PATH`/`APP_PATH` 等路径常量，require
   `Core/Txtcms/Common/run.php`。
3. `Common/run.php` 定义全部 `*_PATH` 常量、按需创建目录、加载
   `Core/Txtcms/Common/function.php`（全局函数库）、合并框架默认配置
   （`Core/Txtcms/Configs/config.php`），require 核心类库，最后调用 `Sys::run()`。
4. `Sys::run()`（`Core/Txtcms/Libs/Sys.class.php`）开 session 并执行 `Sys::init()`：
   - 按 `URL_MODEL`（1=普通 `?m=&a=&g=`，2=兼容 PATH_INFO，3=伪静态）解析出
     `GROUP_NAME` / `MODULE_NAME` / `ACTION_NAME`；
   - 通过全局函数 `action()`（`Core/Txtcms/Common/function.php`）实例化
     `Core/Action/{Group}/{Module}Action.class.php`；
   - 用 `ReflectionMethod` 调用同名 public 方法并做参数绑定；方法不存在或非法时回落到
     `Action::__call()`（默认展示同名模板，否则 404）。

### 控制器继承链与分组

`Action`（抽象基类，`Core/Txtcms/Libs/Action.class.php`，提供 `assign`/`display`/`ajaxReturn`/
`success`/`error` 等）→ `TxtcmsAction`（`Core/Action/TxtcmsAction.class.php`，注入站点级配置）→
`{Group}Action`（`Core/Action/HomeAction.class.php` / `AdminAction.class.php`，分组级初始化，如
`AdminAction::_init()` 做登录校验并把模板目录切换到 `static/Admin/`）→ 具体控制器
（`Core/Action/{Group}/{Module}Action.class.php`）。当前分组为 `Home`、`Admin`、`Plus`。

### 配置分层合并

配置全部通过全局函数 `config()`（大小写不敏感，无 Config 类）存取，按以下顺序合并：
`Core/Txtcms/Configs/config.php`（框架默认）→ `Core/Configs/config.php`（项目级：合并
`Temp/config.php` 中后台可编辑的站点设置，并从其中的 `web_url_route` 生成正则路由
`URL_ROUTE_RULES`）→ 当前分组的 `Core/Configs/{Group}/config.php`（如 `Admin/config.php` 会强制
`URL_MODEL=2`、开启模板编译检测）。

### 数据存储：无真实数据库

`Db`（`Core/Txtcms/Libs/Db.class.php`）继承 `txtSQL`（`Core/Txtcms/Libs/Db/db.class.php`），把每张
表序列化存成 `Temp/Db/{table}.MYD`（数据）+ `{table}.FRM`（字段定义），用类 SQL 的
`select`/`insert`/`update`/`delete` API 操作文件，用 `.lock` 文件模拟表锁。配置项
`DB_HASH_LIST`（当前含 `arcbody`）里的表会按 `crc32(key) % 50` 分表，文件落在
`Temp/Db/{table}/{table}{n}.MYD`，通过 `Db::getHash()` 切换当前操作的分表。

### 视图层

`View`（`Core/Txtcms/Libs/View.class.php`）包装了 vendor 化并被本地修改过的 Smarty
（`Core/Txtcms/Libs/Template/smarty/`，不要当作可直接用 composer 升级的第三方依赖）。前台模板在
`Template/{theme}/`，后台模板在 `static/Admin/`（`AdminAction` 会覆盖 `tpl_path`/`template_dir`
指向这里）。

### 关键全局函数

`Core/Txtcms/Common/function.php` 里的 `config()`、`url()`、`action()`、`import()`、`DB()` 等是贯穿
整个框架的全局函数而非类方法；遇到未定义符号优先来这个文件查找，而不是当作缺失依赖处理。
