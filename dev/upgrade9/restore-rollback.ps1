$ErrorActionPreference = 'Stop'
$compose = Join-Path $PSScriptRoot 'compose.yaml'

function Invoke-Compose {
    $ErrorActionPreference = 'Continue'
    & docker compose -f $compose @args
    if ($LASTEXITCODE -ne 0) { throw "Docker Compose failed: $args" }
}

Invoke-Compose up -d --wait --wait-timeout 180 mysqlrollback
$tables = & docker compose -f $compose exec -T mysqlrollback mariadb -uilias -plocal-upgrade-db-only ilias -N -e 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE();'
if ($LASTEXITCODE -ne 0 -or "$tables".Trim() -ne '0') {
    throw 'Refusing to restore into a non-empty rollback database.'
}
Invoke-Compose exec -T mysqlrollback sh -c 'mariadb -uilias -plocal-upgrade-db-only ilias < /upgrade-backup/ilias9.sql'
Invoke-Compose run --rm --no-deps --entrypoint tar rollback9 -C /var/www/html/data -xzf /upgrade-backup/web9.tar.gz
Invoke-Compose run --rm --no-deps --entrypoint tar rollback9 -C /var/iliasdata/ilias -xzf /upgrade-backup/private9.tar.gz
Invoke-Compose up -d rollback9
$plugin = '/var/www/html/Customizing/global/plugins/Services/Repository/RepositoryObject/H5P'
Invoke-Compose exec -T rollback9 tar -xf /upgrade-backup/upstream-plugin9.tar -C $plugin
Invoke-Compose exec -T rollback9 chown -R www-data:www-data $plugin
Invoke-Compose exec -T rollback9 composer --quiet --no-plugins --no-scripts dump-autoload
Invoke-Compose exec -T rollback9 php setup/cli.php build -y
Invoke-Compose cp (Join-Path $PSScriptRoot 'check.php') rollback9:/tmp/check-upgrade.php
Invoke-Compose exec -T --user www-data rollback9 php /tmp/check-upgrade.php verify
Write-Output 'Rollback verified against the original ILIAS 9 database and file manifest.'
