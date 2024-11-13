<?php
session_start();

// index.php

// Enable error reporting for debugging (remove in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Supported languages
$supported_langs = ['en', 'es', 'pt', 'ar', 'fa', 'zh', 'ja', 'ru', 'eo'];

// Get language preference
$cookieLang = $_COOKIE['lang'] ?? '';
$browserLang = substr($_SERVER['HTTP_ACCEPT_LANGUAGE'], 0, 2);
$lang = in_array($cookieLang, $supported_langs) ? $cookieLang : (in_array($browserLang, $supported_langs) ? $browserLang : 'en');

// Change language if selected
if (isset($_GET['lang']) && in_array($_GET['lang'], $supported_langs)) {
    $lang = $_GET['lang'];
    setcookie('lang', $lang, time() + (3600 * 24 * 30)); // Store for 30 days
}

// Fetch articles
$articles = [];
foreach (glob('articles/*/meta.json') as $metaFile) {
    $meta = json_decode(file_get_contents($metaFile), true);
    $articles[] = $meta;
}

// Sort articles by timestamp descending
usort($articles, function ($a, $b) {
    return $b['timestamp'] - $a['timestamp'];
});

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
<html lang="<?php echo $lang; ?>">
<head>
    <title>Blog Home</title>
    <!-- Include Bootstrap CSS -->
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0/css/bootstrap.min.css">
    <style>
        /* Make the container wider */
        .container-fluid {
            max-width: 1400px;
        }
    </style>
</head>

<body>
    <!-- Navigation Menu -->
    <?php include 'menu.php'; ?>

    <div class="container-fluid mt-4">
        <!-- Language Switcher -->
        <div class="d-flex justify-content-end">
            <div class="language-switcher">
                <?php
                foreach ($supported_langs as $l) {
                    $flag = $flags[$l] ?? $l;
                    echo "<a href=\"?lang=$l\" class=\"btn btn-sm btn-outline-secondary ml-1\">$flag</a>";
                }
                ?>
            </div>
        </div>

        <!-- Article List -->
        <div class="row mt-3">
            <?php foreach ($articles as $article): ?>
                <?php
                $slug = $article['slug'];
                $articleDir = 'articles/' . $slug;
                $contentFile = "$articleDir/content_$lang.html";
                if (!file_exists($contentFile)) {
                    // Use default language if the preferred language is not available
                    $contentFile = "$articleDir/content_" . $article['languages'][0] . ".html";
                    $lang = $article['languages'][0];
                }
                if (file_exists($contentFile)) {
                    $content = file_get_contents($contentFile);
                } else {
                    $content = '';
                }

                // Extract the first image from the content
                $imageUrl = null;
                if (preg_match('/<img[^>]+src=["\']([^"\'>]+)["\'][^>]*>/i', $content, $matches)) {
                    $imageUrl = $matches[1];
                    // Only adjust if the src is a relative path
                    if (!preg_match('/^(http|https):\/\//', $imageUrl)) {
                        $imageUrl = $articleDir . '/' . basename($imageUrl);
                    }
                }

                // Get the title in the selected language
                if (isset($article['titles']) && is_array($article['titles'])) {
                    $title = !empty($article['titles'][$lang]) ? $article['titles'][$lang] : reset($article['titles']);
                } else {
                    $title = "Untitled Article";
                }

                // Extract snippet (first 150 characters of the content, stripping HTML tags)
                $snippet = strip_tags($content);
                $snippet = mb_substr($snippet, 0, 150, 'UTF-8') . '...';
                ?>
                <div class="col-md-3 mb-4">
                    <div class="card">
                        <?php if ($imageUrl): ?>
                            <a href="articles/<?php echo urlencode($slug); ?>/article.php?lang=<?php echo $lang; ?>">
                                <img class="card-img-top" src="<?php echo htmlspecialchars($imageUrl); ?>" alt="Thumbnail">
                            </a>
                        <?php endif; ?>
                        <div class="card-body">
                            <h5 class="card-title">
                                <a href="articles/<?php echo urlencode($slug); ?>/article.php?lang=<?php echo $lang; ?>">
                                    <?php echo htmlspecialchars($title); ?>
                                </a>
                            </h5>
                            <p class="card-text">
                                <a href="articles/<?php echo urlencode($slug); ?>/article.php?lang=<?php echo $lang; ?>" style="color: inherit; text-decoration: none;">
                                    <?php echo htmlspecialchars($snippet); ?>
                                </a>
                            </p>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>

            <?php if (empty($articles)): ?>
                <p>No articles found.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
