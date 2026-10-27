$ErrorActionPreference = 'Stop'
$compose = Join-Path $PSScriptRoot 'compose.yaml'

function Invoke-Compose {
    $ErrorActionPreference = 'Continue'
    & docker compose -f $compose @args
    if ($LASTEXITCODE -ne 0) { throw "Docker Compose failed: $args" }
}

Invoke-Compose up -d --wait --wait-timeout 180 mysqlrollback
$tables = & docker compose -f $compose exec -T mysqlrollback mariadb -uilias -plocal-upgrade11-db-only ilias -N -e 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE();'
if ($LASTEXITCODE -ne 0 -or "$tables".Trim() -ne '0') { throw 'Refusing to restore into a non-empty rollback database.' }
Invoke-Compose exec -T mysqlrollback sh -c 'mariadb -uilias -plocal-upgrade11-db-only ilias < /upgrade-backup/ilias10.sql'
Invoke-Compose run --rm --no-deps --entrypoint tar rollback10 -C /var/www/html/public/data -xzf /upgrade-backup/web10.tar.gz
Invoke-Compose run --rm --no-deps --entrypoint tar rollback10 -C /var/iliasdata/ilias -xzf /upgrade-backup/private10.tar.gz
Invoke-Compose up -d rollback10
$plugin = '/var/www/html/public/Customizing/global/plugins/Services/Repository/RepositoryObject/H5P'
Invoke-Compose exec -T rollback10 mkdir -p $plugin
Invoke-Compose exec -T rollback10 tar -xf /upgrade-backup/release10-plugin.tar -C $plugin
Invoke-Compose exec -T rollback10 chown -R www-data:www-data $plugin
Invoke-Compose exec -T rollback10 composer --quiet --no-plugins --no-scripts dump-autoload
Invoke-Compose exec -T rollback10 php cli/setup.php build -y
Invoke-Compose cp (Join-Path $PSScriptRoot '../upgrade9/check.php') rollback10:/tmp/check-upgrade.php
Invoke-Compose exec -T --user www-data rollback10 php /tmp/check-upgrade.php verify
Write-Output 'ILIAS 10 rollback verified against the original table and file manifest.'
