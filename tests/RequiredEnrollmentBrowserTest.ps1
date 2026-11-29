# Run RequiredEnrollmentPagesTest.php first to capture read-only page fixtures.
$edgePath = 'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe'
$fixtureRoot = Join-Path ([IO.Path]::GetTempPath()) 'ermis-required-browser'
foreach ($name in @('staff-1', 'staff-2', 'portal')) {
    $fixturePath = Join-Path $fixtureRoot ($name + '.html')
    $fixtureUrl = 'file:///' + $fixturePath.Replace('\', '/')
    $profilePath = Join-Path ([IO.Path]::GetTempPath()) ('ermis-required-edge-' + $name)
    # File captures have a different origin; this isolated test profile permits
    # the original scripts to fetch the local geography data over HTTP.
    $browserOutput = (& $edgePath --headless --disable-gpu --disable-web-security --no-first-run "--user-data-dir=$profilePath" --virtual-time-budget=10000 --dump-dom $fixtureUrl 2>$null | Out-String)
    $result = [regex]::Match($browserOutput, '(?s)<pre id="required-results">(.*?)</pre>').Groups[1].Value
    if (-not $result -or $result.Contains('FAIL:')) { throw ($name + ' browser validation failed: ' + $result) }
    $count = [regex]::Matches($result, 'PASS:').Count
    Write-Output ('PASS: ' + $name + ' browser validation (' + $count + ' checks).')
}
$global:LASTEXITCODE = 0
