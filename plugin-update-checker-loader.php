<?php
/**
 * Plugin Update Checker Loader
 * 
 * Charge Plugin Update Checker depuis GitHub pour gérer les mises à jour automatiques.
 */

if (!defined('ABSPATH')) exit;

// Définir les constantes pour ce plugin
define('ST404_VACATION_PLUGIN_SLUG', 'st404-woo-vacation-mode');
define('ST404_VACATION_PLUGIN_VERSION', '1.5.0');
define('ST404_VACATION_GITHUB_USER', 'lestudio404');
define('ST404_VACATION_GITHUB_REPO', 'st404-woo-vacation-mode');

/**
 * Charge Plugin Update Checker si disponible
 * 
 * Deux options :
 * 1. Si PUC est dans un dossier 'plugin-update-checker' à la racine du plugin
 * 2. Si PUC est chargé via Composer
 */
function st404_vacation_load_update_checker() {
    $puc_path = __DIR__ . '/plugin-update-checker/plugin-update-checker.php';
    
    // Option 1: PUC dans un sous-dossier
    if (file_exists($puc_path)) {
        require_once $puc_path;
    }
    // Option 2: PUC via Composer (si vous utilisez Composer)
    elseif (file_exists(__DIR__ . '/vendor/yahnis-elsts/plugin-update-checker/plugin-update-checker.php')) {
        require_once __DIR__ . '/vendor/yahnis-elsts/plugin-update-checker/plugin-update-checker.php';
    }
    // Option 3: PUC chargé par un autre plugin (mu-plugin, etc.)
    elseif (class_exists('YahnisElsts\PluginUpdateChecker\v5\PucFactory')) {
        // PUC est déjà chargé, on continue
    } else {
        // PUC n'est pas disponible, on ne fait rien
        return;
    }
    
    // Vérifier que la classe existe avant de l'utiliser (API v5)
    if (!class_exists('YahnisElsts\PluginUpdateChecker\v5\PucFactory')) {
        return;
    }
    
    // Configuration GitHub
    $github_user = ST404_VACATION_GITHUB_USER;
    $github_repo = ST404_VACATION_GITHUB_REPO;
    
    // Ne pas initialiser si les valeurs par défaut sont encore présentes
    if ($github_user === 'VOTRE-USERNAME' || $github_repo === 'VOTRE-REPO') {
        return;
    }
    
    // Construire l'URL du dépôt GitHub
    $metadata_url = sprintf(
        'https://github.com/%s/%s',
        $github_user,
        $github_repo
    );
    
    // IMPORTANT: Utiliser le fichier principal du plugin, pas le loader
    $plugin_file = dirname(__FILE__) . '/st404-woo-vacation-mode.php';
    
    // Initialiser le vérificateur de mise à jour (API v5)
    $update_checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
        $metadata_url,
        $plugin_file, // Fichier principal du plugin (pas le loader!)
        ST404_VACATION_PLUGIN_SLUG
    );
    // Déclarer explicitement la version installée (évite les erreurs d'arguments)
    if (method_exists('\YahnisElsts\PluginUpdateChecker\v5\PucFactory', 'addVersion')) {
        \YahnisElsts\PluginUpdateChecker\v5\PucFactory::addVersion(
            ST404_VACATION_PLUGIN_VERSION,
            $plugin_file,
            'Plugin_UpdateChecker'
        );
    }
    
    // Optionnel: Définir le nom de la branche (par défaut: master ou main)
    // $update_checker->setBranch('main');
    
    // IMPORTANT: Authentification requise pour les dépôts privés
    // Utilisez un Personal Access Token GitHub avec les permissions 'repo'
    // Créez un token ici: https://github.com/settings/tokens
    // Définissez-le via la constante ST404_VACATION_GITHUB_TOKEN dans wp-config.php
    $github_token = defined('ST404_VACATION_GITHUB_TOKEN') ? ST404_VACATION_GITHUB_TOKEN : '';
    
    if (!empty($github_token)) {
        $update_checker->setAuthentication($github_token);
    }
    
    // IMPORTANT: Activer les release assets pour utiliser les ZIP uploadés
    // au lieu du zipball_url (qui pointe vers le tag Git et peut contenir une ancienne version)
    if (method_exists($update_checker, 'getVcsApi')) {
        $vcs_api = $update_checker->getVcsApi();
        if ($vcs_api && method_exists($vcs_api, 'enableReleaseAssets')) {
            // Utiliser les assets ZIP uploadés (qui contiennent la bonne version)
            $vcs_api->enableReleaseAssets();
        }
    }
    
    // Stocker l'instance dans une variable globale pour pouvoir la récupérer plus tard
    global $st404_vacation_update_checker;
    $st404_vacation_update_checker = $update_checker;
    
    // Forcer une vérification immédiate si on est dans l'admin et que le transient est vide
    if (is_admin() && !get_transient('puc_update_st404-woo-vacation-mode')) {
        // Vérifier en arrière-plan après un court délai
        add_action('admin_init', function() use ($update_checker) {
            if (method_exists($update_checker, 'checkForUpdates')) {
                $update_checker->checkForUpdates();
            }
        }, 20);
    }
    
    return $update_checker;
}

// Charger le vérificateur de mise à jour
// Priorité 10 pour s'assurer que tout est chargé
add_action('plugins_loaded', 'st404_vacation_load_update_checker', 10);

