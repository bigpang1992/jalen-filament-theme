# 近一周代码提交审查报告

- 审查时间：2026-12-29
- 审查范围：`git log --since="1 week ago"` 共 **24 个提交**（2026-12-22 ～ 2026-12-29）
- 最大提交：`448de27` feat(starter): 新增论坛商城站点类型并提供独立移动端前台（885 文件，+56268/-1847）
- 审查方式：多子智能体并行扫描 + 人工逐条复核源码（重点核验高危项）
- 限制说明：本机 PHP 为 8.2，项目要求 8.3+，`php artisan`/测试无法执行；以下结论均为**静态源码审查**，未实际运行复现。标注「未复核」的条目来自子智能体扫描，未逐一人工验证。

---

## 一、高（建议优先处理）

### H1. 管理员批量删除绕过记录级 `canDelete()`，可能删掉唯一超管

- 位置：`packages/jalen-filament-theme/src/Foundation/Resources/AdminUsers/AdminUserResource.php:142-146`
- 现象：表格批量操作仅注册
  `DeleteBulkAction::make()->authorize(fn () => static::canDeleteAny())`。
  Filament v5 的批量删除只有在调用 `authorizeIndividualRecords()` 时才会逐条鉴权（见 `vendor/filament/actions/src/Concerns/CanBeAuthorized.php:262`），此处未调用。
- 后果：资源上定义的 `canDelete($record)`（禁止删除自己、禁止删除超级管理员，`AdminUserResource.php:170-187`）在批量路径被完全绕过。拥有 `admins.delete` 权限的非超管，全选包含超管账号后执行批量删除，可删掉唯一超管，造成后台不可恢复的锁死。
- 触发：非超管管理员 + 拥有删除权限 + 列表全选（含超管）→ 批量删除。
- 补充证据：在整个 `packages/jalen-filament-theme/src` 下检索 `authorizeIndividualRecords` **无任何匹配**，即该包所有资源都没有启用逐条授权。
- 建议：改为 `->authorizeIndividualRecords(fn ($record) => static::canDelete($record))`，并补充对应测试。

### H2. 下单幂等实现不可靠，并发下会重复建单/扣库存/扣款

- 位置：`app/Support/ShopCheckout.php:97-141`（`findPlaced()` / `place()`）
- 现象：
  - `place()` 先 `findPlaced()` 读缓存，命中则返回旧单；未命中则直接进入建单事务。全流程没有原子占位（无 `Cache::add` / 锁）。
  - `idempotency_key` **只写 Cache、不落库**，数据库没有任何基于该键的唯一约束。
  - `app/Http/Controllers/Front/ShopOrderController.php:69` 每次 GET checkout 都 `ShopCheckout::issueIdempotencyKey()` 重新随机生成新键，刷新页面/多标签即换键。
- 后果：同一幂等键的并发请求（双击、连点、并发提交）都会先 miss，各自进入事务，导致重复订单、重复扣减库存、钱包余额充足时重复扣款；而 route 上的 `throttle` 是按分钟计数，挡不住并发。
- 测试缺口：`tests/Feature/ShopCheckoutIdempotencyTest.php` 仅顺序调用两次，未覆盖并发与缓存失效场景，无法证明"已加固"。
- 建议：用 `Cache::add` 做原子占位，或在订单表落库幂等哈希并加唯一索引、捕获冲突返回原单；幂等键由会员+购物车快照派生，避免每次渲染换键。

---

## 二、中

### M1. 支付结算异常捕获范围过大，履约冲突会回滚已成功的支付

- 位置：`app/Support/Shop/Payment/PaymentSettlement.php:29-33`
- 现象：`settle()` 把整个 `apply()`（含 `ShopFulfillment::fulfill()` 履约）包在一个事务，任何 `UniqueConstraintViolationException` 都被统一映射为 `duplicate_transaction`（409）。
- 后果：若履约阶段触发唯一约束冲突，异常上抛会导致**整个事务回滚**，连同已写入的 intent/order 支付状态一起回退 → 渠道已扣款、站内订单却仍是未付，且对外返回失败。
- 建议：将唯一约束捕获范围缩到 intent 写入处；履约失败单独处理并告警，不要回滚支付结果。

