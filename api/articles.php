<?php
/**
 * BOUVREUILS.FR — API Articles + Gestion multi-admins
 * Fichier : api/articles.php
 *
 * Endpoints publics :
 *   GET  ?action=list                → articles publiés
 *   POST ?action=login               → connexion
 *   POST ?action=logout              → déconnexion
 *   GET  ?action=check_auth          → état de la session
 *
 * Endpoints admin (authentification requise) :
 *   GET  ?action=list_all            → tous les articles
 *   POST ?action=save                → créer / modifier un article
 *   POST ?action=delete              → supprimer un article
 *   POST ?action=toggle              → publier / dépublier
 *   GET  ?action=list_admins         → liste des comptes admin (super-admin seulement)
 *   POST ?action=add_admin           → ajouter un compte admin (super-admin seulement)
 *   POST ?action=delete_admin        → supprimer un compte admin (super-admin seulement)
 *   POST ?action=change_password     → changer son propre mot de passe
 */

// ─── FICHIERS DE DONNÉES ─────────────────────────────────────────
define('DATA_FILE',     __DIR__ . '/../data/articles.json');
define('ADMINS_FILE',   __DIR__ . '/../data/admins.json');
define('ANNONCES_FILE', __DIR__ . '/../data/annonces.json');
define('SESSION_KEY', 'bouvreuils_admin');
define('SESSION_TTL', 3600); // 1 heure

// ─── INITIALISATION ─────────────────────────────────────────────
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type');

session_name('bouvreuils_session');
session_start();

$action = $_GET['action'] ?? $_POST['action'] ?? 'list';
$body   = json_decode(file_get_contents('php://input'), true) ?? [];

