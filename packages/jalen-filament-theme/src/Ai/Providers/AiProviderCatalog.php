<?php

namespace Jalen\FilamentTheme\Ai\Providers;

/**
 * 多厂商预设：后台选厂商后自动填 Base URL / 默认模型 / 协议驱动。
 */
final class AiProviderCatalog
{
    public const DRIVER_OPENAI = 'openai_compatible';

    public const DRIVER_ANTHROPIC = 'anthropic';

    /**
     * @return array<string, array{
     *   label: string,
     *   driver: string,
     *   base_url: string,
     *   models: list<string>,
     *   default_model: string,
     *   docs_url?: string,
     *   hint?: string
     * }>
     */
    public static function all(): array
    {
        /** @var array<string, array<string, mixed>> $configured */
        $configured = config('jalen-ai.providers', []);

        if ($configured !== []) {
            return $configured;
        }

        return self::builtIn();
    }

    /**
     * @return array<string, array{
     *   label: string,
     *   driver: string,
     *   base_url: string,
     *   models: list<string>,
     *   default_model: string,
     *   docs_url?: string,
     *   hint?: string
     * }>
     */
    public static function builtIn(): array
    {
        return [
            'deepseek' => [
                'label' => 'DeepSeek',
                'driver' => self::DRIVER_OPENAI,
                'base_url' => 'https://api.deepseek.com/v1',
                'models' => ['deepseek-chat', 'deepseek-reasoner'],
                'default_model' => 'deepseek-chat',
                'docs_url' => 'https://platform.deepseek.com/api_keys',
                'hint' => 'OpenAI 兼容 /chat/completions',
            ],
            'openai' => [
                'label' => 'OpenAI',
                'driver' => self::DRIVER_OPENAI,
                'base_url' => 'https://api.openai.com/v1',
                'models' => ['gpt-4o-mini', 'gpt-4o', 'gpt-4.1-mini'],
                'default_model' => 'gpt-4o-mini',
                'docs_url' => 'https://platform.openai.com/api-keys',
                'hint' => '官方 OpenAI',
            ],
            'qwen' => [
                'label' => '通义千问（DashScope 兼容模式）',
                'driver' => self::DRIVER_OPENAI,
                'base_url' => 'https://dashscope.aliyuncs.com/compatible-mode/v1',
                'models' => ['qwen-plus', 'qwen-turbo', 'qwen-max'],
                'default_model' => 'qwen-plus',
                'docs_url' => 'https://dashscope.console.aliyun.com/apiKey',
                'hint' => '阿里云 DashScope OpenAI 兼容接口',
            ],
            'moonshot' => [
                'label' => 'Moonshot / Kimi',
                'driver' => self::DRIVER_OPENAI,
                'base_url' => 'https://api.moonshot.cn/v1',
                'models' => ['moonshot-v1-8k', 'moonshot-v1-32k', 'moonshot-v1-128k'],
                'default_model' => 'moonshot-v1-8k',
                'docs_url' => 'https://platform.moonshot.cn/console/api-keys',
            ],
            'zhipu' => [
                'label' => '智谱 GLM',
                'driver' => self::DRIVER_OPENAI,
                'base_url' => 'https://open.bigmodel.cn/api/paas/v4',
                'models' => ['glm-4-flash', 'glm-4-air', 'glm-4-plus'],
                'default_model' => 'glm-4-flash',
                'docs_url' => 'https://open.bigmodel.cn/usercenter/apikeys',
                'hint' => 'OpenAI 兼容；Base URL 已含 /v4，请求路径为 /chat/completions',
            ],
            'siliconflow' => [
                'label' => '硅基流动 SiliconFlow',
                'driver' => self::DRIVER_OPENAI,
                'base_url' => 'https://api.siliconflow.cn/v1',
                'models' => ['deepseek-ai/DeepSeek-V3', 'Qwen/Qwen2.5-7B-Instruct'],
                'default_model' => 'deepseek-ai/DeepSeek-V3',
                'docs_url' => 'https://cloud.siliconflow.cn/account/ak',
            ],
            'openrouter' => [
                'label' => 'OpenRouter',
                'driver' => self::DRIVER_OPENAI,
                'base_url' => 'https://openrouter.ai/api/v1',
                'models' => ['openai/gpt-4o-mini', 'anthropic/claude-3.5-sonnet', 'deepseek/deepseek-chat'],
                'default_model' => 'openai/gpt-4o-mini',
                'docs_url' => 'https://openrouter.ai/keys',
                'hint' => '聚合多家模型；模型名用 vendor/model',
            ],
            'anthropic' => [
                'label' => 'Anthropic Claude（原生 Messages）',
                'driver' => self::DRIVER_ANTHROPIC,
                'base_url' => 'https://api.anthropic.com',
                'models' => ['claude-sonnet-4-5', 'claude-haiku-4-5', 'claude-opus-4-5'],
                'default_model' => 'claude-sonnet-4-5',
                'docs_url' => 'https://console.anthropic.com/settings/keys',
                'hint' => '原生 /v1/messages，非 OpenAI 协议',
            ],
            'custom' => [
                'label' => '自定义（OpenAI 兼容）',
                'driver' => self::DRIVER_OPENAI,
                'base_url' => '',
                'models' => [],
                'default_model' => '',
                'hint' => '任意 OpenAI 兼容网关：自行填 Base URL 与模型名',
            ],
        ];
    }

    /** @return array<string, string> */
    public static function labels(): array
    {
        $out = [];
        foreach (self::all() as $key => $meta) {
            $out[$key] = (string) ($meta['label'] ?? $key);
        }

        return $out;
    }

    /**
     * @return array{label: string, driver: string, base_url: string, models: list<string>, default_model: string, docs_url?: string, hint?: string}|null
     */
    public static function get(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    public static function driverFor(string $provider): string
    {
        return (string) (self::get($provider)['driver'] ?? self::DRIVER_OPENAI);
    }

    /** @return list<string> */
    public static function modelsFor(string $provider): array
    {
        $models = self::get($provider)['models'] ?? [];

        return array_values(array_filter(array_map('strval', $models)));
    }

    public static function inferFromBaseUrl(?string $baseUrl): string
    {
        $url = strtolower((string) $baseUrl);

        return match (true) {
            str_contains($url, 'deepseek.com') => 'deepseek',
            str_contains($url, 'openai.com') => 'openai',
            str_contains($url, 'dashscope.aliyuncs.com') => 'qwen',
            str_contains($url, 'moonshot.cn') => 'moonshot',
            str_contains($url, 'bigmodel.cn') => 'zhipu',
            str_contains($url, 'siliconflow.cn') => 'siliconflow',
            str_contains($url, 'openrouter.ai') => 'openrouter',
            str_contains($url, 'anthropic.com') => 'anthropic',
            default => 'custom',
        };
    }
}
