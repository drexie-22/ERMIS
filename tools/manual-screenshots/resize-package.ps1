$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Drawing
$workspace = 'C:\xampp\htdocs\rmis'
$package = Join-Path $workspace 'user_manual_package'
$manifest = Get-Content -LiteralPath (Join-Path $package 'manual_screenshot_manifest.json') -Raw | ConvertFrom-Json
$results = @()
$count = 0
foreach ($entry in $manifest) {
    $sourcePath = Join-Path $workspace $entry.originalPath
    $targetPath = Join-Path $package $entry.reducedPath
    $sourceImage = [System.Drawing.Image]::FromFile($sourcePath)
    try {
        $targetWidth = [Math]::Min(1600, $sourceImage.Width)
        $targetHeight = [int][Math]::Round($sourceImage.Height * $targetWidth / $sourceImage.Width)
        $bitmap = New-Object System.Drawing.Bitmap($targetWidth, $targetHeight, [System.Drawing.Imaging.PixelFormat]::Format32bppArgb)
        try {
            $graphics = [System.Drawing.Graphics]::FromImage($bitmap)
            try {
                $graphics.CompositingMode = [System.Drawing.Drawing2D.CompositingMode]::SourceCopy
                $graphics.CompositingQuality = [System.Drawing.Drawing2D.CompositingQuality]::HighQuality
                $graphics.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
                $graphics.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::HighQuality
                $attributes = New-Object System.Drawing.Imaging.ImageAttributes
                try {
                    $attributes.SetWrapMode([System.Drawing.Drawing2D.WrapMode]::TileFlipXY)
                    $rect = New-Object System.Drawing.Rectangle(0, 0, $targetWidth, $targetHeight)
                    $graphics.DrawImage($sourceImage, $rect, 0, 0, $sourceImage.Width, $sourceImage.Height, [System.Drawing.GraphicsUnit]::Pixel, $attributes)
                } finally { $attributes.Dispose() }
            } finally { $graphics.Dispose() }
            $bitmap.Save($targetPath, [System.Drawing.Imaging.ImageFormat]::Png)
        } finally { $bitmap.Dispose() }
    } finally { $sourceImage.Dispose() }
    $check = [System.Drawing.Image]::FromFile($targetPath)
    try { $results += [pscustomobject]@{ path=$entry.reducedPath; width=$check.Width; height=$check.Height; bytes=(Get-Item -LiteralPath $targetPath).Length } }
    finally { $check.Dispose() }
    $count++
    if ($count % 100 -eq 0) { Write-Output "Resized $count images." }
}
$results | ConvertTo-Json -Depth 5 | Set-Content -LiteralPath (Join-Path $package 'resize_verification.json') -Encoding UTF8
Write-Output "Resized and decoded $count PNGs successfully."
