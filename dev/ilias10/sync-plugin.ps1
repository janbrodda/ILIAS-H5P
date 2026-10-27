param(
    [string] $ComposeFile = (Join-Path $PSScriptRoot 'compose.yaml'),
    [ValidateSet('ilias', 'ilias10', 'ilias11')]
    [string] $Service = 'ilias'
)

$ErrorActionPreference = 'Stop'
$compose = (Resolve-Path $ComposeFile).Path
$root = (Resolve-Path (Join-Path $PSScriptRoot '../..')).Path
$target = '/var/www/html/public/Customizing/global/plugins/Services/Repository/RepositoryObject/H5P'

function Invoke-Compose {
    # Docker writes progress to stderr even on success (not a PowerShell error).
    $ErrorActionPreference = 'Continue'
    & docker compose -f $compose @args
    if ($LASTEXITCODE -ne 0) {
        throw "Docker Compose failed: $args"
    }
}

# Copy an explicit allowlist, never .git or local development/configuration files.
Invoke-Compose exec -T $Service mkdir -p $target
foreach ($name in @('classes', 'src', 'vendor', 'templates', 'lang', 'sql', 'plugin.php', 'composer.json', 'composer.lock', 'LuceneObjectDefinition.xml')) {
    Invoke-Compose cp (Join-Path $root $name) "${Service}:${target}/"
}
Invoke-Compose exec -T $Service chown -R www-data:www-data $target
Write-Output "Plugin source copied to $target. Run setup/autoload separately."
