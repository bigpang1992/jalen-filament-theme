<?php

namespace Jalen\FilamentTheme\Foundation\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Event;
use Jalen\FilamentTheme\Foundation\FoundationConfig;
use Jalen\FilamentTheme\Foundation\Models\AiUsageLog;
use Jalen\FilamentTheme\Security\AuditLogger;

/**
 * 后台管理员在 Web 请求里对任意 Eloquent 模型的增删改写一条审计日志（security 通道）。
 * 只记模型类、主键与「变更了哪些字段」，不记字段值，避免口令 / 密钥 / 个人信息进日志。
 */
final class ResourceAuditTrail
{
  /** 仅变更这些字段时不记（登录 remember_token、时间戳等噪音） */
  private const NOISE_ATTRIBUTES = ['remember_token', 'updated_at', 'created_at'];

  /** @var list<class-string> */
  private const IGNORED_MODELS = [AiUsageLog::class];

  /** 批量导入等场景临时关闭逐模型审计 */
  private static int $suspended = 0;

  /**
   * 在回调期间暂停逐模型审计（用于批量导入，避免 5000 行产生 5000 条审计日志）。
   *
   * @template T
   * @param  callable(): T  $callback
   * @return T
   */
  public static function withoutModelAudit(callable $callback): mixed
  {
    self::$suspended++;

    try {
      return $callback();
    } finally {
      self::$suspended--;
    }
  }

  public static function register(): void
  {
    if (! (bool) config('security.audit_model_changes', true)) {
      return;
    }

    foreach (['created', 'updated', 'deleted'] as $action) {
      Event::listen('eloquent.'.$action.': *', static function (string $event, array $payload) use ($action): void {
        $model = $payload[0] ?? null;

        if ($model instanceof Model) {
          self::record($action, $model);
        }
      });
    }
  }

  public static function record(string $action, Model $model): void
  {
    if (self::$suspended > 0 || app()->runningInConsole() || in_array($model::class, self::IGNORED_MODELS, true)) {
      return;
    }

    $admin = FoundationConfig::authUser();

    if ($admin === null) {
      return;
    }

    $changed = [];

    if ($action === 'updated') {
      $changed = array_values(array_diff(array_keys($model->getChanges()), self::NOISE_ATTRIBUTES));

      if ($changed === []) {
        return;
      }
    }

    app(AuditLogger::class)->event('admin.model_'.$action, request(), array_filter([
      'admin' => $admin->getAuthIdentifier(),
      'model' => $model::class,
      'key' => $model->getKey(),
      'fields' => $changed,
    ], static fn (mixed $value): bool => $value !== [] && $value !== null));
  }
}
