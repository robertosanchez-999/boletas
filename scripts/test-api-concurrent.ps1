<#
.SYNOPSIS
  Lanza N peticiones en paralelo a POST /api/boletas/pdf.

.EXAMPLE
  .\scripts\test-api-concurrent.ps1 -Count 10

.EXAMPLE
  .\scripts\test-api-concurrent.ps1 -BaseUrl "http://127.0.0.1:8000" -ApiKey "tu_clave" -Count 10 -CurpFile "scripts\curps-prueba.txt"
#>
param(
    [string] $BaseUrl = "http://127.0.0.1:8000",
    [string] $ApiKey = "",
    [int] $Count = 10,
    [string] $CurpFile = "",
    [string] $Curp = "",
    [string] $Nivel = "primaria",
    [int] $Grado = 3,
    [int] $TimeoutSec = 180,
    [string] $OutDir = "storage\app\temp\prueba_concurrente"
)

$ErrorActionPreference = "Stop"
$BaseUrl = $BaseUrl.TrimEnd("/")

if ($ApiKey -eq "") {
    $envPath = Join-Path (Split-Path $PSScriptRoot -Parent) ".env"
    if (Test-Path $envPath) {
        $line = Select-String -Path $envPath -Pattern "^BOLETAS_API_KEYS=" | Select-Object -First 1
        if ($line) {
            $pairs = ($line.Line -replace "^BOLETAS_API_KEYS=", "").Trim().Trim('"')
            $first = ($pairs -split ",")[0]
            if ($first -match "^[^:]+:(.+)$") {
                $ApiKey = $Matches[1].Trim()
                Write-Host "API Key leida de .env (primer cliente)" -ForegroundColor DarkGray
            }
        }
    }
}

if ($ApiKey -eq "") {
    Write-Error "Indica -ApiKey o configura BOLETAS_API_KEYS en .env"
}

$defaultCurpFile = Join-Path $PSScriptRoot "curps-prueba.txt"
if ($CurpFile -eq "" -and (Test-Path $defaultCurpFile)) {
    $CurpFile = $defaultCurpFile
}

$curps = @()
if ($CurpFile -ne "" -and (Test-Path $CurpFile)) {
    $curps = Get-Content $CurpFile |
        Where-Object { $_ -notmatch '^\s*#' -and $_.Trim() -ne '' } |
        ForEach-Object { $_.Trim().ToUpper() } |
        Where-Object { $_.Length -eq 18 }
}

if ($curps.Count -eq 0 -and $Curp.Trim().Length -eq 18) {
    $curps = @($Curp.Trim().ToUpper())
}

if ($curps.Count -eq 0) {
    Write-Error "Usa -Curp XXXXXXXXXXXXXXXXXX o crea scripts\curps-prueba.txt con CURPs validas."
}

$list = New-Object System.Collections.Generic.List[string]
for ($i = 0; $i -lt $Count; $i++) {
    [void]$list.Add($curps[$i % $curps.Count])
}
$curps = $list.ToArray()

$root = Split-Path $PSScriptRoot -Parent
$outFull = Join-Path $root $OutDir
New-Item -ItemType Directory -Force -Path $outFull | Out-Null

Write-Host "URL:      $BaseUrl/api/boletas/pdf"
Write-Host "Peticiones: $Count en paralelo"
Write-Host "Salida:   $outFull"
Write-Host ""

$jobs = @()
$started = Get-Date

for ($i = 0; $i -lt $Count; $i++) {
    $curp = $curps[$i]
    $idx = $i + 1
    $outFile = Join-Path $outFull ("boleta_{0:D2}_{1}.pdf" -f $idx, $curp)

    $jobs += Start-Job -ScriptBlock {
        param($Url, $Key, $BodyJson, $Out, $Timeout, $Idx)
        $sw = [System.Diagnostics.Stopwatch]::StartNew()
        try {
            $r = Invoke-WebRequest -Uri $Url -Method POST `
                -Headers @{ "X-API-Key" = $Key; "Accept" = "application/pdf" } `
                -ContentType "application/json" `
                -Body $BodyJson `
                -TimeoutSec $Timeout `
                -OutFile $Out `
                -PassThru
            [PSCustomObject]@{
                Idx = $Idx
                Ok = $true
                Status = $r.StatusCode
                Ms = $sw.ElapsedMilliseconds
                Bytes = (Get-Item $Out).Length
                SourceKey = $r.Headers["X-Boleta-Source-Key"]
                RequestId = $r.Headers["X-Request-Id"]
                Error = ""
            }
        } catch {
            $status = 0
            $body = ""
            if ($_.Exception.Response) {
                $status = [int]$_.Exception.Response.StatusCode
                try {
                    $reader = New-Object System.IO.StreamReader($_.Exception.Response.GetResponseStream())
                    $body = $reader.ReadToEnd()
                } catch { }
            }
            [PSCustomObject]@{
                Idx = $Idx
                Ok = $false
                Status = $status
                Ms = $sw.ElapsedMilliseconds
                Bytes = 0
                SourceKey = ""
                RequestId = ""
                Error = if ($body.Length -gt 200) { $body.Substring(0, 200) + "..." } else { $body }
            }
        }
    } -ArgumentList (
        "$using:BaseUrl/api/boletas/pdf",
        $using:ApiKey,
        (@{ curp = $curp; nivel = $using:Nivel; grado = $using:Grado } | ConvertTo-Json -Compress),
        $outFile,
        $TimeoutSec,
        $idx
    )
}

Write-Host "Esperando $Count trabajos..."
$results = $jobs | Wait-Job | Receive-Job
$jobs | Remove-Job

$elapsed = ((Get-Date) - $started).TotalSeconds
$ok = ($results | Where-Object { $_.Ok }).Count
$fail = $Count - $ok

Write-Host ""
Write-Host "=== Resultado ($([math]::Round($elapsed, 1)) s total) ===" -ForegroundColor Cyan
$results | Sort-Object Idx | Format-Table Idx, Ok, Status, Ms, Bytes, SourceKey -AutoSize

if ($fail -gt 0) {
    Write-Host "Errores:" -ForegroundColor Yellow
    $results | Where-Object { -not $_.Ok } | ForEach-Object {
        Write-Host "  #$($_.Idx) HTTP $($_.Status): $($_.Error)"
    }
}

Write-Host ""
Write-Host "OK: $ok / $fail fallos. PDFs en: $outFull"
