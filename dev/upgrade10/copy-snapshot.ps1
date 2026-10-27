$ErrorActionPreference = 'Stop'
$compose = Join-Path $PSScriptRoot 'compose.yaml'

function Invoke-Compose {
    $ErrorActionPreference = 'Continue'
    & docker compose -f $compose @args
    if ($LASTEXITCODE -ne 0) { throw "Docker Compose failed: $args" }
}

Invoke-Compose exec -T ilias10 test -f /upgrade-backup/manifest10.json
Invoke-Compose up -d --wait --wait-timeout 180 mysql11
$tables = & docker compose -f $compose exec -T mysql11 mariadb -uilias -plocal-upgrade11-db-only ilias -N -e 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE();'
if ($LASTEXITCODE -ne 0 -or "$tables".Trim() -ne '0') { throw 'Refusing to restore into a non-empty target database.' }
Invoke-Compose exec -T ilias10 cp /tmp/h5p-release10.tar /upgrade-backup/release10-plugin.tar
Invoke-Compose stop ilias10
Invoke-Compose run --rm --no-deps --entrypoint tar ilias10 -C /var/www/html/public/data -czf /upgrade-backup/web10.tar.gz .
Invoke-Compose run --rm --no-deps --entrypoint tar ilias10 -C /var/iliasdata/ilias -czf /upgrade-backup/private10.tar.gz .
Invoke-Compose exec -T mysql10 sh -c 'mariadb-dump -uilias -plocal-upgrade11-db-only --single-transaction --hex-blob --default-character-set=utf8 ilias > /upgrade-backup/ilias10.sql'
Invoke-Compose exec -T mysql11 sh -c 'mariadb -uilias -plocal-upgrade11-db-only ilias < /upgrade-backup/ilias10.sql'
Invoke-Compose run --rm --no-deps --entrypoint tar ilias11 -C /var/www/html/public/data -xzf /upgrade-backup/web10.tar.gz
Invoke-Compose run --rm --no-deps --entrypoint tar ilias11 -C /var/iliasdata/ilias -xzf /upgrade-backup/private10.tar.gz
Write-Output 'Source stopped; consistent ILIAS 10 snapshot restored into separate ILIAS 11 target volumes/database.'
