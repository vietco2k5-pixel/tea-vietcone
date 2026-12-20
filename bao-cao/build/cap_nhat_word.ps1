# Cập nhật mục lục, danh mục bảng/hình và số trang bằng Microsoft Word, rồi xuất PDF cùng tên.
# Dùng: powershell -NoProfile -ExecutionPolicy Bypass -File cap_nhat_word.ps1 -Docx <đường dẫn .docx>
param([Parameter(Mandatory = $true)][string]$Docx)

$ErrorActionPreference = 'Stop'
[Console]::OutputEncoding = [System.Text.Encoding]::UTF8

if (-not (Test-Path -LiteralPath $Docx)) {
    [Console]::Error.WriteLine("Không tìm thấy file: $Docx")
    exit 2
}
$path = (Resolve-Path -LiteralPath $Docx).Path
$pdf = [System.IO.Path]::ChangeExtension($path, '.pdf')
$word = $null
$doc = $null
try {
    $word = New-Object -ComObject Word.Application
    $word.Visible = $false
    $word.DisplayAlerts = 0
    $doc = $word.Documents.Open($path, $false, $false, $false)
    $doc.Repaginate()
    # Cập nhật hai lần: lần đầu số trang của mục lục làm trang dịch chuyển.
    for ($pass = 0; $pass -lt 2; $pass++) {
        foreach ($toc in $doc.TablesOfContents) { $toc.Update() }
        $null = $doc.Fields.Update()
        $doc.Repaginate()
    }
    $doc.Save()
    $doc.ExportAsFixedFormat($pdf, 17)  # wdExportFormatPDF
    $pages = $doc.ComputeStatistics(2)   # wdStatisticPages
    Write-Output "Đã cập nhật mục lục và xuất PDF: $pdf ($pages trang)"
    exit 0
}
catch {
    [Console]::Error.WriteLine("Lỗi khi cập nhật bằng Word: $($_.Exception.Message). File .docx vẫn được giữ nguyên.")
    exit 1
}
finally {
    if ($doc -ne $null) { $doc.Close($false) }
    if ($word -ne $null) { $word.Quit() }
    [System.GC]::Collect()
}
