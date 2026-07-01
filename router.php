<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $path;

// Handle directory paths and prefer matching sibling HTML files (e.g. mapping /blogs/blog/ to /blogs/blog.html)
$trimmedFile = rtrim($file, '/');
if (is_dir($file) || is_dir($trimmedFile)) {
    if (is_file($trimmedFile . '.html')) {
        $file = $trimmedFile . '.html';
    } else {
        $file = $trimmedFile . '/index.html';
    }
} else {
    // Try .html extension if the direct path doesn't exist as a file
    if (!is_file($file)) {
        $fileWithHtml = $file . '.html';
        if (is_file($fileWithHtml)) {
            $file = $fileWithHtml;
        }
    }
}

if (!is_file($file) || pathinfo($file, PATHINFO_EXTENSION) !== 'html') {
    return false;
}

// Do not process layout fragments (serve nav.html and footer.html statically)
if (basename($file) === 'nav.html' || basename($file) === 'footer.html') {
    return false;
}

$content = file_get_contents($file);

// Resolve relative URLs to root-absolute URLs to prevent broken assets on subfolder paths
$sitePath = str_replace(__DIR__, '', $file);
$sitePath = str_replace('\\', '/', $sitePath);
$baseDir = str_replace('\\', '/', dirname($sitePath));
if ($baseDir === '.' || $baseDir === '/') {
    $baseDir = '';
}

// Function to resolve relative paths
$resolveUrlPath = function($baseDir, $relativeUrl) {
    if ($relativeUrl === '' || preg_match('/^(?:[a-z]+:)?\/\//i', $relativeUrl) || strpos($relativeUrl, '/') === 0 || preg_match('/^(?:tel:|mailto:|javascript:|#)/i', $relativeUrl)) {
        return $relativeUrl;
    }
    
    // Separate query string and hash
    $query = '';
    if (($pos = strpos($relativeUrl, '?')) !== false) {
        $query = substr($relativeUrl, $pos);
        $relativeUrl = substr($relativeUrl, 0, $pos);
    }
    $hash = '';
    if (($pos = strpos($relativeUrl, '#')) !== false) {
        $hash = substr($relativeUrl, $pos);
        $relativeUrl = substr($relativeUrl, 0, $pos);
    }
    
    $path = $baseDir . '/' . $relativeUrl;
    $parts = explode('/', $path);
    $absolutes = [];
    foreach ($parts as $part) {
        if ($part === '' || $part === '.') continue;
        if ($part === '..') {
            array_pop($absolutes);
        } else {
            $absolutes[] = $part;
        }
    }
    return '/' . implode('/', $absolutes) . $query . $hash;
};

// Rewrite src/href/action attributes
$content = preg_replace_callback(
    '/(href|src|action)=["\'](.*?)["\']/i',
    function($matches) use ($baseDir, $resolveUrlPath) {
        return $matches[1] . '="' . $resolveUrlPath($baseDir, $matches[2]) . '"';
    },
    $content
);

// Rewrite url(...) in styles
$content = preg_replace_callback(
    '/url\s*\(\s*["\']?(.*?)["\']?\s*\)/i',
    function($matches) use ($baseDir, $resolveUrlPath) {
        return 'url("' . $resolveUrlPath($baseDir, $matches[1]) . '")';
    },
    $content
);

// Page already has clean structure (rewritten by us) — serve as-is
if (strpos($content, 'id="pe-app"') !== false) {
    return false;
}

$nav = file_get_contents(__DIR__ . '/nav.html');
$navCss = file_get_contents(__DIR__ . '/nav.css');

// Extract title
preg_match('/<title>(.*?)<\/title>/is', $content, $m);
$title = htmlspecialchars($m[1] ?? 'Pasta Evangelists', ENT_QUOTES);

// Extract head stylesheets/styles/fonts to preserve UI/UX
$headStyles = '';
if (preg_match('/<head[^>]*>(.*?)<\/head>/is', $content, $headMatch)) {
    $headContent = $headMatch[1];
    
    // Extract all <link> tags
    preg_match_all('/<link[^>]*>/is', $headContent, $links);
    if (!empty($links[0])) {
        foreach ($links[0] as $link) {
            // Keep stylesheet links, preconnects, dns-prefetch, and font links
            if (preg_match('/rel=["\'](stylesheet|preconnect|dns-prefetch)["\']/i', $link) || 
                strpos($link, 'fonts.googleapis') !== false || 
                strpos($link, 'fonts.gstatic') !== false) {
                $headStyles .= '  ' . $link . "\n";
            }
        }
    }
    
    // Extract all <style> tags
    preg_match_all('/<style[^>]*>.*?<\/style>/is', $headContent, $styles);
    if (!empty($styles[0])) {
        foreach ($styles[0] as $style) {
            $headStyles .= '  ' . $style . "\n";
        }
    }
}

// Extract body content, strip scripts/styles/Shopify bloat
preg_match('/<body[^>]*>(.*)<\/body>/is', $content, $m);
$bodyRaw = $m[1] ?? '';

// Remove only scripts, iframes, noscript (keep styles/links for visual appearance)
$bodyRaw = preg_replace('/<script[^>]*>.*?<\/script>/is', '', $bodyRaw);
$bodyRaw = preg_replace('/<noscript[^>]*>.*?<\/noscript>/is', '', $bodyRaw);
$bodyRaw = preg_replace('/<iframe[^>]*>.*?<\/iframe>/is', '', $bodyRaw);
// Remove original nav elements (replaced by nav.html)
$bodyRaw = preg_replace('/<header[^>]*class="[^"]*navbar[^"]*"[^>]*>.*?<\/header>/is', '', $bodyRaw);
$bodyRaw = preg_replace('/<div[^>]*class="[^"]*mobile-menu[^"]*"[^>]*>.*?<\/div>/is', '', $bodyRaw);
$bodyRaw = preg_replace('/<div[^>]*class="[^"]*mobile-menu-overlay[^"]*"[^>]*>.*?<\/div>/is', '', $bodyRaw);

// Strip any stray closing </div> tag at the start of the body content that would break the layout wrapping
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
<body>
  ' . $nav . '
  <div class="pe-content">' . $bodyRaw . '</div>
  <script src="/nav.js"></script>
</body>
</html>';

echo $html;
return true;
