param([string]$ProjectName = 'kleer')
$ErrorActionPreference = 'Stop'
$workspacePath = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..'))

function Invoke-Docker {
    param([string[]]$DockerArgs)
    & docker @DockerArgs
    if ($LASTEXITCODE -ne 0) { throw "Docker failed: $($DockerArgs[0])" }
}

Push-Location $workspacePath
try {
    # Read the currently running PHP image; no image download or application rebuild.
    $runtimeInfo = (& docker inspect kleer-php | ConvertFrom-Json)[0]
    if ($LASTEXITCODE -ne 0 -or !$runtimeInfo) { throw 'Start the existing KLEER stack first.' }
    if ($runtimeInfo.Config.Labels.'com.docker.compose.project' -ne $ProjectName) {
        throw 'ProjectName must match the running KLEER Compose project.'
    }
    $hostMount = $runtimeInfo.Mounts | Where-Object Destination -eq '/var/www/html'
    if (!$hostMount -or [IO.Path]::GetFullPath($hostMount.Source) -ne $workspacePath) {
        throw 'The running PHP container does not use this workspace. No changes made.'
    }
    $seedName = "$ProjectName-runtime-seed-$([guid]::NewGuid().ToString('N').Substring(0, 8))"
    $seedArchive = Join-Path ([IO.Path]::GetTempPath()) "$seedName.tar.gz"
    $volumeArgs = @()
    foreach ($entry in @(
        @{ Key = 'wp-includes'; Path = 'wp-includes' },
        @{ Key = 'wp-admin'; Path = 'wp-admin' },
        @{ Key = 'woocommerce'; Path = 'wp-content/plugins/woocommerce' }
    )) {
        $volumeName = "${ProjectName}_kleer-$($entry.Key)-fast"
        Invoke-Docker -DockerArgs @('volume', 'create', $volumeName) | Out-Null
        $volumeArgs += @('--mount', "type=volume,source=$volumeName,target=/runtime/$($entry.Path)")
    }
    $readyCheck = 'if [ -f /runtime/wp-includes/version.php ] && [ -f /runtime/wp-admin/admin.php ] && [ -f /runtime/wp-content/plugins/woocommerce/woocommerce.php ]; then echo ready; fi'
    $volumeState = & docker @(@('run', '--rm', '--network', 'none') + $volumeArgs + @('--entrypoint', 'sh', $runtimeInfo.Config.Image, '-c', $readyCheck))
    if ($LASTEXITCODE -ne 0) { throw 'Cannot inspect runtime volumes.' }
    if ($volumeState -ne 'ready') {
        Write-Host 'Packaging the existing core and WooCommerce files...'
        $containerArchive = "/tmp/$seedName.tar.gz"
        Invoke-Docker -DockerArgs @('exec', 'kleer-php', 'tar', '-czf', $containerArchive, '-C', '/var/www/html', 'wp-includes', 'wp-admin', 'wp-content/plugins/woocommerce')
        Invoke-Docker -DockerArgs @('cp', "kleer-php:$containerArchive", $seedArchive)
        Invoke-Docker -DockerArgs @('exec', 'kleer-php', 'rm', $containerArchive)
        # Existing initialized volumes are preserved, including updates made in WP Admin.
        $seedScript = @'
set -eu
if [ -f /runtime/wp-includes/version.php ] && [ -f /runtime/wp-admin/admin.php ] && [ -f /runtime/wp-content/plugins/woocommerce/woocommerce.php ]; then
  echo 'Runtime volumes are already initialized; keeping their existing contents.'
  exit 0
fi
if [ -f /runtime/wp-includes/version.php ] || [ -f /runtime/wp-admin/admin.php ] || [ -f /runtime/wp-content/plugins/woocommerce/woocommerce.php ]; then
  echo 'Partially initialized runtime volumes. Refusing to overwrite existing files.' >&2
  exit 1
fi
tar -xzf /tmp/runtime-seed.tar.gz -C /runtime
test -f /runtime/wp-includes/version.php
test -f /runtime/wp-admin/admin.php
test -f /runtime/wp-content/plugins/woocommerce/woocommerce.php
chown -R www-data:www-data /runtime
echo 'Runtime volumes initialized.'
'@
        $seedScript = $seedScript -replace "`r`n", "`n"
        try {
            Invoke-Docker -DockerArgs (@('create', '--name', $seedName, '--network', 'none') + $volumeArgs + @('--entrypoint', 'sh', $runtimeInfo.Config.Image, '-c', $seedScript)) | Out-Null
            Invoke-Docker -DockerArgs @('cp', $seedArchive, "${seedName}:/tmp/runtime-seed.tar.gz")
            Invoke-Docker -DockerArgs @('start', '-a', $seedName)
            $seedExit = & docker inspect $seedName --format '{{.State.ExitCode}}'
            if ($LASTEXITCODE -ne 0 -or $seedExit -ne '0') { throw 'Runtime initialization failed. The running site has not been changed.' }
        } finally {
            # Remove only the temporary helper created by this invocation; never a volume.
            & docker rm $seedName | Out-Null
            if (Test-Path -LiteralPath $seedArchive) { Remove-Item -LiteralPath $seedArchive }
        }
    } else {
        Write-Host 'Using initialized runtime volumes; skipping the initial copy.'
    }
    Invoke-Docker -DockerArgs @('compose', '-p', $ProjectName, '-f', 'docker-compose.yml', '-f', 'docker-compose.fast.yml', 'config', '--quiet')
    Invoke-Docker -DockerArgs @('compose', '-p', $ProjectName, '-f', 'docker-compose.yml', '-f', 'docker-compose.fast.yml', 'up', '-d', '--no-deps', 'php', 'nginx')
    $localOverride = Join-Path $workspacePath 'docker-compose.override.yml'
    if (!(Test-Path -LiteralPath $localOverride)) {
        Copy-Item -LiteralPath (Join-Path $workspacePath 'docker-compose.fast.yml') -Destination $localOverride
        Write-Host 'Saved the local override so ordinary docker compose up keeps fast mounts.'
    } else {
        Write-Host 'Existing local override preserved. Use -f docker-compose.yml -f docker-compose.fast.yml when restarting.'
    }
    Write-Host 'Fast local runtime enabled. Theme/plugin edits still apply directly from this workspace.'
} finally {
    Pop-Location
}
