$ErrorActionPreference = 'Stop'
$runtimePath = Join-Path $PSScriptRoot '.runtime'
if (!(Test-Path (Join-Path $runtimePath 'environment.json'))) { throw 'Provision the documentation environment first.' }
$routerPath = Join-Path $PSScriptRoot 'router.php'
$server = Start-Process -FilePath 'C:\xampp\php\php.exe' -ArgumentList @('-d', 'disable_functions=mail,exec,shell_exec,system,passthru,proc_open,popen', '-S', 'localhost:8765', ('"' + $routerPath + '"')) -WorkingDirectory $runtimePath -WindowStyle Hidden -RedirectStandardOutput (Join-Path $runtimePath 'server.log') -RedirectStandardError (Join-Path $runtimePath 'server-error.log') -PassThru
$server.Id | Set-Content (Join-Path $runtimePath 'server.pid')
Write-Output "Documentation server started on localhost:8765 (PID $($server.Id))."
