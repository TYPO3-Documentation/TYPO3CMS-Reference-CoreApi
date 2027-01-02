#!/usr/bin/env bash

# Only for GitHub Actions, run it before runTests.sh -s composerUpdate.
#
# Some GitHub runners resolve api.github.com to a proxy on their own loopback
# address. A rootless Podman container cannot reach it, so every Composer
# download fails with "curl error 7". In this case, switch the runner to its
# regular DNS resolver.
#
# Remove this script when GitHub has fixed the problem:
# https://github.com/actions/runner-images/issues/15583

if [ "${GITHUB_ACTIONS}" != "true" ]; then
    echo "This script changes the DNS settings, run it only in GitHub Actions" >&2
    exit 1
fi

resolveApi() {
    getent ahostsv4 api.github.com | awk 'NR == 1 { print $1 }'
}

IP=$(resolveApi)
echo "api.github.com resolves to '${IP}'"
if [[ "${IP}" != 127.* ]]; then
    exit 0
fi

sudo ln -sf /run/systemd/resolve/stub-resolv.conf /etc/resolv.conf
sudo resolvectl flush-caches
NEW_IP=$(resolveApi)
if [[ -z "${NEW_IP}" || "${NEW_IP}" == 127.* ]]; then
    echo "::warning title=Runner DNS::api.github.com still resolves to '${NEW_IP}', downloads will fail"
else
    echo "::notice title=Runner DNS::api.github.com resolved to ${IP}, now to ${NEW_IP}"
fi
exit 0
