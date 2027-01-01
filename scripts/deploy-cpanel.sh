#!/usr/bin/env bash
set -Eeuo pipefail
set +x
: "$CPANEL_HOST"
: "$CPANEL_USERNAME"
: "$CPANEL_API_TOKEN"
: "$CPANEL_HOME"
CPANEL_HOST="$(printf '%s' "$CPANEL_HOST" | sed -E 's#^https?://##; s#/.*$##; s#:[0-9]+$##')"
CPANEL_HOME="$(printf '%s' "$CPANEL_HOME" | sed 's#/*$##')"
API_BASE="https://$CPANEL_HOST:2083/execute"
REMOTE_ROOT="$CPANEL_HOME/public_html"

upload_tree() {
  local local_root="$1" remote_root="$2"
  test -d "$local_root" || { echo "Missing directory: $local_root" >&2; return 1; }
  while IFS= read -r local_dir; do
    local relative remote_dir file response errors
    relative="$(printf '%s' "$local_dir" | sed "s#^$local_root/##")"
    remote_dir="$remote_root"
    if [[ "$local_dir" != "$local_root" ]]; then
      remote_dir="$remote_root/$relative"
    fi
    while IFS= read -r -d '' file; do
      response="$(curl --silent --show-error --fail-with-body --retry 2 --retry-delay 1 \
        -H "Authorization: cpanel $CPANEL_USERNAME:$CPANEL_API_TOKEN" \
        -F "dir=$remote_dir" -F "overwrite=1" -F "permissions=0644" \
        -F "file-0=@$file;filename=$(basename "$file")" "$API_BASE/Fileman/upload_files")"
      if ! jq -e '(.status == 1 or .result.status == 1) and ((.data.failed // .result.data.failed // 0) == 0) and (((.data.uploads // .result.data.uploads // []) | all(.status == 1)))' >/dev/null <<<"$response"; then
        errors="$(jq -c '{status, result_status: .result.status, errors: (.errors // .result.errors), data: (.data // .result.data), messages}' <<<"$response")"
        echo "Upload failed for $file to $remote_dir: $errors" >&2
        return 1
      fi
    done < <(find "$local_dir" -maxdepth 1 -type f -print0)
    echo "Processed $remote_dir"
  done < <(find "$local_root" -type d | sort)
}

upload_tree "dist" "$REMOTE_ROOT"
upload_tree "backend/api" "$REMOTE_ROOT/api"
upload_tree "backend/vendor" "$CPANEL_HOME/private/vendor"
# Ensure user-upload directories exist and cannot execute uploaded scripts.
for upload_area in projects posts; do
  mkdir -p "deploy/public_html/uploads/$upload_area"
  cp "deploy/public_html/uploads/.htaccess" "deploy/public_html/uploads/$upload_area/.htaccess"
done
upload_tree "deploy/public_html" "$REMOTE_ROOT"
echo "Truehost cPanel deployment upload completed."
