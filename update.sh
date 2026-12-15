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

on_error() {
    local exit_code=$?
    local line=${BASH_LINENO[0]:-unknown}
    log "ERROR: 部署失败（exit=$exit_code, line=$line）。请检查上方日志与 $LOG"
    log "       如需回滚：cd $APP_DIR && git log --oneline -5"
    exit "$exit_code"
}
trap on_error ERR

log "========== 开始更新 $TS =========="

# ---------- 前置检查 ----------
[ -d "$APP_DIR/.git" ] || { log "FATAL: 未找到应用目录 $APP_DIR"; exit 1; }
[ -x "$PHP" ] || { log "FATAL: 未找到 PHP $PHP（须 8.3+）"; exit 1; }
touch "$LOG" && chmod 640 "$LOG"

cd "$APP_DIR"
# 脚本会把 .git 也改为 www 属主，需注册 safe.directory 否则下次 root 执行 git 会报 dubious ownership
git config --global --add safe.directory "$APP_DIR" 2>/dev/null || true
log "当前版本: $(git rev-parse --short HEAD)"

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
# 若日后把运营可写、且仍被 git 跟踪的内容文件放入仓库，在此列出，reset 前暂存
RUNTIME_CONTENT_ALWAYS=(
  # 例：database/data/example-copy.json
)
PRESERVE_ROOT="/tmp/jalen-runtime-preserve-$TS"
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

if [ -d "$PRESERVE_ROOT" ]; then
  while IFS= read -r -d '' f; do
    rel=${f#"$PRESERVE_ROOT/"}
    mkdir -p "$APP_DIR/$(dirname "$rel")"
    cp -a "$f" "$APP_DIR/$rel"
    log "    已还原运行时内容: $rel"
  done < <(find "$PRESERVE_ROOT" -type f -print0 2>/dev/null)
  rm -rf "$PRESERVE_ROOT"
fi
log "    已同步到: $(git rev-parse --short HEAD) $(git log -1 --pretty=%s)"

# ---------- 2. 依赖 ----------
log "==> 2/7 安装 Composer 依赖"
"$PHP" "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction 2>&1 | tee -a "$LOG"

# ---------- 3. 权限 ----------
log "==> 3/7 设置 $WEB_USER:$WEB_GROUP 权限"
chown -R "$WEB_USER:$WEB_GROUP" "$APP_DIR"
find "$APP_DIR" -type d -exec chmod 755 {} +
find "$APP_DIR" -type f -exec chmod 644 {} +
[ -f "$APP_DIR/.env" ] && chmod 640 "$APP_DIR/.env"
chmod -R 775 "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
[ -d "$APP_DIR/public/uploads" ] && chmod -R 775 "$APP_DIR/public/uploads"
# find -type f chmod 644 会剥掉脚本可执行位
chmod 755 "$APP_DIR/update.sh"
log "    权限设置完成（.env 保持 640，update.sh 保持可执行）"

# ---------- 4. 数据库迁移 ----------
log "==> 4/7 执行数据库迁移"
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
/etc/init.d/php-fpm-83 reload >>"$LOG" 2>&1 || /etc/init.d/php-fpm-83 restart >>"$LOG" 2>&1 || systemctl reload php8.3-fpm >>"$LOG" 2>&1 || true
systemctl reload nginx >>"$LOG" 2>&1 || true
log "    缓存已重建，服务已尝试重载"

# ---------- 7. 冒烟验证 ----------
log "==> 7/7 冒烟验证"
failed=0
if [ -z "$SITE_URL" ]; then
    log "    SKIP: 未配置 SITE_URL / APP_URL，跳过 HTTP 冒烟"
else
    for path in \
      / \
      /about \
      /up \
      "/${ADMIN_PATH}/login" \
      /css/filament/jalen-style.css \
      /css/filament/admin-login-jalen.css \
      /css/filament/admin-layout-jalen.css \
      /css/filament/admin-dashboard-jalen.css \
      /js/filament/admin-login-screensaver.js
    do
        code=$(curl -s -o /dev/null -w '%{http_code}' --max-time 15 "${SITE_URL}${path}" || echo 000)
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
