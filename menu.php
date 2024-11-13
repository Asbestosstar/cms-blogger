<?php
// menu.php

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Load labels from JSON
$languageData = json_decode(file_get_contents(__DIR__ . '/languages.json'), true);
$menuLabels = $languageData['menu_labels'];
$languageNames = $languageData['language_names'];

// Language detection
$supported_langs = array_keys($languageNames);
$cookieLang = $_COOKIE['lang'] ?? '';
$browserLang = substr($_SERVER['HTTP_ACCEPT_LANGUAGE'], 0, 2);
$lang = in_array($cookieLang, $supported_langs) ? $cookieLang : (in_array($browserLang, $supported_langs) ? $browserLang : 'en');

// Calculate the base URL
$baseURL = "http://asbestosstar.egoism.jp/blogtesting/";
if ($baseURL === '/' || $baseURL === '\\') {
    $baseURL = '';
}

// Ensure the base URL ends with a slash if it's not empty
if ($baseURL !== '' && substr($baseURL, -1) !== '/') {
    $baseURL .= '/';
}
?>
<nav class="navbar navbar-expand-lg navbar-light bg-light">
    <a class="navbar-brand" href="<?php echo $baseURL . 'index.php'; ?>"><?php echo htmlspecialchars($menuLabels['home'][$lang] ?? 'Home'); ?></a>
    <div class="collapse navbar-collapse">
        <ul class="navbar-nav mr-auto">
            <!-- Menu items -->
            <li class="nav-item">
                <a class="nav-link btn btn-outline-primary mr-2" href="<?php echo $baseURL . 'index.php'; ?>"><?php echo htmlspecialchars($menuLabels['home'][$lang] ?? 'Home'); ?></a>
            </li>
            <?php if (isset($_SESSION['username'])): ?>
                <li class="nav-item">
                    <a class="nav-link btn btn-outline-primary mr-2" href="<?php echo $baseURL . 'write.php'; ?>"><?php echo htmlspecialchars($menuLabels['write_article'][$lang] ?? 'Write Article'); ?></a>
                </li>
                <li class="nav-item">
                    <a class="nav-link btn btn-outline-danger" href="<?php echo $baseURL . 'logout.php'; ?>"><?php echo htmlspecialchars($menuLabels['logout'][$lang] ?? 'Logout'); ?></a>
                </li>
            <?php else: ?>
                <li class="nav-item">
                    <a class="nav-link btn btn-outline-success" href="<?php echo $baseURL . 'login.php'; ?>"><?php echo htmlspecialchars($menuLabels['login'][$lang] ?? 'Login'); ?></a>
                </li>
            <?php endif; ?>
        </ul>
    </div>
</nav>
