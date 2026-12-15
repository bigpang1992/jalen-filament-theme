<?php

namespace Jalen\FilamentTheme\Foundation\Support;

/**
 * Foundation 开箱初始管理员凭据的唯一真源。
 *
 * 迁移新建 admin 账号、文档说明、配置默认值均引用本类，避免多处口令漂移。
 * 这是初始口令而非长期口令：交付后请立即在后台修改。
 *
 * 注意：这是演示/开发初始口令，上线后请立即修改。
 */
final class AdminCredentials
{
    public const USERNAME = 'admin';

    /** 历史弱口令（若仍命中可升级）；禁止作为开箱默认。 */
    public const LEGACY_PASSWORD = 'admin123';

    /**
     * 旧演示口令（含 #）。Dotenv 未加引号时会被截断，已弃用；迁移可据此自愈。
     */
    public const LEGACY_DEMO_PASSWORD = 'Jl@9kW!4nPx#7mQr';

    /** 开箱初始强口令：含大小写、数字与特殊字符；不含 #，避免 .env 被当成注释截断。 */
    public const INITIAL_PASSWORD = 'Jl@9kW!4nPx7mQr';
}
