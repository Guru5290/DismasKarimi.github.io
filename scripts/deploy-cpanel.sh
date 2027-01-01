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

ensure_directory() {
  local remote="$1" parent name response errors
  parent="$(dirname "$remote")"; name="$(basename "$remote")"
  response="$(curl --silent --show-error --fail-with-body --retry 2 \
    -H "Authorization: cpanel $CPANEL_USERNAME:$CPANEL_API_TOKEN" \
    -X POST --data-urlencode "name=$name" --data-urlencode "path=$parent" \
    --data-urlencode "permissions=0755" "$API_BASE/Fileman/mkdir")"
  if jq -e '.result.status == 1' >/dev/null <<<"$response"; then return 0; fi
  errors="$(jq -r '
    [.result.errors?, .errors?]
    | map(if type == "array" then join(" ") elif . == null then empty else tostring end)
    | join(" ")
  ' <<<"$response")"
  if printf '%s' "$errors" | grep -Eqi 'already exists|file exists|directory exists'; then return 0; fi
  echo "Could not create remote directory: $remote" >&2
  echo "cPanel UAPI response (credentials are not included):" >&2
  jq -c '.' <<<"$response" >&2 || printf '%s\n' "$response" >&2
  if [[ -n "$errors" ]]; then printf 'Reported error: %s\n' "$errors" >&2; fi
  return 1
}

upload_tree() {
  local local_root="$1" remote_root="$2"
  test -d "$local_root" || { echo "Missing directory: $local_root" >&2; return 1; }
  while IFS= read -r local_dir; do
    local relative remote_dir file response errors
    relative="$(printf '%s' "$local_dir" | sed "s#^$local_root/##")"
    remote_dir="$remote_root"
    if [[ "$local_dir" != "$local_root" ]]; then
      remote_dir="$remote_root/$relative"; ensure_directory "$remote_dir"
    fi
    while IFS= read -r -d '' file; do
      response="$(curl --silent --show-error --fail-with-body --retry 2 --retry-delay 1 \
        -H "Authorization: cpanel $CPANEL_USERNAME:$CPANEL_API_TOKEN" \
        -F "dir=$remote_dir" -F "overwrite=1" -F "permissions=0644" \
        -F "file-0=@$file;filename=$(basename "$file")" "$API_BASE/Fileman/upload_files")"
      if ! jq -e '.result.status == 1' >/dev/null <<<"$response"; then
        errors="$(jq -c '.result.errors // .errors // .' <<<"$response")"
        echo "Upload failed for $file to $remote_dir: $errors" >&2; return 1
      fi
    done < <(find "$local_dir" -maxdepth 1 -type f -print0)
    echo "Processed $remote_dir"
  done < <(find "$local_root" -type d | sort)
}

ensure_directory "$CPANEL_HOME/private"
ensure_directory "$CPANEL_HOME/private/vendor"
upload_tree "dist" "$REMOTE_ROOT"
ensure_directory "$REMOTE_ROOT/api"
upload_tree "backend/api" "$REMOTE_ROOT/api"
upload_tree "backend/vendor" "$CPANEL_HOME/private/vendor"
upload_tree "deploy/public_html" "$REMOTE_ROOT"
ensure_directory "$REMOTE_ROOT/uploads"
ensure_directory "$REMOTE_ROOT/uploads/projects"
ensure_directory "$REMOTE_ROOT/uploads/posts"
echo "Truehost cPanel deployment upload completed."
