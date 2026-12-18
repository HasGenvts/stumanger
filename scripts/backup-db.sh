#!/usr/bin/env bash
# SQLite 备份：在线热备份 + 保留最近 N 份
# 用法：./scripts/backup-db.sh [备份目录] [保留份数]
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
DB="${DB_DATABASE:-$ROOT/database/database.sqlite}"
DEST="${1:-$ROOT/storage/backups}"
KEEP="${2:-14}"

[ -f "$DB" ] || { echo "找不到数据库：$DB"; exit 1; }
mkdir -p "$DEST"

STAMP="$(date +%Y%m%d-%H%M%S)"
OUT="$DEST/stumanger-$STAMP.sqlite"

if command -v sqlite3 >/dev/null 2>&1; then
    # 热备份，避免拷到正在写入的半截文件
    sqlite3 "$DB" ".backup '$OUT'"
else
    cp "$DB" "$OUT"
fi

gzip -f "$OUT"
echo "已备份：$OUT.gz"

# 只保留最近 KEEP 份
ls -1t "$DEST"/stumanger-*.sqlite.gz 2>/dev/null | tail -n +$((KEEP + 1)) | xargs -r rm -f
