#!/usr/bin/env bash

set -euo pipefail

script_dir="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
module_dir="$(cd -- "${script_dir}/.." && pwd)"
version="${1:-0.1.0-dev}"
output_dir="${2:-${module_dir}/dist}"

if [[ ! "${version}" =~ ^[0-9]+\.[0-9]+\.[0-9]+([.-][0-9A-Za-z.-]+)?$ ]]; then
    echo "Invalid semantic version: ${version}" >&2
    exit 1
fi

stage_dir="$(mktemp -d -t superpdp-release.XXXXXX)"
cleanup() {
    if [[ "${stage_dir}" == /tmp/superpdp-release.* && -d "${stage_dir}" ]]; then
        rm -rf -- "${stage_dir}"
    fi
}
trap cleanup EXIT

mkdir -p -- "${stage_dir}/SuperPdp" "${output_dir}"
output_dir="$(cd -- "${output_dir}" && pwd)"

release_paths=(
    Config
    Console
    Data
    Database
    Entities
    Exceptions
    Http
    Jobs
    Providers
    Resources
    Routes
    Services
    Tests
    .env.example
    .gitignore
    composer.json
    CHANGELOG.md
    CONTRIBUTING.md
    HOWTO.md
    module.json
    PUBLISHING.md
    README.md
    SECURITY.md
    STATUS.md
)

if [[ -f "${module_dir}/LICENSE" ]]; then
    release_paths+=(LICENSE)
elif [[ "${version}" != *dev* ]]; then
    echo 'A non-development release requires a LICENSE file.' >&2
    exit 1
fi

for release_path in "${release_paths[@]}"; do
    if [[ ! -e "${module_dir}/${release_path}" ]]; then
        echo "Required release path is missing: ${release_path}" >&2
        exit 1
    fi

    cp -a -- "${module_dir}/${release_path}" "${stage_dir}/SuperPdp/"
done

if find "${stage_dir}" -type f \( -name '.env' -o -name '.env.*' ! -name '.env.example' -o -iname '*.pdf' \) -print -quit | grep -q .; then
    echo 'Release staging contains a forbidden environment file or PDF.' >&2
    exit 1
fi

if rg -n --hidden 'SUPERPDP_(CLIENT_ID|CLIENT_SECRET|ACCESS_TOKEN)=[^[:space:]]+' "${stage_dir}" >/dev/null; then
    echo 'Release staging contains a populated SUPER PDP credential.' >&2
    exit 1
fi

archive_name="invoiceshelf-superpdp-${version}.zip"
archive="${output_dir}/${archive_name}"
temporary_archive="${stage_dir}/${archive_name}"
(
    cd -- "${stage_dir}"
    find SuperPdp -type f -print0 | LC_ALL=C sort -z | xargs -0 zip -X -q "${temporary_archive}"
)
mv -f -- "${temporary_archive}" "${archive}"

(
    cd -- "${output_dir}"
    sha256sum "${archive_name}" > "${archive_name}.sha256"
)

echo "Built ${archive}"
echo "Checksum ${archive}.sha256"
