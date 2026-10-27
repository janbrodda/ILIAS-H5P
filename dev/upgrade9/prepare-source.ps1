$ErrorActionPreference = 'Stop'
$compose = Join-Path $PSScriptRoot 'compose.yaml'
$root = (Resolve-Path (Join-Path $PSScriptRoot '../..')).Path
$commit = 'b0b70ed6c0e7c84b38f6c2b0fe56f7b86b9e9176'
$archive = Join-Path $env:LOCALAPPDATA 'Temp/opencode/h5p-upstream-release9.tar'

function Invoke-Compose {
    $ErrorActionPreference = 'Continue'
    & docker compose -f $compose @args
    if ($LASTEXITCODE -ne 0) { throw "Docker Compose failed: $args" }
}

Invoke-Compose up -d --wait --wait-timeout 600 mysql9 ilias9
Invoke-Compose exec -T ilias9 test ! -f /upgrade-backup/seed.json
& git -C $root archive --format=tar "--output=$archive" $commit
if ($LASTEXITCODE -ne 0) { throw 'Cannot archive the pinned upstream commit.' }
Invoke-Compose cp $archive ilias9:/tmp/h5p-upstream-release9.tar
$plugin = '/var/www/html/Customizing/global/plugins/Services/Repository/RepositoryObject/H5P'
Invoke-Compose exec -T ilias9 mkdir -p $plugin
Invoke-Compose exec -T ilias9 tar -xf /tmp/h5p-upstream-release9.tar -C $plugin
Invoke-Compose exec -T ilias9 chown -R www-data:www-data $plugin
Invoke-Compose exec -T ilias9 chown www-data:www-data /upgrade-backup
Invoke-Compose exec -T ilias9 composer --quiet --no-plugins --no-scripts dump-autoload
Invoke-Compose exec -T ilias9 php setup/cli.php build -y
Invoke-Compose exec -T --user www-data ilias9 php setup/cli.php update -y --plugin H5P
Invoke-Compose cp (Join-Path $PSScriptRoot 'check.php') ilias9:/tmp/check-upgrade.php
foreach ($action in @('install', 'activate', 'seed')) {
    Invoke-Compose exec -T --user www-data ilias9 php /tmp/check-upgrade.php $action
}
Write-Output 'Open http://localhost:8109/goto.php?target=xhfp_85 (use the actual ref_id printed by seed). Complete the DIV fixture, leave the iframe state unchanged, then close the tab and create the snapshot.'
