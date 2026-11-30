#!/usr/bin/env bash
# Walks through one test panel with simulate.php: first with an empty cache, then with the filled one. The walk is cut
# into parts (PARTS, default 24) that run a few at a time (JOBS, default 4): every visit starts a fresh application,
# and one process that starts thousands of them runs out of memory.
# Usage: walk.sh <panel folder> <output folder> [options for simulate.php, such as --quick or --wings=down]
set -uo pipefail
kit="$(cd "$(dirname "$0")" && pwd)"
panel="$1"; out="$2"; shift 2
parts="${PARTS:-24}"; jobs="${JOBS:-4}"
mkdir -p "$out"; rm -f "$out"/report.json "$out"/*.txt
cd "$panel" || exit 2
export kit out parts
for run in empty filled; do
    # The cache is emptied once, before the first walk; the second walk finds what the first one left in it.
    if [ "$run" = empty ]; then php "$kit/simulate.php" --fresh --only=__nothing__ --part=2/2 >/dev/null 2>&1; fi
    seq 1 "$parts" | run="$run" xargs -P "$jobs" -I{} sh -c 'php "$kit/simulate.php" --label="$run" --part="{}/$parts" "$@" >"$out/$run-{}.txt" 2>&1' sh "$@"
done
php "$kit/report.php" "$out" --json >"$out/report.json"
php "$kit/report.php" "$out"
