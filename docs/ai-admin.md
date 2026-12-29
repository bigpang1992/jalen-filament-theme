# 后台 AI 文案（BYOK）

运营可在 Filament 表单字段上一键 **生成 / 润色 / SEO / 翻译**。模型由站点自备（OpenAI 兼容协议）。

## 配置

1. 登录后台 → **系统 → AI 设置**（需权限 `ai.manage`）
2. **选择 AI 厂商**（自动填 Base URL + 推荐模型）：
   - DeepSeek / OpenAI / 通义千问 / Moonshot / 智谱 / SiliconFlow / OpenRouter（OpenAI 兼容）
   - Anthropic Claude（原生 Messages API）
   - 自定义（任意 OpenAI 兼容网关）
3. 填入该厂商的 **API Key** → 启用 → **测试连通**

密钥**不要**写进演示 `.env`。预设与驱动见 [`packages/jalen-filament-theme/config/jalen-ai.php`](../packages/jalen-filament-theme/config/jalen-ai.php) / `AiProviderCatalog`。

| 驱动 | 协议 |
|------|------|
| `openai_compatible` | `POST {base}/chat/completions` |
| `anthropic` | `POST {base}/v1/messages` + `x-api-key` |

## 权限

| slug | 作用 |
|------|------|
| `ai.manage` | 打开 AI 设置、测试连通 |
| `ai.use` | 表单字段上调用生成 / 润色 / SEO / 翻译 |

未配置或未启用时，字段动作禁用并提示去 AI 设置。

## 业务表单挂载

```php
use Jalen\FilamentTheme\Ai\Support\AiTextActions;

AiTextActions::attach(
    Textarea::make('content'),
    ['generate', 'rewrite', 'translate'],
    ['fieldKind' => 'body'],
);

// SEO：一次写入 seo_title + seo_description
AiTextActions::attach(
    TextInput::make('seo_title'),
    ['seo'],
    [
        'titleField' => 'title',
        'contentField' => 'content',
        'seoTitleField' => 'seo_title',
        'seoDescriptionField' => 'seo_description',
    ],
);
```

本仓演示：站点设置「备注」、博客文章标题 / 正文 / SEO。

## 代码位置

| 路径 | 说明 |
|------|------|
| `packages/.../src/Ai/` | Client、提示词、字段动作 |
| `packages/.../src/Foundation/Pages/AiSettings.php` | 配置页 |
| `foundation_ai_settings` | BYOK 单例表 |

## 安全

- Key 仅服务端 `Crypt` 解密；日志不打密钥
- 按管理员限流（默认每分钟 20 次，见 `jalen-ai.rate_limit_per_minute`）
- 调用走服务端 HTTP，不改 CSP、不引前端 LLM SDK

前台智能客服复用同一套 AI 设置与 `AiChatClient`，说明见 [`docs/ai-cs.md`](ai-cs.md)。