### M2. 迟付到账转入钱包后，退款不扣回余额

- 位置：`app/Support/Shop/Payment/LatePayments.php:39`（入账）、`:64-79`（`markRefunded`）
- 现象：`handle()` 判定可入账时直接 `ShopWallet::add(...)` 转钱包；`markRefunded()` 只把状态改为 `Refunded`，不回扣余额，且只允许 `Unapplied` 状态退款。
- 后果：已转钱包的款项若余额已被消费，平台垫资且无法通过该入口追回（credited 后状态不再是 Unapplied，退款入口也不再可用）。
- 建议：迟付默认策略改为"待退款"；确需转钱包时，退款沿用到店扣回逻辑并记录待偿。

### M3. HMAC 支付回调无 nonce，时间窗内可重放

- 位置：`app/Support/Shop/Payment/HmacChannel.php:78-81`
- 现象：签名校验仅依赖时间戳容差（默认 300s），签名报文不含一次性随机数。
- 后果：窗口内同一回调报文可重复提交。因结算端按 `transaction_id` 判重且有唯一约束，资金暂不受损，但回调接口无频控，属纵深防御缺口。
- 建议：签名载荷加入 nonce 并做一次性缓存校验。

### M4. AI 客服向量检索性能与配置项失效

- 位置：`app/Support/AiCs/AiCsRetriever.php:53-88`（`vectorHits`）、`config/ai-cs.php:16`
- 现象：
  - 向量检索把全表 chunk 的 embedding 分批拉到 PHP 内存逐条计算余弦相似度，随文档量增长线性变慢；
  - `config/ai-cs.php:16` 定义了 `vector_scan_limit => 800`，但全仓 PHP 代码无任何读取（仅 `tests/Feature/AiCustomerServiceTest.php:412` 设置过该配置，生产逻辑不消费），属死配置，扫描量不受限制。
- 建议：使用数据库端向量检索/索引，或至少让 `vector_scan_limit` 生效并分页截断。

### M5. AI 客服关键词检索"先截断后排序"，召回不稳

- 位置：`app/Support/AiCs/AiCsRetriever.php:93-132`（`keywordHits`）
- 现象：SQL 先 `orderByDesc('id')->limit(40)`，再在 PHP 中按命中 token 数打分排序取 Top N。当匹配记录超过 40 条时，真正高相关的文档可能在被截断的部分而被漏掉。
- 建议：用 SQL 侧相关性评分或全文索引排序后再限量。

### M6. AI 客服限流依赖 `TRUSTED_PROXIES` 正确配置

- 位置：`app/Support/AiCs/AiCsRateLimit.php:14,22-26,30-37`
- 现象：限流键基于 `$request->ip()`（做了 sha1）。若生产部署在反向代理之后而未正确配置 `TRUSTED_PROXIES`，所有访客可能被识别为同一 IP（限流误伤）或被伪造 `X-Forwarded-For` 绕过。
- 建议：在部署清单/Doctor 检查中强制校验 `TRUSTED_PROXIES` 与实际代理链路一致。

### M7. 无前缀请求强制重置语言偏好

- 位置：`app/Http/Middleware/SetFrontLocale.php:25-30`
- 现象：路由不带 `locale` 参数时无条件 `FrontLocale::persist(defaultCode)`，忽略已有 cookie/session 偏好。
- 后果：用户切到 `/en/` 后访问任何无前缀链接（sitemap、错误页 Home 等），语言被重置为默认语言，"记住语言"实际不可用。
- 建议：按 `FrontLocale::preferred($request)` 决定活动语言，仅在无偏好时回落默认。

### M8. 安全概览页向非超管泄露后台 IP 白名单

- 位置：`packages/jalen-filament-theme/src/Foundation/Pages/SecurityOverview.php:32-36`（`canAccess` 仅需 `settings.manage`）；同文件 `:74` 读取并展示 `security.admin.allowed_ips`，`:147-148` 展示 trusted_proxies（`proxyLabel()` 定义于 `:211`）
- 后果：任意具备 `settings.manage` 的非超管都能看到后台访问白名单与代理配置，暴露内网入口信息。
- 建议：限超管可见，或对 IP 段脱敏。

