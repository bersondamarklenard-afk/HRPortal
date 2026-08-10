Add-Type -AssemblyName System.Drawing

function New-HrBitmap([int]$size) {
    $bmp = New-Object System.Drawing.Bitmap $size, $size
    $g = [System.Drawing.Graphics]::FromImage($bmp)
    $g.SmoothingMode = [System.Drawing.Drawing2D.SmoothingMode]::AntiAlias
    $g.TextRenderingHint = [System.Drawing.Text.TextRenderingHint]::ClearTypeGridFit
    $g.InterpolationMode = [System.Drawing.Drawing2D.InterpolationMode]::HighQualityBicubic
    $g.PixelOffsetMode = [System.Drawing.Drawing2D.PixelOffsetMode]::HighQuality
    $g.Clear([System.Drawing.Color]::Transparent)

    $primary = [System.Drawing.Color]::FromArgb(255, 0, 59, 109)
    $accent  = [System.Drawing.Color]::FromArgb(255, 102, 154, 204)
    $white   = [System.Drawing.Color]::FromArgb(255, 255, 254, 254)

    $radius = [Math]::Max(2, [int]([Math]::Round($size * 0.22)))
    $path = New-Object System.Drawing.Drawing2D.GraphicsPath
    $d = $radius * 2
    $path.AddArc(0, 0, $d, $d, 180, 90)
    $path.AddArc($size - $d, 0, $d, $d, 270, 90)
    $path.AddArc($size - $d, $size - $d, $d, $d, 0, 90)
    $path.AddArc(0, $size - $d, $d, $d, 90, 90)
    $path.CloseFigure()

    $brush = New-Object System.Drawing.SolidBrush $primary
    $g.FillPath($brush, $path)
    $brush.Dispose()

    $stripeH = [Math]::Max(2, [int]([Math]::Round($size * 0.12)))
    $accentBrush = New-Object System.Drawing.SolidBrush $accent
    $g.SetClip($path)
    $g.FillRectangle($accentBrush, 0, $size - $stripeH, $size, $stripeH)
    $g.ResetClip()
    $accentBrush.Dispose()
    $path.Dispose()

    $fontSize = if ($size -le 16) { 8.0 } elseif ($size -le 32) { 14.0 } elseif ($size -le 48) { 20.0 } else { $size * 0.42 }
    $font = New-Object System.Drawing.Font "Segoe UI", $fontSize, ([System.Drawing.FontStyle]::Bold), ([System.Drawing.GraphicsUnit]::Pixel)
    $sf = New-Object System.Drawing.StringFormat
    $sf.Alignment = [System.Drawing.StringAlignment]::Center
    $sf.LineAlignment = [System.Drawing.StringAlignment]::Center
    $textBrush = New-Object System.Drawing.SolidBrush $white
    $textRect = New-Object System.Drawing.RectangleF 0, 0, $size, ($size - $stripeH * 0.35)
    if ($size -le 16) { $textRect.Y = -0.5 }
    $g.DrawString("HR", $font, $textBrush, $textRect, $sf)

    $textBrush.Dispose()
    $sf.Dispose()
    $font.Dispose()
    $g.Dispose()
    return $bmp
}

function Save-Ico([System.Drawing.Bitmap[]]$bitmaps, [string]$path) {
    $ms = New-Object System.IO.MemoryStream
    $bw = New-Object System.IO.BinaryWriter $ms
    $count = $bitmaps.Count
    $bw.Write([UInt16]0)
    $bw.Write([UInt16]1)
    $bw.Write([UInt16]$count)

    $imageData = New-Object System.Collections.Generic.List[byte[]]
    foreach ($b in $bitmaps) {
        $pms = New-Object System.IO.MemoryStream
        $b.Save($pms, [System.Drawing.Imaging.ImageFormat]::Png)
        $imageData.Add($pms.ToArray())
        $pms.Dispose()
    }

    $offset = 6 + (16 * $count)
    for ($i = 0; $i -lt $count; $i++) {
        $b = $bitmaps[$i]
        $w = if ($b.Width -ge 256) { 0 } else { [byte]$b.Width }
        $h = if ($b.Height -ge 256) { 0 } else { [byte]$b.Height }
        $data = $imageData[$i]
        $bw.Write($w)
        $bw.Write($h)
        $bw.Write([byte]0)
        $bw.Write([byte]0)
        $bw.Write([UInt16]1)
        $bw.Write([UInt16]32)
        $bw.Write([UInt32]$data.Length)
        $bw.Write([UInt32]$offset)
        $offset += $data.Length
    }
    foreach ($data in $imageData) { $bw.Write($data) }
    $bw.Flush()
    [System.IO.File]::WriteAllBytes($path, $ms.ToArray())
    $bw.Dispose()
    $ms.Dispose()
}

$outDir = "C:\xampp\htdocs\hrweb\assets\img"
$bmpsForIco = @()

foreach ($s in @(16, 32, 48, 180)) {
    $bmp = New-HrBitmap $s
    $file = if ($s -eq 180) { "apple-touch-icon.png" } else { "favicon-$s.png" }
    $path = Join-Path $outDir $file
    $bmp.Save($path, [System.Drawing.Imaging.ImageFormat]::Png)
    Write-Host "Wrote $path"
    if ($s -in 16,32,48) { $bmpsForIco += $bmp } else { $bmp.Dispose() }
}

$icoPath = Join-Path $outDir "favicon.ico"
Save-Ico $bmpsForIco $icoPath
Write-Host "Wrote $icoPath"
Copy-Item $icoPath "C:\xampp\htdocs\hrweb\favicon.ico" -Force
Write-Host "Wrote root favicon.ico"
foreach ($b in $bmpsForIco) { $b.Dispose() }
