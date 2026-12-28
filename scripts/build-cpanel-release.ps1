param(
    [switch]$SkipBuild,
    [switch]$IncludeVendor,
    [string]$Output = ''
)

$arguments = @('scripts/build-cpanel-release.php')
if ($SkipBuild) { $arguments += '--skip-build' }
if ($IncludeVendor) { $arguments += '--include-vendor' }
if ($Output -ne '') { $arguments += "--output=$Output" }

& php @arguments
exit $LASTEXITCODE
