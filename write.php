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

// Get the user's language preference
$cookieLang = $_COOKIE['lang'] ?? '';
$browserLang = substr($_SERVER['HTTP_ACCEPT_LANGUAGE'], 0, 2);
$lang = in_array($cookieLang, $supported_langs) ? $cookieLang : (in_array($browserLang, $supported_langs) ? $browserLang : 'en');

// Labels in different languages
$labels = [
    'write_article' => [
        'en' => 'Write a New Article',
        'es' => 'Escribir un Nuevo Art?culo',
        'pt' => 'Escrever um Novo Artigo',
        'ar' => '????? ???? ????',
        'fa' => '????? ????? ????',
        'zh' => '??????',
        'ja' => '????????',
        'ru' => '???????? ????? ??????',
        'eo' => 'Verki Novan Artikolon',
    ],
    'titles' => [
        'en' => 'Titles',
        'es' => 'T?tulos',
        'pt' => 'T?tulos',
        'ar' => '????????',
        'fa' => '??????',
        'zh' => '??',
        'ja' => '????',
        'ru' => '?????????',
        'eo' => 'Titoloj',
    ],
    'content' => [
        'en' => 'Content',
        'es' => 'Contenido',
        'pt' => 'Conte?do',
        'ar' => '???????',
        'fa' => '?????',
        'zh' => '??',
        'ja' => '?????',
        'ru' => '??????????',
        'eo' => 'Enhavo',
    ],
    'publish' => [
        'en' => 'Publish',
        'es' => 'Publicar',
        'pt' => 'Publicar',
        'ar' => '???',
        'fa' => '??????',
        'zh' => '??',
        'ja' => '????',
        'ru' => '????????????',
        'eo' => 'Publikigi',
    ],
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get titles per language
    $titles = $_POST['title'] ?? [];

    // Get contents per language
    $contents = $_POST['content'] ?? [];

    $timestamp  = time();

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

    // Use the default language (user's preferred language) for the slug, or the first available language
    $defaultLang = $lang;
    $titleForSlug = !empty($titles[$defaultLang]) ? $titles[$defaultLang] : reset($titles);
    $slug       = $timestamp . '_' . preg_replace('/[^a-z0-9]+/i', '-', strtolower($titleForSlug));
    $articleDir = 'articles/' . $slug;

    if (!file_exists($articleDir)) {
        mkdir($articleDir, 0755, true);
    }

    // Save content for each language
    foreach ($languages as $lang) {
        $content = $contents[$lang] ?? '';

        file_put_contents("$articleDir/content_$lang.html", $content);
    }

    // Save metadata
    $meta = [
        'titles'    => $titles,
        'languages' => $languages,
        'timestamp' => $timestamp,
        'slug'      => $slug
    ];
    file_put_contents("$articleDir/meta.json", json_encode($meta));

    // Create the PHP file for this article
    $phpContent = "<?php\n";
    $phpContent .= "\$slug = '$slug';\n";
    $phpContent .= "include '../../article_template.php';\n";
    $phpFilePath = "$articleDir/article.php";
    file_put_contents($phpFilePath, $phpContent);

    header('Location: index.php');
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title><?php echo htmlspecialchars($labels['write_article'][$lang] ?? 'Write Article'); ?></title>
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

    <h1><?php echo htmlspecialchars($labels['write_article'][$lang] ?? 'Write a New Article'); ?></h1>
    <form method="post" action="" oninput="setFormModified()">
        <h3><?php echo htmlspecialchars($labels['titles'][$lang] ?? 'Titles'); ?></h3>
        <?php
        foreach ($supported_langs as $languageCode) {
            $label = $languageNames[$languageCode];
            echo "Title in $label: <input type=\"text\" name=\"title[$languageCode]\"><br/><br/>";
        }
        ?>

        <h3><?php echo htmlspecialchars($labels['content'][$lang] ?? 'Content'); ?></h3>
        <?php
        foreach ($supported_langs as $languageCode) {
            $label = $languageNames[$languageCode];
            echo "<label>$label Content:</label><br/>";
            echo "<textarea name=\"content[$languageCode]\" placeholder=\"HTML content in $label\" style=\"width:100%;height:200px;\"></textarea><br/><br/>";
        }
        ?>

        <input type="submit" value="<?php echo htmlspecialchars($labels['publish'][$lang] ?? 'Publish'); ?>">
    </form>
</body>
</html>
