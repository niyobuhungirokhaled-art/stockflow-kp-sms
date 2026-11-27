$ErrorActionPreference = "Stop"
Set-StrictMode -Version Latest

$Root = Resolve-Path (Join-Path $PSScriptRoot "..")
Set-Location $Root

$AppId = "stockflow-kp"
$AppFolderName = "StockFlow KP"
$VersionLine = Select-String -Path "pubspec.yaml" -Pattern "^version:" | Select-Object -First 1
$Version = (($VersionLine.Line -replace "^version:\s*", "") -split "\+")[0]
$BundleDir = Join-Path $Root "build\windows\x64\runner\Release"
$OutputDir = Join-Path $Root "build\installer\windows"
$PortableDir = Join-Path $OutputDir "$AppId-$Version-windows-x64"
$ZipPath = Join-Path $OutputDir "$AppId-$Version-windows-x64-portable.zip"

if (-not (Get-Command flutter -ErrorAction SilentlyContinue)) {
    throw "Flutter haijapatikana kwenye PATH."
}

Write-Host "Building Flutter Windows release..."
flutter pub get
flutter build windows --release

if (Test-Path $PortableDir) {
    Remove-Item $PortableDir -Recurse -Force
}
New-Item -ItemType Directory -Force -Path $PortableDir | Out-Null

Copy-Item -Path $BundleDir -Destination (Join-Path $PortableDir $AppFolderName) -Recurse

if (Test-Path $ZipPath) {
    Remove-Item $ZipPath -Force
}
Compress-Archive -Path (Join-Path $PortableDir $AppFolderName) -DestinationPath $ZipPath

Write-Host "Portable Windows build:"
Write-Host $ZipPath

$InnoScript = Join-Path $Root "windows\installer\stockflow_kp.iss"
$InnoCompiler = Get-Command ISCC.exe -ErrorAction SilentlyContinue
if ($InnoCompiler -and (Test-Path $InnoScript)) {
    Write-Host "Building Windows installer with Inno Setup..."
    & $InnoCompiler.Source $InnoScript "/DAppVersion=$Version" "/DSourceDir=$BundleDir" "/DOutputDir=$OutputDir"
} else {
    Write-Host "Inno Setup haijapatikana au .iss file haipo. Zip portable imetengenezwa tayari."
}
