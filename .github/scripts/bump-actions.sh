#!/usr/bin/env bash
#
# Moves every `uses: owner/repo@vN` in the workflow files to the newest major
# version that repo has released. Refs that are not a bare major tag (a full
# version, a branch, a commit sha) are left alone. Needs GH_TOKEN for `gh api`.

set -euo pipefail

workflows=(.github/workflows/*.yml)

grep -hoE 'uses: [A-Za-z0-9_.-]+/[A-Za-z0-9_.-]+@v[0-9]+$' "${workflows[@]}" \
    | sed 's/^uses: //' \
    | sort -u \
    | while IFS=@ read -r action current; do
        latest=$(gh api "repos/${action}/releases/latest" --jq '.tag_name' 2>/dev/null || true)
        major=$(echo "${latest#v}" | cut -d. -f1)

        if [[ ! "$major" =~ ^[0-9]+$ ]]; then
            echo "Skipping ${action}: no release found" >&2
            continue
        fi

        if (( major > ${current#v} )); then
            echo "- \`${action}\` ${current} to v${major}"
            sed -i "s#uses: ${action}@${current}\$#uses: ${action}@v${major}#" "${workflows[@]}"
        fi
    done
