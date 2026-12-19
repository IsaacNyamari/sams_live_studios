# Sam's Live Studios - set up the livestream media server (humsols.com).
#
# humsols.com runs only the RTMP ingest and ffmpeg. The Laravel app runs elsewhere.
#
#   powershell -NoProfile -ExecutionPolicy Bypass -File .\deploy\livestream\deploy-livestream.ps1 `
#       -AppUrl https://your-app.example -CertEmail you@example.com
#
# You will be asked for the server password by ssh. It is not stored anywhere.
# The shared token is printed once: put it in the app's .env as LIVESTREAM_HOOK_TOKEN.

param(
    # Public URL of the Laravel app (where the RTMP server sends its callbacks).
    [Parameter(Mandatory)] [string]$AppUrl,

    # Email for the Let's Encrypt certificate.
    [Parameter(Mandatory)] [string]$CertEmail,

    [string]$Server = 'root@humsols.com',

    # Hostname that serves /hls/ and /glimpses/ over HTTPS. Its DNS must point at humsols.com.
    [string]$MediaHost = 'live.humsols.com',

    # Leave empty to generate one.
    [string]$HookToken = ''
)

$ErrorActionPreference = 'Stop'

if (-not (Get-Command ssh -ErrorAction SilentlyContinue)) {
    throw 'ssh was not found. Enable "OpenSSH Client" in Windows Optional Features.'
}
if ($AppUrl -notmatch '^https://') {
    throw 'AppUrl should start with https:// (the app is reached over the internet).'
}

if ([string]::IsNullOrWhiteSpace($HookToken)) {
    $chars = (48..57) + (65..90) + (97..122)
    $HookToken = -join ($chars | Get-Random -Count 40 | ForEach-Object { [char]$_ })
}

$scriptPath = Join-Path $PSScriptRoot 'install-livestream.sh'

Write-Host ''
Write-Host 'Add this to the Laravel app .env (and run php artisan config:clear):' -ForegroundColor Yellow
Write-Host "  LIVESTREAM_HOOK_TOKEN=$HookToken" -ForegroundColor Yellow
Write-Host "  LIVESTREAM_MEDIA_URL=https://$MediaHost" -ForegroundColor Yellow
Write-Host '  LIVESTREAM_RTMP_URL=rtmp://humsols.com/live' -ForegroundColor Yellow
Write-Host ''
Write-Host "Connecting to $Server with your SSH key." -ForegroundColor Cyan

# Copy the file byte-for-byte with scp. Piping text through PowerShell adds a
# byte-order mark, which breaks the shell. sed strips any carriage returns.
scp -o StrictHostKeyChecking=accept-new $scriptPath "${Server}:/root/humsols-live-install.sh"
if ($LASTEXITCODE -ne 0) {
    throw "Could not copy the installer to the server (exit code $LASTEXITCODE)."
}
$remoteCommand = "sed -i 's/\r`$//' /root/humsols-live-install.sh && " +
    "APP_URL='$AppUrl' HOOK_TOKEN='$HookToken' MEDIA_HOST='$MediaHost' CERT_EMAIL='$CertEmail' " +
    'bash /root/humsols-live-install.sh'
ssh -o StrictHostKeyChecking=accept-new $Server $remoteCommand

if ($LASTEXITCODE -ne 0) {
    throw "Remote install failed (exit code $LASTEXITCODE). Scroll up for the error."
}

Write-Host ''
Write-Host 'Media server installed. Set the .env values above in the app, then test with OBS.' -ForegroundColor Green