// ─── ROUTEUR ────────────────────────────────────────────────────
switch ($action) {

    case 'list':
        $articles = loadArticles();
        $publie   = array_values(array_filter($articles, fn($a) => $a['publie'] === true));
        usort($publie, fn($a, $b) => strcmp($b['date'], $a['date']));
        echo json_encode(['ok' => true, 'articles' => $publie]);
        break;

    case 'list_all':
        requireAuth();
        $articles = loadArticles();
        usort($articles, fn($a, $b) => strcmp($b['date'], $a['date']));
        echo json_encode(['ok' => true, 'articles' => $articles]);
        break;

    case 'login':
        $username = trim($body['username'] ?? '');
        $password = $body['password'] ?? '';
        $admin    = findAdmin($username);

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION[SESSION_KEY] = [
                'user'       => $username,
                'role'       => $admin['role'] ?? 'admin',
                'nom'        => $admin['nom'] ?? $username,
                'time'       => time(),
            ];
            echo json_encode([
                'ok'   => true,
                'user' => $username,
                'role' => $admin['role'] ?? 'admin',
                'nom'  => $admin['nom'] ?? $username,
            ]);
        } else {
            sleep(1); // Anti-brute force
            http_response_code(401);
            echo json_encode(['ok' => false, 'message' => 'Identifiants incorrects']);
        }
        break;

    case 'logout':
        session_destroy();
        echo json_encode(['ok' => true]);
        break;

    case 'check_auth':
        $auth = isAuthenticated();
        echo json_encode([
            'ok'            => true,
            'authenticated' => $auth,
            'user'          => $auth ? ($_SESSION[SESSION_KEY]['user'] ?? '') : null,
            'role'          => $auth ? ($_SESSION[SESSION_KEY]['role'] ?? 'admin') : null,
            'nom'           => $auth ? ($_SESSION[SESSION_KEY]['nom']  ?? '') : null,
        ]);
        break;

    // ── Gestion des comptes admin ────────────────────────────────

    case 'list_admins':
        requireAuth();
        requireRole('super-admin');
        $admins = loadAdmins();
        // Ne jamais renvoyer les hashes de mots de passe
        $safe = array_map(fn($a) => [
            'username' => $a['username'],
            'nom'      => $a['nom'] ?? '',
            'role'     => $a['role'] ?? 'admin',
        ], $admins);
        echo json_encode(['ok' => true, 'admins' => array_values($safe)]);
        break;

    case 'add_admin':
        requireAuth();
        requireRole('super-admin');

        $newUser = trim($body['username'] ?? '');
        $newPass = $body['password'] ?? '';
        $newNom  = trim($body['nom'] ?? $newUser);
        $newRole = in_array($body['role'] ?? '', ['admin', 'super-admin']) ? $body['role'] : 'admin';

        if (strlen($newUser) < 3) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => "L'identifiant doit faire au moins 3 caractères"]);
            break;
        }
        if (strlen($newPass) < 8) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => 'Le mot de passe doit faire au moins 8 caractères']);
            break;
        }
        if (!preg_match('/^[a-zA-Z0-9_\-\.]+$/', $newUser)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => "L'identifiant ne peut contenir que des lettres, chiffres, - et _"]);
            break;
        }
        if (findAdmin($newUser)) {
            http_response_code(409);
            echo json_encode(['ok' => false, 'message' => "L'identifiant « $newUser » existe déjà"]);
            break;
        }

        $admins = loadAdmins();
        $admins[] = [
            'username' => $newUser,
            'nom'      => $newNom,
            'password' => password_hash($newPass, PASSWORD_DEFAULT),
            'role'     => $newRole,
            'created'  => date('Y-m-d'),
        ];
        saveAdmins($admins);
        echo json_encode(['ok' => true, 'message' => "Compte « $newUser » créé"]);
        break;

    case 'delete_admin':
        requireAuth();
        requireRole('super-admin');

        $target = trim($body['username'] ?? '');
        $me     = $_SESSION[SESSION_KEY]['user'];

        if ($target === $me) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => 'Vous ne pouvez pas supprimer votre propre compte']);
            break;
        }

        $admins = loadAdmins();
        $before = count($admins);
        $admins = array_values(array_filter($admins, fn($a) => $a['username'] !== $target));

        if (count($admins) === $before) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'message' => 'Compte introuvable']);
            break;
        }

        // Garantir qu'il reste toujours au moins un super-admin
        $superAdmins = array_filter($admins, fn($a) => ($a['role'] ?? '') === 'super-admin');
        if (empty($superAdmins)) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => 'Impossible : il doit rester au moins un super-admin']);
            break;
        }

        saveAdmins($admins);
        echo json_encode(['ok' => true, 'message' => "Compte « $target » supprimé"]);
        break;

    case 'change_password':
        requireAuth();

        $me      = $_SESSION[SESSION_KEY]['user'];
        $current = $body['current_password'] ?? '';
        $newPass = $body['new_password'] ?? '';

        if (strlen($newPass) < 8) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => 'Le nouveau mot de passe doit faire au moins 8 caractères']);
            break;
        }

        $admin = findAdmin($me);
        if (!$admin || !password_verify($current, $admin['password'])) {
            http_response_code(401);
            echo json_encode(['ok' => false, 'message' => 'Mot de passe actuel incorrect']);
            break;
        }

        $admins = loadAdmins();
        foreach ($admins as &$a) {
            if ($a['username'] === $me) {
                $a['password'] = password_hash($newPass, PASSWORD_DEFAULT);
                break;
            }
        }
        saveAdmins($admins);
        echo json_encode(['ok' => true, 'message' => 'Mot de passe mis à jour']);
        break;

    case 'save':
        requireAuth();
        $articles = loadArticles();

        $id = trim($body['id'] ?? '');

        // Validation des champs obligatoires
        if (empty($body['titre']) || empty($body['contenu']) || empty($body['date'])) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => 'Titre, contenu et date sont obligatoires']);
            break;
        }

        // Sanitisation basique
        $article = [
            'id'        => $id ?: 'art-' . uniqid(),
            'titre'     => htmlspecialchars(strip_tags($body['titre']),   ENT_QUOTES, 'UTF-8'),
            'contenu'   => strip_tags($body['contenu'], '<br><strong><em><a><ul><li><p>'),
            'date'      => preg_replace('/[^0-9\-]/', '', $body['date']),
            'categorie' => htmlspecialchars(strip_tags($body['categorie'] ?? ''), ENT_QUOTES, 'UTF-8'),
            'tags'      => array_map(
                fn($t) => htmlspecialchars(strip_tags(trim($t)), ENT_QUOTES, 'UTF-8'),
                explode(',', $body['tags'] ?? '')
            ),
            'lien'      => filter_var($body['lien'] ?? '', FILTER_SANITIZE_URL),
            'publie'    => (bool)($body['publie'] ?? false),
        ];
        $article['tags'] = array_filter($article['tags']);

        // Mise à jour ou ajout
        $found = false;
        foreach ($articles as &$a) {
            if ($a['id'] === $article['id']) {
                $a     = $article;
                $found = true;
                break;
            }
        }
        if (!$found) {
            $articles[] = $article;
        }

        saveArticles($articles);
        echo json_encode(['ok' => true, 'message' => 'Article sauvegardé', 'article' => $article]);
        break;

    case 'delete':
        requireAuth();
        $id       = $body['id'] ?? '';
        $articles = loadArticles();
        $before   = count($articles);
        $articles = array_values(array_filter($articles, fn($a) => $a['id'] !== $id));

        if (count($articles) === $before) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'message' => 'Article introuvable']);
            break;
        }
        saveArticles($articles);
        echo json_encode(['ok' => true, 'message' => 'Article supprimé']);
        break;

    case 'toggle':
        requireAuth();
        $id       = $body['id'] ?? '';
        $articles = loadArticles();
        foreach ($articles as &$a) {
            if ($a['id'] === $id) {
                $a['publie'] = !$a['publie'];
                saveArticles($articles);
                echo json_encode(['ok' => true, 'publie' => $a['publie']]);
                exit;
            }
        }
        http_response_code(404);
        echo json_encode(['ok' => false, 'message' => 'Article introuvable']);
        break;

    // ── Annonces ─────────────────────────────────────────────────

    case 'list_annonces':
        // Public : annonces publiées uniquement
        $annonces = loadAnnonces();
        $publiees = array_values(array_filter($annonces, fn($a) => $a['publie'] === true));
        usort($publiees, fn($a, $b) => strcmp($b['date'], $a['date']));
        echo json_encode(['ok' => true, 'annonces' => $publiees]);
        break;

    case 'list_annonces_all':
        // Admin : toutes les annonces (publiées + en attente)
        requireAuth();
        $annonces = loadAnnonces();
        usort($annonces, fn($a, $b) => strcmp($b['date'], $a['date']));
        echo json_encode(['ok' => true, 'annonces' => $annonces]);
        break;

    case 'submit_annonce':
        // Public : déposer une annonce avec images optionnelles
        // Ce endpoint reçoit un multipart/form-data (pas du JSON)
        $titre       = htmlspecialchars(strip_tags(trim($_POST['titre']       ?? '')), ENT_QUOTES, 'UTF-8');
        $description = htmlspecialchars(strip_tags(trim($_POST['description'] ?? '')), ENT_QUOTES, 'UTF-8');
        $categorie   = htmlspecialchars(strip_tags(trim($_POST['categorie']   ?? '')), ENT_QUOTES, 'UTF-8');
        $nom         = htmlspecialchars(strip_tags(trim($_POST['nom']         ?? '')), ENT_QUOTES, 'UTF-8');
        $adresse     = htmlspecialchars(strip_tags(trim($_POST['adresse']     ?? '')), ENT_QUOTES, 'UTF-8');
        $prix        = htmlspecialchars(strip_tags(trim($_POST['prix']        ?? '')), ENT_QUOTES, 'UTF-8');
        $contact     = htmlspecialchars(strip_tags(trim($_POST['contact']     ?? '')), ENT_QUOTES, 'UTF-8');

        if (!$titre || !$description || !$categorie || !$nom) {
            http_response_code(400);
            echo json_encode(['ok' => false, 'message' => 'Titre, description, catégorie et nom sont obligatoires']);
            break;
        }

        // ── Traitement des images ──
        $images     = [];
        $uploadDir  = __DIR__ . '/../uploads/annonces/';
        $uploadUrl  = '../uploads/annonces/';
        $maxSize    = 4 * 1024 * 1024; // 4 Mo max par image
        $maxImages  = 4;               // 4 images max par annonce
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

        if (!empty($_FILES['images']['name'][0])) {
            $files = $_FILES['images'];
            $count = min(count($files['name']), $maxImages);

            for ($i = 0; $i < $count; $i++) {
                if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
                if ($files['size'][$i]  >  $maxSize)       continue;

                // Vérification du type MIME réel (pas juste l'extension)
                $finfo    = finfo_open(FILEINFO_MIME_TYPE);
                $mimeType = finfo_file($finfo, $files['tmp_name'][$i]);
                finfo_close($finfo);

                if (!in_array($mimeType, $allowedTypes)) continue;

                // Nom de fichier unique et sécurisé
                $ext      = match($mimeType) {
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/gif'  => 'gif',
                    'image/webp' => 'webp',
                    default      => 'jpg',
                };
                $filename = 'ann-' . uniqid() . '.' . $ext;
                $dest     = $uploadDir . $filename;

                if (move_uploaded_file($files['tmp_name'][$i], $dest)) {
                    $images[] = $uploadUrl . $filename;
                }
            }
        }

        $annonce = [
            'id'          => 'ann-' . uniqid(),
            'titre'       => $titre,
            'description' => $description,
            'categorie'   => $categorie,
            'nom'         => $nom,
            'adresse'     => $adresse,
            'prix'        => $prix,
            'contact'     => $contact,
            'images'      => $images,
            'date'        => date('Y-m-d'),
            'publie'      => false,
        ];

        $annonces   = loadAnnonces();
        $annonces[] = $annonce;
        saveAnnonces($annonces);
        echo json_encode(['ok' => true, 'message' => 'Annonce déposée, en attente de validation', 'images_recues' => count($images)]);
        break;

    case 'toggle_annonce':
        requireAuth();
        $id       = $body['id'] ?? '';
        $annonces = loadAnnonces();
        foreach ($annonces as &$a) {
            if ($a['id'] === $id) {
                $a['publie'] = !$a['publie'];
                saveAnnonces($annonces);
                echo json_encode(['ok' => true, 'publie' => $a['publie']]);
                exit;
            }
        }
        http_response_code(404);
        echo json_encode(['ok' => false, 'message' => 'Annonce introuvable']);
        break;

    case 'delete_annonce':
        requireAuth();
        $id       = $body['id'] ?? '';
        $annonces = loadAnnonces();
        $before   = count($annonces);
        $toDelete = null;
        $annonces = array_values(array_filter($annonces, function($a) use ($id, &$toDelete) {
            if ($a['id'] === $id) { $toDelete = $a; return false; }
            return true;
        }));
        if (count($annonces) === $before) {
            http_response_code(404);
            echo json_encode(['ok' => false, 'message' => 'Annonce introuvable']);
            break;
        }
        // Supprimer les images du disque
        if ($toDelete && !empty($toDelete['images'])) {
            foreach ($toDelete['images'] as $imgUrl) {
                $imgPath = __DIR__ . '/../' . ltrim(str_replace('../', '', $imgUrl), '/');
                if (file_exists($imgPath)) @unlink($imgPath);
            }
        }
        saveAnnonces($annonces);
        echo json_encode(['ok' => true, 'message' => 'Annonce supprimée']);
        break;

    default:
        http_response_code(400);
        echo json_encode(['ok' => false, 'message' => 'Action inconnue']);
}

