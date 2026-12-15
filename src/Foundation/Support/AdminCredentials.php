<?php

namespace Jalen\FilamentTheme\Foundation\Support;

/**
 * Foundation 开箱初始管理员凭据的唯一真源。
 *
 * 迁移新建 admin 账号、文档说明、配置默认值均引用本类，避免多处口令漂移。
 * 这是初始口令而非长期口令：交付后请立即在后台修改。
 *
 * 注意：口令刻意与 TimeVip 等业务项目不同，禁止直接复用其它仓库的初始密码。
 */
final class AdminCredentials
{
    public const USERNAME = 'admin';

    /** 历史弱口令（若仍命中可升级）；禁止作为开箱默认。 */
    public const LEGACY_PASSWORD = 'admin123';

    /**
     * 开箱初始强口令：含大小写、数字与特殊字符。
     * 与 TimeVip（Tv@8mQ!2sKp#9xLr）及其它业务仓刻意区分。
     */
    public const INITIAL_PASSWORD = 'Jl@9kW!4nPx#7mQr';
}
