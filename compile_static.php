<?php
// compile_static.php

$rootDir = __DIR__;

// 1. Scan directory recursively for all .html files
$di = new RecursiveDirectoryIterator($rootDir);
$it = new RecursiveIteratorIterator($di);
$htmlFiles = [];

foreach ($it as $file) {
    if ($file->isFile() && $file->getExtension() === 'html') {
        $filePath = $file->getRealPath();
        $basename = basename($filePath);
        if ($basename === 'nav.html' || $basename === 'footer.html' || $basename === 'POST.html' || $basename === 'cdn.html') {
            continue;
        }
        $htmlFiles[] = $filePath;
    }
}

$nav = file_get_contents($rootDir . '/nav.html');
$navCss = file_get_contents($rootDir . '/nav.css');

foreach ($htmlFiles as $file) {
    echo "Processing: $file\n";
    $content = file_get_contents($file);

    $sitePath = str_replace($rootDir, '', $file);
    $sitePath = str_replace('\\', '/', $sitePath);
    $baseDir = str_replace('\\', '/', dirname($sitePath));
    if ($baseDir === '.' || $baseDir === '/') $baseDir = '';

    $depth = ($baseDir !== '') ? count(explode('/', ltrim($baseDir, '/'))) : 0;
    $relativePrefix = str_repeat('../', $depth) ?: './';

    $resolveUrlPath = function($baseDir, $relativeUrl) {
        if ($relativeUrl === '' || preg_match('/^(?:[a-z]+:)?\/\//i', $relativeUrl) || strpos($relativeUrl, '/') === 0 || preg_match('/^(?:tel:|mailto:|javascript:|#)/i', $relativeUrl)) {
            return $relativeUrl;
        }
        $query = '';
        if (($pos = strpos($relativeUrl, '?')) !== false) { $query = substr($relativeUrl, $pos); $relativeUrl = substr($relativeUrl, 0, $pos); }
        $hash = '';
        if (($pos = strpos($relativeUrl, '#')) !== false) { $hash = substr($relativeUrl, $pos); $relativeUrl = substr($relativeUrl, 0, $pos); }
        $path = $baseDir . '/' . $relativeUrl;
        $parts = explode('/', $path);
        $absolutes = [];
        foreach ($parts as $part) {
            if ($part === '' || $part === '.') continue;
            if ($part === '..') array_pop($absolutes);
            else $absolutes[] = $part;
        }
        return '/' . implode('/', $absolutes) . $query . $hash;
    };

    if (strpos($content, 'id="pe-app"') === false) {
        preg_match('/<title>(.*?)<\/title>/is', $content, $m);
        $title = htmlspecialchars($m[1] ?? 'Asian Green Wok', ENT_QUOTES);

        $headStyles = '';
        if (preg_match('/<head[^>]*>(.*?)<\/head>/is', $content, $headMatch)) {
            $headContent = $headMatch[1];
            preg_match_all('/<link[^>]*>/is', $headContent, $links);
            if (!empty($links[0])) {
                foreach ($links[0] as $link) {
                    if (preg_match('/rel=["\'](stylesheet|preconnect|dns-prefetch)["\']/i', $link) ||
                        strpos($link, 'fonts.googleapis') !== false || strpos($link, 'fonts.gstatic') !== false) {
                        $headStyles .= '  ' . $link . "\n";
                    }
                }
            }
            preg_match_all('/<style[^>]*>.*?<\/style>/is', $headContent, $styles);
            if (!empty($styles[0])) {
                foreach ($styles[0] as $style) $headStyles .= '  ' . $style . "\n";
            }
        }

        preg_match('/<body[^>]*>(.*)<\/body>/is', $content, $m);
        $bodyRaw = $m[1] ?? '';
        $bodyRaw = preg_replace('/<script[^>]*>.*?<\/script>/is', '', $bodyRaw);
        $bodyRaw = preg_replace('/<noscript[^>]*>.*?<\/noscript>/is', '', $bodyRaw);
        $bodyRaw = preg_replace('/<iframe[^>]*>.*?<\/iframe>/is', '', $bodyRaw);
        $bodyRaw = preg_replace('/<header[^>]*class="[^"]*navbar[^"]*"[^>]*>.*?<\/header>/is', '', $bodyRaw);
        $bodyRaw = preg_replace('/<div[^>]*class="[^"]*mobile-menu[^"]*"[^>]*>.*?<\/div>/is', '', $bodyRaw);
        $bodyRaw = preg_replace('/^\s*<\/div>/is', '', $bodyRaw);

        $html = '<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>' . $title . '</title>
  <link rel="shortcut icon" type="image/png" href="/cdn/shop/files/favicon_32x_46703441-c500-463e-9148-aa207a389054_32x.png?v=1738819363">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700&display=swap" rel="stylesheet">
  ' . $headStyles . '
  <style>
    *,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
    html{scroll-behavior:smooth}
    ' . $navCss . '
    .pe-content{min-height:100vh}
  </style>
</head>
<body id="pe-app">
  ' . $nav . '
  <div class="pe-content">' . $bodyRaw . '</div>
  <script src="/nav.js"></script>
</body>
</html>';
    } else {
        $html = $content;
    }

    // Rewrite relative → root-absolute
    $html = preg_replace_callback('/(href|src|action)=["\'](.*?)["\']/i', function($matches) use ($baseDir, $resolveUrlPath) {
        return $matches[1] . '="' . $resolveUrlPath($baseDir, $matches[2]) . '"';
    }, $html);
    $html = preg_replace_callback('/url\s*\(\s*["\']?(.*?)["\']?\s*\)/i', function($matches) use ($baseDir, $resolveUrlPath) {
        return 'url("' . $resolveUrlPath($baseDir, $matches[1]) . '")';
    }, $html);

    // Rewrite root-absolute → file-relative
    $html = preg_replace_callback('/(href|src|action)=["\']\/([^"\'\/][^"\']*)["\']/i', function($matches) use ($relativePrefix) {
        return $matches[1] . '="' . $relativePrefix . $matches[2] . '"';
    }, $html);
    $html = preg_replace_callback('/(href|src|action)=["\']\/["\']/i', function($matches) use ($relativePrefix) {
        return $matches[1] . '="' . $relativePrefix . 'index.html"';
    }, $html);
    $html = preg_replace_callback('/url\s*\(\s*["\']?\/([^"\'\/][^"\')]*)\s*["\']?\s*\)/i', function($matches) use ($relativePrefix) {
        return 'url("' . $relativePrefix . $matches[1] . '")';
    }, $html);

    file_put_contents($file, $html);
}

echo "Compilation completed successfully!\n";