// ─── FONCTIONS UTILITAIRES ──────────────────────────────────────

function loadArticles(): array {
    if (!file_exists(DATA_FILE)) return [];
    return json_decode(file_get_contents(DATA_FILE), true) ?? [];
}

function saveArticles(array $articles): void {
    $tmp = DATA_FILE . '.tmp';
    file_put_contents($tmp, json_encode($articles, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    rename($tmp, DATA_FILE);
}

function loadAnnonces(): array {
    if (!file_exists(ANNONCES_FILE)) return [];
    return json_decode(file_get_contents(ANNONCES_FILE), true) ?? [];
}

function saveAnnonces(array $annonces): void {
    $tmp = ANNONCES_FILE . '.tmp';
    file_put_contents($tmp, json_encode($annonces, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    rename($tmp, ANNONCES_FILE);
}

function loadAdmins(): array {
    if (!file_exists(ADMINS_FILE)) return [];
    return json_decode(file_get_contents(ADMINS_FILE), true) ?? [];
}

function saveAdmins(array $admins): void {
    $tmp = ADMINS_FILE . '.tmp';
    file_put_contents($tmp, json_encode($admins, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    rename($tmp, ADMINS_FILE);
}

function findAdmin(string $username): ?array {
    foreach (loadAdmins() as $a) {
        if ($a['username'] === $username) return $a;
    }
    return null;
}

function isAuthenticated(): bool {
    if (!isset($_SESSION[SESSION_KEY])) return false;
    if (time() - $_SESSION[SESSION_KEY]['time'] > SESSION_TTL) {
        unset($_SESSION[SESSION_KEY]);
        return false;
    }
    $_SESSION[SESSION_KEY]['time'] = time();
    return true;
}

function requireAuth(): void {
    if (!isAuthenticated()) {
        http_response_code(401);
        echo json_encode(['ok' => false, 'message' => 'Non autorisé. Veuillez vous connecter.']);
        exit;
    }
}

function requireRole(string $role): void {
    $userRole = $_SESSION[SESSION_KEY]['role'] ?? 'admin';
    if ($userRole !== $role) {
        http_response_code(403);
        echo json_encode(['ok' => false, 'message' => 'Accès réservé au super-admin']);
        exit;
    }
}