### M9. 静态分析覆盖不足，基线掩盖真实错误

- 位置：`phpstan.neon:6-13`（paths）、`phpstan-baseline.neon`
- 现象：扫描路径仅 `app/Support`、`app/Http/Controllers/Front`、`packages/jalen-filament-theme/src`，改动最集中的 `app/Filament` 不在范围内；基线文件有 197 条忽略且 `reportUnmatchedIgnoredErrors: false`，基线可静默过期、掩盖新增类型错误。
- 建议：扩展 paths 覆盖 `app/Filament`；开启 unmatched 报告并定期重生基线。

### M10. 队列默认 `sync`，生产照抄会同步发信

- 位置：`.env.example:42`、`config/queue.php:16`（`env('QUEUE_CONNECTION', 'sync')`）
- 现象：演示 `.env` 与示例均默认 `sync`。生产若沿用，留言/线索等表单会在请求内同步发信，SMTP 抖动即导致表单 500。
- 建议：部署清单强制 `database`/`redis` + queue worker；Doctor 对 `production + sync` 给出 WARN/FAIL。

### M11. 后台导出 Action 无授权、空列时导出全部属性

- 位置：`packages/jalen-filament-theme/src/TableToolbar.php:117-119`
- 现象：`exportCsvAction`（及 `exportExcelAction`）未设置 `authorize`；当调用方传空 `$columns` 时，表头回退为 `$first->getAttributes()` 的全部字段，是否泄露敏感列完全依赖各模型的 `$hidden`。经全仓检索，`exportCsvAction`/`exportExcelAction` 仅出现在定义处（`TableToolbar.php:83`、`:164`），当前无实际调用点，属埋雷。
- 建议：导出强制显式列并对齐表格可见列，同时加导出权限校验。

---

## 三、低

| # | 位置 | 问题 | 备注 |
|---|------|------|------|
| L1 | `app/Support/AiCs/AiCsTextExtract.php:106-124`（PDF inflate）、`:74-88`（docx） | 手写解析无解压后大小上限，5MB 压缩包经高压缩比可造成内存膨胀 | 已复核 |
| L2 | `app/Support/Forum/Social/ForumSocialMembers.php:27` | 公开会员查询显式读取未使用的 `password` 列：`Customer::query()->find($customerId, ['id','name','password'])` | 已复核 |
| L3 | `app/Support/Shop/ShopFulfillment.php:218-238` | `attempt()` 捕获一切非死锁/并发异常并置为 `Failed`（含策略缺失、商品缺失等永久性错误），由上层重试；达上限后永久停摆 | 已复核（机制 + 实例）：`VirtualCodeStock.php:104-111` 卡密不足抛 `ValidationException`、`VirtualFulfillment.php:46`、`MembershipFulfillment.php:45` 等永久错误均走此路径 |
| L4 | `app/Support/Forum/Content/ForumAttachmentDownloads.php:55-64` | `isVisible()` 在事务外判定（`:55`），事务内（`:64-70`）只锁附件行并校验经验/费用，未重跑帖子与购买状态校验，与"退款撤销购买"并发存在窗口 | 已复核（机制） |
| L5 | `app/Support/Shop/Payment/DemoChannel.php:18-23` | `isEnabled()` 在配置缺省时回退 `ShopWallet::allowsSelfRecharge()`，而后者即 `app()->environment(['local','testing'])`（`app/Support/ShopWallet.php:13-16`），故本地/测试环境默认可用演示支付 | 已复核（是否刻意属产品取舍） |
| L6 | `app/Support/FrontNotify.php:82-90` | `notifyAdmins()` 仅按 `administrator` 角色或指定 permission 筛选接收人，无站点邮箱/其他角色兜底 | 已坐实：`cdc29a7` diff 明确删除了 `'cms.view'`/`'landing.view'` fallback，本次变更引入 |
| L7 | `packages/jalen-filament-theme/src/Foundation/Support/ResourceAuditTrail.php:33` | `withoutModelAudit()` 全仓仅定义处、无调用（死代码）；因从未被调用，`$suspended` 恒为 0，原报告中「跨请求漏记隐患」不成立 | 已复核 |
| L8 | `DoctorCommand.php:167-202` + `Pages/OpsStatus.php:48-60` | ① `sync` 连接直接报 `OK`（`:172-175`）；② database 队列积压用 `jobs` 表全表 `count()`（`:184`），未区分 reserved/延迟任务；③ 运维页缓存 doctor 结果 5 分钟（`OpsStatus.php:48-50`）；④ `OpsStatus.php:60` 异常 `detail` 直接拼接 `$e->getMessage()` | ①②③④均已复核；DoctorCommand 自身 catch 只用 `class_basename`（安全） |
| L9 | `app/Filament/Resources/Cms/Articles/ArticleResource.php:62-131` | 表单使用 `Tabs` + `persistTabInQueryString()` 多页签；出错字段位于隐藏页签时依赖 Filament 默认交互，用户可能看不到错误提示 | 结构已复核；具体交互为 Filament 默认行为 |
| L10 | `packages/jalen-filament-theme/src/Http/Middleware/GuardAdminAccess.php:52-57` | 所有 `/livewire/*` 一律视为后台请求并按 IP 白名单校验，配置白名单后可能误伤前台 Livewire；`livewire-` 前缀分支为死代码 | 已复核 |
| L11 | `packages/jalen-filament-theme/config/security.php` / `config/security.php`（afc37aa） | 前台 CSP 由继承 `default-src 'self'` 变为显式 `script-src 'self' 'unsafe-inline'`，脚本策略相对放松 | 已复核，确认是否必要 |

