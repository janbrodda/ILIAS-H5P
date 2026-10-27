$ErrorActionPreference = 'Stop'
$compose = Join-Path $PSScriptRoot 'compose.yaml'

function Invoke-Compose {
    $ErrorActionPreference = 'Continue'
    & docker compose -f $compose @args
    if ($LASTEXITCODE -ne 0) { throw "Docker Compose failed: $args" }
}

Invoke-Compose exec -T ilias9 test -f /upgrade-backup/manifest9.json
Invoke-Compose up -d --wait --wait-timeout 180 mysql10
$tables = & docker compose -f $compose exec -T mysql10 mariadb -uilias -plocal-upgrade-db-only ilias -N -e 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE();'
if ($LASTEXITCODE -ne 0 -or "$tables".Trim() -ne '0') {
    throw 'Refusing to restore into a non-empty target database.'
}
Invoke-Compose exec -T ilias9 cp /tmp/h5p-upstream-release9.tar /upgrade-backup/upstream-plugin9.tar
Invoke-Compose stop ilias9
# The source web application is stopped. Helpers only read source volumes.
Invoke-Compose run --rm --no-deps --entrypoint tar ilias9 -C /var/www/html/data -czf /upgrade-backup/web9.tar.gz .
Invoke-Compose run --rm --no-deps --entrypoint tar ilias9 -C /var/iliasdata/ilias -czf /upgrade-backup/private9.tar.gz .
Invoke-Compose exec -T mysql9 sh -c 'mariadb-dump -uilias -plocal-upgrade-db-only --single-transaction --hex-blob --default-character-set=utf8 ilias > /upgrade-backup/ilias9.sql'
Invoke-Compose exec -T mysql10 sh -c 'mariadb -uilias -plocal-upgrade-db-only ilias < /upgrade-backup/ilias9.sql'
Invoke-Compose run --rm --no-deps --entrypoint tar ilias10 -C /var/www/html/public/data -xzf /upgrade-backup/web9.tar.gz
Invoke-Compose run --rm --no-deps --entrypoint tar ilias10 -C /var/iliasdata/ilias -xzf /upgrade-backup/private9.tar.gz
Write-Output 'ILIAS 9 snapshot copied to the separate ILIAS 10 database and volumes. Source remains stopped and unchanged.'
