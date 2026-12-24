#!/usr/bin/env bash

composer_install_with_retries() {
    local sLogFile="$1"
    local sRetryMessage="$2"
    local iAttempt iDelay
    shift 2

    for iAttempt in 1 2 3; do
        if "$@" > "$sLogFile" 2>&1; then
            cat "$sLogFile"
            return 0
        fi

        cat "$sLogFile"
        if (( iAttempt == 3 )) || ! grep -Eiq \
            'HTTP(/[^[:space:]]+)?[[:space:]]+(408|429|500|502|503|504|520|521|522|523|524)|curl error (6|7|28|35|52|56)([^0-9]|$)|could not resolve host|name or service not known|temporary failure in name resolution|connection (reset|refused|timed out)|failed to connect|operation timed out|empty reply from server|recv failure|network is unreachable|no route to host' \
            "$sLogFile"; then
            return 1
        fi

        iDelay=$(( iAttempt * 15 ))
        echo "$sRetryMessage in ${iDelay}s (attempt $(( iAttempt + 1 ))/3)." >&2
        sleep "$iDelay"
    done
}
