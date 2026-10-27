$ErrorActionPreference = 'Stop'
$compose = Join-Path $PSScriptRoot 'compose.yaml'

function Invoke-Compose {
    $ErrorActionPreference = 'Continue'
    & docker compose -f $compose @args
    if ($LASTEXITCODE -ne 0) { throw "Docker Compose failed: $args" }
}

# copy-snapshot.ps1 must have restored a consistent ILIAS 9 snapshot first.
Invoke-Compose up -d ilias10
Invoke-Compose exec -T ilias10 test -f /upgrade-backup/manifest9.json
Invoke-Compose exec -T ilias10 test ! -f /upgrade-backup/upgrade10-verified
& (Join-Path $PSScriptRoot '../ilias10/sync-plugin.ps1') -ComposeFile $compose -Service ilias10
Invoke-Compose exec -T ilias10 composer --no-plugins --no-scripts dump-autoload
Invoke-Compose exec -T ilias10 php cli/setup.php build -y
Invoke-Compose exec -T --user www-data ilias10 php cli/setup.php update -y --no-legacy-plugins
Invoke-Compose exec -T --user www-data ilias10 php cli/setup.php update -y --legacy-plugin H5P
Invoke-Compose cp (Join-Path $PSScriptRoot 'check.php') ilias10:/tmp/check-upgrade.php
Invoke-Compose exec -T --user www-data ilias10 php /tmp/check-upgrade.php verify
Invoke-Compose exec -T ilias10 touch /upgrade-backup/upgrade10-verified
Write-Output 'Upgrade verified. Browser and post-upgrade mutation tests can now run on localhost:8110.'
