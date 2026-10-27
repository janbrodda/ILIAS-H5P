$ErrorActionPreference = 'Stop'
$compose = Join-Path $PSScriptRoot 'compose.yaml'

function Invoke-Compose {
    $ErrorActionPreference = 'Continue'
    & docker compose -f $compose @args
    if ($LASTEXITCODE -ne 0) { throw "Docker Compose failed: $args" }
}

Invoke-Compose up -d ilias11
Invoke-Compose exec -T ilias11 test -f /upgrade-backup/manifest10.json
Invoke-Compose exec -T ilias11 test ! -f /upgrade-backup/upgrade11-verified
& (Join-Path $PSScriptRoot '../ilias10/sync-plugin.ps1') -ComposeFile $compose -Service ilias11
Invoke-Compose exec -T ilias11 composer --no-plugins --no-scripts dump-autoload
Invoke-Compose exec -T ilias11 php cli/setup.php build -y
Invoke-Compose exec -T --user www-data ilias11 php cli/setup.php update -y --no-legacy-plugins
Invoke-Compose exec -T --user www-data ilias11 php cli/setup.php update -y --legacy-plugin H5P
Invoke-Compose cp (Join-Path $PSScriptRoot '../upgrade9/check.php') ilias11:/tmp/check-upgrade.php
Invoke-Compose exec -T --user www-data ilias11 php /tmp/check-upgrade.php verify
Invoke-Compose exec -T ilias11 touch /upgrade-backup/upgrade11-verified
Write-Output '10->11 upgrade verified. Browser/mutation tests may now run on localhost:8121.'
