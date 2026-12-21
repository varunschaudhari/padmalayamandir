#!/usr/bin/env bash
# Run a build step; if it fails, publish the end of its output as a GitHub
# annotation (readable without signing in on a public repository).
# Usage: ci_step.sh "<label>" <command...>
label=$1; shift
log=$(mktemp)
set -o pipefail
"$@" 2>&1 | tee "$log"
status=${PIPESTATUS[0]}
encode() { sed -e 's/%/%25/g' | awk 'BEGIN{ORS="%0A"} {print}' | sed -e 's/\r/%0D/g'; }
if [ "$status" -ne 0 ]; then
  echo "::error title=${label} failed::$(grep -E 'error|Error|ERROR|FAILURE|What went wrong|Exception|\.dart:[0-9]+' "$log" | grep -v '^\s*$' | tail -n 60 | encode)"
  echo "::error title=${label} (last lines)::$(tail -n 40 "$log" | encode)"
  exit "$status"
fi
if [ "${CI_STEP_SUMMARY:-}" = "1" ]; then
  echo "::notice title=${label}::$(tail -n 40 "$log" | encode)"
fi