---

## 四、已排除的误报

- **"非默认语言首页 `/en/` 尾斜杠会 404"（曾判为高危，不成立）**：`Illuminate\Http\Request::path()` 会 `trim($path,'/')`，`Route::setUri()`（`vendor/laravel/framework/src/Illuminate/Routing/Route.php:824`）同样 trim 尾斜杠，因此 `/en/` 实际匹配 `{locale}` 路由，不会落入兜底 `routes/web.php:103` 的 `abort(404)`。`FrontLocale::homeUrl()/urlFor()` 生成尾斜杠是刻意设计。**该问题不存在。**

---

## 五、本轮复核状态与未覆盖范围

### 已逐条人工坐实（读源码确认）
- H1、H2；M1、M2、M3、M4（含死配置）、M5、M7、M8、M9、M10、M11；L1、L2、L3（机制+实例）、L4（机制）、L5、L6、L7、L8（四项）、L9（结构）、L10、L11。
- 已额外确认：订单相关迁移中不存在任何 `idempotency` 字段/唯一索引；`vector_scan_limit` 生产代码无读取；`export*Action` 全仓无调用点且 `TableToolbar` 内无 `->authorize(`；`AdminUserResource` 所在包无 `authorizeIndividualRecords` 调用。

### 仍属推断（未完全坐实，处理前建议二次确认）
- M6：需结合部署实际的 `TRUSTED_PROXIES` 与代理链路才能定性（代码事实已确认）。

### 其它未覆盖
- 未运行任何测试与 `php artisan` 命令（环境 PHP 8.2 < 要求 8.3），并发竞态、队列、支付回调等动态行为未实测。
- 纯 Blade 展示、CSS/JS、语言包、生成器模板未逐行审查。
- 支付/履约、论坛越权与上传、私信开关、队列与路由等大块由子智能体覆盖并抽查关键项，未做全量逐文件核对。

---

## 六、做得好的地方（供参考）

- 私信开关闭环：`EnsureForumMessages` 中间件 + `ForumMessagePolicy` 双重拦截，关闭后不写库，Web/移动端 UI 全覆盖，未发现绕过。
- AI 客服前端全程 `textContent` 渲染，无 XSS；`escapeLike` 正确转义 `\ % _`；上传随机文件名 + magic header 校验；会话归属校验 `visitor_hash + customer_id`。
- 支付金额/币种服务端比对、卡密与库存行锁 + 唯一约束，未见明显超卖。
- `DB::prohibitDestructiveCommands()` 默认禁止非测试环境破坏性命令；测试基类对 `bootstrap/cache/config.php` 与非 sqlite `:memory:` 硬熔断。
- CSP 拆分：前台严格策略、后台保留 `unsafe-eval` 以兼容 Filament/Livewire。
