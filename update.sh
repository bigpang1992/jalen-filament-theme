#!/usr/bin/env bash
#
# Jalen Filament Starter 生产更新脚本（唯一真源）
# 用途：强制同步远程代码 → 依赖 → 权限 → 迁移 → 发资源 → 清缓存 → 重载 → 冒烟
# 线上入口建议：bash /update.sh —— 薄包装 exec 到本文件，禁止在 /update.sh 再维护一份逻辑
# 禁止：在生产目录裸跑 git reset --hard（会绕过下方「运行时内容」暂存/还原）
#
# 使用前请改顶部 APP_DIR / SITE_URL / PHP / COMPOSER / WEB_USER 等为本机路径。
set -Eeuo pipefail

# ---------- 站点参数（按服务器改） ----------
APP_DIR=/www/wwwroot/jalen-filament
PHP=/www/server/php/83/bin/php
COMPOSER=/usr/local/bin/composer
WEB_USER=www
WEB_GROUP=www
# 留空则尝试从 .env 的 APP_URL 读取；仍空则冒烟跳过外网请求
SITE_URL=
LOG=/var/log/jalen-filament-update.log
BRANCH=main
TS=$(date +%Y%m%d-%H%M%S)

# ---------- 日志与错误处理 ----------
log() { printf '[%s] %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$*" | tee -a "$LOG"; }

PRESERVE_ROOT="/tmp/jalen-runtime-preserve-$TS"
IN_MAINTENANCE=0
PREV_HEAD=

# 把 reset 前暂存的 .env 等文件放回去；失败路径也要调，否则生产 .env 会被仓库里的演示 .env 覆盖
restore_preserved() {
  [ -d "$PRESERVE_ROOT" ] || return 0
  while IFS= read -r -d '' f; do
    rel=${f#"$PRESERVE_ROOT/"}
    mkdir -p "$APP_DIR/$(dirname "$rel")"
    cp -a "$f" "$APP_DIR/$rel"
    log "    已还原运行时内容: $rel"
  done < <(find "$PRESERVE_ROOT" -type f -print0 2>/dev/null)
  rm -rf "$PRESERVE_ROOT"
}

on_error() {
    local exit_code=$?
    local line=${BASH_LINENO[0]:-unknown}
    trap - ERR
    log "ERROR: 部署失败（exit=$exit_code, line=$line）。请检查上方日志与 $LOG"
    restore_preserved || log "ERROR: 还原暂存文件失败，手工从 $PRESERVE_ROOT 拷回（含 .env）"
    if [ "$IN_MAINTENANCE" = "1" ]; then
        "$PHP" artisan up >>"$LOG" 2>&1 || log "ERROR: artisan up 失败，请手工执行"
    fi
    if [ -n "$PREV_HEAD" ]; then
        log "       如需回滚：cd $APP_DIR && git reset --hard $PREV_HEAD（注意先保护 .env）"
    else
        log "       如需回滚：cd $APP_DIR && git log --oneline -5"
    fi
    exit "$exit_code"
}
trap on_error ERR

log "========== 开始更新 $TS =========="

# ---------- 前置检查 ----------
[ -d "$APP_DIR/.git" ] || { log "FATAL: 未找到应用目录 $APP_DIR"; exit 1; }
[ -x "$PHP" ] || { log "FATAL: 未找到 PHP $PHP（须 8.3+）"; exit 1; }
touch "$LOG" && chmod 640 "$LOG"

cd "$APP_DIR"
# 旧版脚本曾把整个目录（含 .git）改为 www 属主；保留 safe.directory 兼容这类历史部署
git config --global --add safe.directory "$APP_DIR" 2>/dev/null || true
PREV_HEAD=$(git rev-parse --short HEAD)
log "当前版本: $PREV_HEAD"

env_get() {
    local key=$1
    local val=
    if [ -f "$APP_DIR/.env" ]; then
        val=$(grep -E "^${key}=" "$APP_DIR/.env" | tail -n1 | cut -d= -f2- | tr -d '\r' | sed -e 's/^"//' -e 's/"$//' -e "s/^'//" -e "s/'$//")
    fi
    printf '%s' "$val"
}

if [ -z "$SITE_URL" ]; then
    SITE_URL=$(env_get APP_URL)
fi
SITE_URL=${SITE_URL%/}

ADMIN_PATH=$(env_get ADMIN_PATH)
ADMIN_PATH=${ADMIN_PATH:-j7p3w8}

# ---------- 1. 强制同步远程代码 ----------
log "==> 1/7 强制同步远程代码（丢弃本地未提交更改）"
# 被 git 跟踪、但线上必须保留本机版本的文件，reset 前暂存。
# .env：仓库刻意跟踪演示 .env，git reset --hard 会用演示值覆盖生产配置（git clean -e 只管未跟踪文件）
RUNTIME_CONTENT_ALWAYS=(
  .env
  # 例：database/data/example-copy.json
)
rm -rf "$PRESERVE_ROOT"
mkdir -p "$PRESERVE_ROOT"

preserve_one() {
  local rel=$1
  local src="$APP_DIR/$rel"
  [ -f "$src" ] || return 0
  mkdir -p "$PRESERVE_ROOT/$(dirname "$rel")"
  cp -a "$src" "$PRESERVE_ROOT/$rel"
  log "    已暂存运行时内容: $rel"
}

for rel in "${RUNTIME_CONTENT_ALWAYS[@]+"${RUNTIME_CONTENT_ALWAYS[@]}"}"; do
  [ -n "${rel:-}" ] || continue
  preserve_one "$rel"
done

# 兜底：任意已脏的 database/data/**/*-copy.json
while IFS= read -r rel; do
  [ -z "$rel" ] && continue
  case "$rel" in
    database/data/*-copy.json) preserve_one "$rel" ;;
  esac
done < <(git -C "$APP_DIR" diff --name-only -- 'database/data' 2>/dev/null || true)

git fetch origin
git reset --hard "origin/${BRANCH}"
git clean -fd \
  -e .env \
  -e .user.ini \
  -e public/.user.ini \
  -e public/uploads \
  -e public/storage \
  -e public/.well-known \
  -e storage \
  -e bootstrap/cache

restore_preserved
log "    已同步到: $(git rev-parse --short HEAD) $(git log -1 --pretty=%s)"

# ---------- 2. 依赖 ----------
log "==> 2/7 安装 Composer 依赖"
"$PHP" "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction 2>&1 | tee -a "$LOG"

# ---------- 3. 权限 ----------
log "==> 3/7 设置权限（代码只读，仅运行时目录归 $WEB_USER）"
# 代码目录不交给 Web 用户：PHP 进程被打穿时不能改写源码 / .git
find "$APP_DIR" -path "$APP_DIR/.git" -prune -o -path "$APP_DIR/vendor" -prune -o -type d -exec chmod 755 {} +
find "$APP_DIR" -path "$APP_DIR/.git" -prune -o -path "$APP_DIR/vendor" -prune -o -type f -exec chmod 644 {} +
for dir in storage bootstrap/cache public/uploads; do
  [ -d "$APP_DIR/$dir" ] || continue
  chown -R "$WEB_USER:$WEB_GROUP" "$APP_DIR/$dir"
  chmod -R ug+rwX "$APP_DIR/$dir"
done
# filament:assets / jalen-assets 由本脚本（root）写入，Web 进程只读即可
if [ -f "$APP_DIR/.env" ]; then
  chown "root:$WEB_GROUP" "$APP_DIR/.env"
  chmod 640 "$APP_DIR/.env"
fi
# find -type f chmod 644 会剥掉脚本可执行位
chmod 755 "$APP_DIR/update.sh"
log "    权限设置完成（storage / bootstrap/cache 可写，.env root:$WEB_GROUP 640）"

# ---------- 4. 数据库迁移 ----------
log "==> 4/7 维护模式 + 数据库迁移"
"$PHP" artisan down --retry=60 2>&1 | tee -a "$LOG"
IN_MAINTENANCE=1
"$PHP" artisan migrate --force 2>&1 | tee -a "$LOG"

# ---------- 5. 静态资源 ----------
log "==> 5/7 发布 Filament / Jalen 静态资源"
"$PHP" artisan filament:assets 2>&1 | tee -a "$LOG"
"$PHP" artisan vendor:publish --tag=jalen-assets --force 2>&1 | tee -a "$LOG"
"$PHP" artisan storage:link 2>&1 | tee -a "$LOG" || true

# ---------- 6. 缓存与服务 ----------
log "==> 6/7 清理缓存并重载服务"
"$PHP" artisan optimize:clear 2>&1 | tee -a "$LOG"
"$PHP" artisan config:cache 2>&1 | tee -a "$LOG"
"$PHP" artisan route:cache 2>&1 | tee -a "$LOG"
"$PHP" artisan view:cache 2>&1 | tee -a "$LOG"
"$PHP" artisan filament:optimize 2>&1 | tee -a "$LOG"
# 非 sync 队列必须另有常驻 worker；这里只提示，不在更新脚本里拉起
QUEUE_CONNECTION=$(env_get QUEUE_CONNECTION)
QUEUE_CONNECTION=${QUEUE_CONNECTION:-sync}
if [ "$QUEUE_CONNECTION" != "sync" ]; then
  log "    注意: QUEUE_CONNECTION=$QUEUE_CONNECTION，请确认 queue:work 常驻，否则邮件会积压"
fi
# 缓存文件由 root 生成，归还给 Web 用户以便运行时写 view 缓存
chown -R "$WEB_USER:$WEB_GROUP" "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
"$PHP" artisan up 2>&1 | tee -a "$LOG"
IN_MAINTENANCE=0
/etc/init.d/php-fpm-83 reload >>"$LOG" 2>&1 || /etc/init.d/php-fpm-83 restart >>"$LOG" 2>&1 || systemctl reload php8.3-fpm >>"$LOG" 2>&1 || true
systemctl reload nginx >>"$LOG" 2>&1 || true
log "    缓存已重建，服务已尝试重载"

# ---------- 7. 冒烟验证 ----------
log "==> 7/7 冒烟验证"
failed=0
# 生产下演示 APP_KEY / 初始口令等安全项会 FAIL（非零退出）
if ! "$PHP" artisan jalen:doctor 2>&1 | tee -a "$LOG"; then
    failed=1
fi
if [ -z "$SITE_URL" ]; then
    log "    SKIP: 未配置 SITE_URL / APP_URL，跳过 HTTP 冒烟"
else
    # / 与 /about 会 302 到 /{locale}/...，curl -L 跟随
    for path in \
      / \
      /about \
      /up \
      /sitemap.xml \
      "/${ADMIN_PATH}/login" \
      /css/filament/jalen-style.css \
      /css/filament/admin-login-jalen.css \
      /css/filament/admin-layout-jalen.css \
      /css/filament/admin-dashboard-jalen.css \
      /js/filament/admin-login-screensaver.js
    do
        code=$(curl -sL -o /dev/null -w '%{http_code}' --max-time 15 "${SITE_URL}${path}" || echo 000)
        log "    $code $path"
        [ "$code" = "200" ] || failed=1
    done
fi

if [ "$failed" -eq 0 ]; then
    log "========== 更新成功：$(git rev-parse --short HEAD) =========="
else
    log "ERROR: 冒烟验证存在失败项，请检查 $LOG"
    exit 1
fi
