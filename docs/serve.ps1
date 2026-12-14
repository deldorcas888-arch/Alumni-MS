$ErrorActionPreference = "Stop"

$root = [IO.Path]::GetFullPath($PSScriptRoot)
$publicFiles = @{
  "index.html" = "index.html"
  "styles.css" = "styles.css"
  "app.js" = "app.js"
}
$contentTypes = @{
  ".css" = "text/css; charset=utf-8"
  ".html" = "text/html; charset=utf-8"
  ".js" = "text/javascript; charset=utf-8"
}

$listener = New-Object System.Net.HttpListener
$listener.Prefixes.Add("http://127.0.0.1:8766/")
$listener.Start()
Write-Host "UNREConnect static demo: http://127.0.0.1:8766/ (press Ctrl+C to stop)"

try {
  while ($listener.IsListening) {
    $context = $listener.GetContext()
    try {
      $context.Response.Headers["X-Content-Type-Options"] = "nosniff"
      $path = [Uri]::UnescapeDataString($context.Request.Url.LocalPath.TrimStart("/")).Replace("\", "/")
      if ([string]::IsNullOrWhiteSpace($path)) {
        $path = "index.html"
      }

      if ($context.Request.HttpMethod -notin @("GET", "HEAD")) {
        $context.Response.StatusCode = 405
        continue
      }
      if (!$publicFiles.ContainsKey($path)) {
        $context.Response.StatusCode = 404
        continue
      }

      $filePath = [IO.Path]::GetFullPath([IO.Path]::Combine($root, $publicFiles[$path]))
      if (!(Test-Path -LiteralPath $filePath -PathType Leaf)) {
        $context.Response.StatusCode = 404
        continue
      }

      $extension = [IO.Path]::GetExtension($filePath).ToLowerInvariant()
      $context.Response.ContentType = $contentTypes[$extension]
      $bytes = [IO.File]::ReadAllBytes($filePath)
      $context.Response.ContentLength64 = $bytes.Length
      if ($context.Request.HttpMethod -eq "GET") {
        $context.Response.OutputStream.Write($bytes, 0, $bytes.Length)
      }
    } finally {
      $context.Response.Close()
    }
  }
} finally {
  $listener.Stop()
  $listener.Close()
}
