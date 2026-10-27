$ErrorActionPreference = 'Stop'
$compose = Join-Path $PSScriptRoot 'compose.yaml'
$variables = @('H5P_COMPOSE_PROJECT', 'H5P_HTTP_PORT', 'H5P_ILIAS_IMAGE')
$previous = @{}
foreach ($name in $variables) { $previous[$name] = [Environment]::GetEnvironmentVariable($name, 'Process') }

function Invoke-Compose {
    $ErrorActionPreference = 'Continue'
    & docker compose -f $compose @args
    if ($LASTEXITCODE -ne 0) { throw "Docker Compose failed: $args" }
}

try {
    $env:H5P_COMPOSE_PROJECT = 'ilias-h5p-11-php83'
    $env:H5P_HTTP_PORT = '8113'
    $env:H5P_ILIAS_IMAGE = 'srsolutions/ilias:11-php8.3-apache@sha256:6275876e410278ea123d5c7fc91ea431bfdb96717494bc39204df953ac35ce0c'
    & (Join-Path $PSScriptRoot 'prepare.ps1')
    Invoke-Compose cp (Join-Path $PSScriptRoot 'install.php') ilias:/tmp/h5p11-install.php
    Invoke-Compose exec -T --user www-data ilias php /tmp/h5p11-install.php install
    Invoke-Compose exec -T --user www-data ilias php /tmp/h5p11-install.php activate
    Invoke-Compose cp (Join-Path $PSScriptRoot '../ilias10/smoke.php') ilias:/tmp/h5p-smoke.php
    Invoke-Compose exec -T --user www-data ilias php /tmp/h5p-smoke.php
} finally {
    foreach ($name in $variables) { [Environment]::SetEnvironmentVariable($name, $previous[$name], 'Process') }
}
