<?php
session_start();

// article_template.php

// Enable error reporting for debugging (remove in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

if (!isset($slug)) {
    echo "Invalid article.";
    exit();
}

// Adjust the article directory path
$articleDir = __DIR__ . '/articles/' . $slug;
$metaFile   = $articleDir . '/meta.json';

if (!file_exists($metaFile)) {
    echo "Article not found. Meta file path: $metaFile";
    exit();
}

$meta = json_decode(file_get_contents($metaFile), true);

if ($meta === null) {
    echo "Error decoding meta.json. JSON error: " . json_last_error_msg();
    exit();
}

// Supported languages for this article
$articleLangs = $meta['languages'] ?? [];

if (empty($articleLangs)) {
    echo "No languages available for this article.";
    exit();
}

// Get language preference
$cookieLang = $_COOKIE['lang'] ?? '';
$browserLang = substr($_SERVER['HTTP_ACCEPT_LANGUAGE'], 0, 2);
$lang = in_array($cookieLang, $articleLangs) ? $cookieLang : (in_array($browserLang, $articleLangs) ? $browserLang : $articleLangs[0]);

// Change language if selected
if (isset($_GET['lang']) && in_array($_GET['lang'], $articleLangs)) {
    $lang = $_GET['lang'];
    setcookie('lang', $lang, time() + (3600 * 24 * 30));
}

$contentFile = "$articleDir/content_$lang.html";
if (!file_exists($contentFile)) {
    echo "Content not available in selected language.";
    exit();
}

$content = file_get_contents($contentFile);

// Get the title in the selected language
if (isset($meta['titles']) && is_array($meta['titles'])) {
    $title = !empty($meta['titles'][$lang]) ? $meta['titles'][$lang] : reset($meta['titles']);
} else {
    $title = "Untitled Article";
}

// Adjust image paths
$content = preg_replace_callback('/<img[^>]+src=["\']([^"\'>]+)["\'][^>]*>/i', function ($matches) use ($slug) {
    $src = $matches[1];
    // Only adjust if the src is a relative path (does not start with http:// or https://)
    if (!preg_match('/^(http|https):\/\//', $src)) {
        $src = 'articles/' . $slug . '/' . basename($src);
    }
    return str_replace($matches[1], $src, $matches[0]);
}, $content);

// Language flags
$flags = [
    'en' => "\u{1F3F4}\u{E0067}\u{E0062}\u{E0065}\u{E006E}\u{E0067}\u{E007F}", // Flag of England (St. George's Cross)
    'es' => "\u{1F1F2}\u{1F1FD}", // Mexico flag
    'pt' => "\u{1F1E7}\u{1F1F7}", // Brazil flag
    'ar' => "\u{1F1F8}\u{1F1E6}", // Saudi Arabia flag
    'fa' => "\u{1F1EE}\u{1F1F7}", // Iran flag
    'zh' => "\u{1F1E8}\u{1F1F3}", // China flag
    'ja' => "\u{1F1EF}\u{1F1F5}", // Japan flag
    'ru' => "\u{1F1F7}\u{1F1FA}", // Russia flag
    'eo' => "\u{1F1EA}\u{1F1F6}", // Esperanto flag
];
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" dir="<?php echo in_array($lang, ['ar', 'fa']) ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($title); ?></title>
    <!-- Include Bootstrap CSS -->
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0/css/bootstrap.min.css">
    <style>
        /* Make the container wider */
        .container {
            max-width: 1200px;
        }
    </style>
</head>

<body>
    <!-- Navigation Menu -->
<?php include __DIR__ . '/menu.php'; ?>


    <div class="container mt-4">
        <!-- Language Switcher -->
        <div class="d-flex justify-content-end">
            <div class="language-switcher">
                <?php
                foreach ($articleLangs as $l) {
                    $flag = $flags[$l] ?? $l;
                    echo "<a href=\"?lang=$l\" class=\"btn btn-sm btn-outline-secondary ml-1\">$flag</a>";
                }
                ?>
            </div>
        </div>

        <!-- Article Content -->
        <div class="mt-3">
            <h1><?php echo htmlspecialchars($title); ?></h1>

            <!-- Edit Button if Logged In -->
            <?php if (isset($_SESSION['username'])): ?>
                <a href="https://asbestosstar.egoism.jp/blogtesting/edit.php?slug=<?php echo urlencode($slug); ?>" class="btn btn-warning mb-3">Edit Article</a>
            <?php endif; ?>

            <div>
                <?php echo $content; ?>
            </div>
        </div>
    </div>
</body>
</html>

