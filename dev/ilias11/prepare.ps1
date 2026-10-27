$ErrorActionPreference = 'Stop'
$compose = Join-Path $PSScriptRoot 'compose.yaml'

function Invoke-Compose {
    $ErrorActionPreference = 'Continue'
    & docker compose -f $compose @args
    if ($LASTEXITCODE -ne 0) { throw "Docker Compose failed: $args" }
}

Invoke-Compose up -d --wait --wait-timeout 600
& (Join-Path $PSScriptRoot '../ilias10/sync-plugin.ps1') -ComposeFile $compose
Invoke-Compose exec -T ilias composer --no-plugins --no-scripts dump-autoload
Invoke-Compose exec -T ilias php cli/setup.php build -y
Invoke-Compose exec -T --user www-data ilias php cli/setup.php update -y --legacy-plugin H5P
Write-Output 'Prepared ILIAS 11. On first use install and activate H5P in Administration > Plugins.'
