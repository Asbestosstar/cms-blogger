<?php
session_start();
if (!isset($_SESSION['username'])) {
    header('Location: login.php');
    exit();
}

// Enable error reporting for debugging (remove in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$supported_langs = ['en', 'es', 'pt', 'ar', 'fa', 'zh', 'ja', 'ru', 'eo'];

// Get the 'slug' parameter
if (!isset($_GET['slug'])) {
    echo "Article slug not specified.";
    exit();
}

$slug = basename($_GET['slug']); // Use basename to prevent directory traversal
$articleDir = 'articles/' . $slug;
$metaFile = $articleDir . '/meta.json';

if (!file_exists($metaFile)) {
    echo "Article not found.";
    exit();
}

// Read existing metadata
$meta = json_decode(file_get_contents($metaFile), true);
if ($meta === null) {
    echo "Error decoding meta.json. JSON error: " . json_last_error_msg();
    exit();
}

// Get existing titles and languages
$existing_titles = $meta['titles'] ?? [];
$existing_languages = $meta['languages'] ?? [];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get titles per language
    $titles = $_POST['title'] ?? [];

    // Get contents per language
    $contents = $_POST['content'] ?? [];

    // Determine which languages have content
    $languages = [];
    foreach ($supported_langs as $lang) {
        if (!empty($titles[$lang]) || !empty($contents[$lang])) {
            $languages[] = $lang;
        }
    }

    if (empty($languages)) {
        echo "You must provide content in at least one language.";
        exit();
    }

    // Update meta.json
    $meta['titles'] = $titles;
    $meta['languages'] = $languages;

    file_put_contents($metaFile, json_encode($meta));

    // Update content files
    foreach ($languages as $lang) {
        $content = $contents[$lang] ?? '';
        file_put_contents("$articleDir/content_$lang.html", $content);
    }

    // Delete content files for languages no longer used
    foreach ($existing_languages as $lang) {
        if (!in_array($lang, $languages)) {
            $contentFile = "$articleDir/content_$lang.html";
            if (file_exists($contentFile)) {
                unlink($contentFile);
            }
        }
    }

    // Redirect to the article page
    header('Location: articles/' . urlencode($slug) . '/article.php');
    exit();
}

// Read existing content
$contents = [];
foreach ($supported_langs as $lang) {
    $contentFile = "$articleDir/content_$lang.html";
    if (file_exists($contentFile)) {
        $contents[$lang] = file_get_contents($contentFile);
    } else {
        $contents[$lang] = '';
    }
}

// Get the user's language preference
$cookieLang = $_COOKIE['lang'] ?? '';
$browserLang = substr($_SERVER['HTTP_ACCEPT_LANGUAGE'], 0, 2);
$preferredLang = in_array($cookieLang, $supported_langs) ? $cookieLang : (in_array($browserLang, $supported_langs) ? $browserLang : 'en');

?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Article</title>
    <script>
        let formModified = false;

        function setFormModified() {
            formModified = true;
        }

        window.addEventListener('beforeunload', function (e) {
            if (formModified) {
                e.preventDefault();
                e.returnValue = '';
            }
        });
    </script>
</head>
<body>
    <!-- Navigation Menu -->
    <?php include 'menu.php'; ?>

    <h1>Edit Article</h1>
    <form method="post" action="" oninput="setFormModified()">
        <h3>Titles</h3>
        <?php
        $languageNames = [
            'en' => 'English',
            'es' => 'Spanish',
            'pt' => 'Portuguese',
            'ar' => 'Arabic',
            'fa' => 'Persian',
            'zh' => 'Chinese',
            'ja' => 'Japanese',
            'ru' => 'Russian',
            'eo' => 'Esperanto',
        ];
        foreach ($supported_langs as $lang) {
            $titleValue = htmlspecialchars($existing_titles[$lang] ?? '');
            $titlePlaceholder = "Title in {$languageNames[$lang]}";
            echo "<label>$titlePlaceholder:</label> <input type=\"text\" name=\"title[$lang]\" value=\"$titleValue\"><br/><br/>";
        }
        ?>

        <h3>Content</h3>
        <?php
        foreach ($supported_langs as $lang) {
            $contentValue = htmlspecialchars($contents[$lang] ?? '');
            $contentPlaceholder = "HTML content in {$languageNames[$lang]}";
            echo "<label>{$languageNames[$lang]} Content:</label><br/>";
            echo "<textarea name=\"content[$lang]\" placeholder=\"$contentPlaceholder\" style=\"width:100%;height:200px;\">$contentValue</textarea><br/><br/>";
        }
        ?>

        <input type="submit" value="Save Changes">
    </form>
</body>
</html>
