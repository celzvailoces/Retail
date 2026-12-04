param(
    [Parameter(Mandatory=$true)][string]$JavaHome,
    [Parameter(Mandatory=$true)][string]$BuildTools,
    [Parameter(Mandatory=$true)][string]$AndroidJar,
    [Parameter(Mandatory=$true)][string]$Keystore,
    [string]$KeyAlias = 'smartbiz-retail'
)

$ErrorActionPreference = 'Stop'
if (!$env:RETAILHUBPH_APK_PASSWORD) { throw 'Set RETAILHUBPH_APK_PASSWORD to the signing keystore password.' }
$Keystore = (Resolve-Path -LiteralPath $Keystore).Path
$env:JAVA_HOME = (Resolve-Path -LiteralPath $JavaHome).Path
$project = Split-Path -Parent $PSScriptRoot
$output = Join-Path $project 'downloads/retailhubph.apk'
$tempRoot = [IO.Path]::GetFullPath([IO.Path]::GetTempPath())
$work = Join-Path $tempRoot ([Guid]::NewGuid().ToString('N'))

function Invoke-BuildTool {
    param([string]$Tool, [string[]]$Arguments)
    & $Tool @Arguments
    if ($LASTEXITCODE -ne 0) { throw "$Tool failed with exit code $LASTEXITCODE." }
}

New-Item -ItemType Directory -Path "$work/classes", "$work/res/mipmap-xxxhdpi" -Force | Out-Null
try {
    Copy-Item -LiteralPath "$project/img/app-icon-192.png" -Destination "$work/res/mipmap-xxxhdpi/ic_launcher.png"
    Invoke-BuildTool "$BuildTools/aapt2.exe" @('compile', '--dir', "$work/res", '-o', "$work/resources.zip")
    Invoke-BuildTool "$BuildTools/aapt2.exe" @('link', '-I', $AndroidJar, '--manifest', "$PSScriptRoot/AndroidManifest.xml", '-o', "$work/unsigned.apk", "$work/resources.zip")
    Invoke-BuildTool "$JavaHome/bin/javac.exe" @('--release', '8', '-classpath', $AndroidJar, '-d', "$work/classes", "$PSScriptRoot/MainActivity.java")
    Invoke-BuildTool "$BuildTools/d8.bat" @('--min-api', '23', '--lib', $AndroidJar, '--output', $work, "$work/classes/com/smartbiz/retail/MainActivity.class")

    Push-Location $work
    try {
        Invoke-BuildTool "$JavaHome/bin/jar.exe" @('uf', 'unsigned.apk', 'classes.dex')
    } finally {
        Pop-Location
    }

    Invoke-BuildTool "$BuildTools/zipalign.exe" @('-f', '4', "$work/unsigned.apk", "$work/aligned.apk")
    Invoke-BuildTool "$BuildTools/apksigner.bat" @('sign', '--ks', $Keystore, '--ks-key-alias', $KeyAlias, '--ks-pass', 'env:RETAILHUBPH_APK_PASSWORD', '--key-pass', 'env:RETAILHUBPH_APK_PASSWORD', '--v4-signing-enabled', 'false', '--out', "$work/signed.apk", "$work/aligned.apk")
    Invoke-BuildTool "$BuildTools/apksigner.bat" @('verify', '--verbose', "$work/signed.apk")
    Copy-Item -LiteralPath "$work/signed.apk" -Destination $output -Force
} finally {
    $resolvedWork = (Resolve-Path -LiteralPath $work).Path
    if ((Split-Path -Parent $resolvedWork) -eq $tempRoot.TrimEnd('\')) {
        Remove-Item -LiteralPath $resolvedWork -Recurse -Force
    }
}
