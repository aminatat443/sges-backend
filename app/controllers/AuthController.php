<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\Database;
use App\Services\JsonResponse;
use App\Services\JwtService;

final class AuthController
{
    public function csrf(): void
    {
        $csrfToken = (string) ($_COOKIE['sges_csrf'] ?? '');
        if (!preg_match('/^[a-f0-9]{64}$/', $csrfToken)) {
            $csrfToken = bin2hex(random_bytes(32));
            $expires = time() + (int) ($_ENV['JWT_REFRESH_TTL'] ?? 604800);
            self::writeCookie('sges_csrf', $csrfToken, self::cookieOptions($expires, '/', false));
        }

        header('Cache-Control: no-store');
        JsonResponse::send(['message' => 'Jeton CSRF pret.', 'data' => ['csrf_token' => $csrfToken]]);
    }

    public function login(): void
    {
        $body = json_decode(file_get_contents('php://input') ?: '{}', true);
        $email = trim((string) ($body['email'] ?? ''));
        $password = (string) ($body['password'] ?? '');

        if ($email === '' || $password === '') {
            JsonResponse::send(['message' => 'email et password sont obligatoires.'], 422, false);
            return;
        }

        $pdo = Database::getConnection();
        $patientQuery = $pdo->prepare(
            'SELECT id, nom, prenom, email, etablissement_id, numero_patient,
                    mot_de_passe, compte_actif
             FROM patients
             WHERE email = :email
               AND (mot_de_passe IS NOT NULL OR google_id IS NOT NULL)
               AND deleted_at IS NULL
             ORDER BY id
             LIMIT 1'
        );
        $patientQuery->execute(['email' => $email]);
        $patient = $patientQuery->fetch();

        if ($patient !== false) {
            if (
                (int) $patient['compte_actif'] !== 1
                || $patient['mot_de_passe'] === null
                || !password_verify($password, (string) $patient['mot_de_passe'])
            ) {
                JsonResponse::send(['message' => 'Identifiants invalides.'], 401, false);
                return;
            }

            $now = time();
            $ttl = (int) ($_ENV['JWT_TTL'] ?? 1800);
            $accessToken = JwtService::encode([
                'sub' => (int) $patient['id'],
                'realm' => 'patient',
                'etablissement_id' => (int) $patient['etablissement_id'],
                'iat' => $now,
                'exp' => $now + $ttl,
            ]);

            $refreshTtl = (int) ($_ENV['JWT_REFRESH_TTL'] ?? 604800);
            $refreshToken = bin2hex(random_bytes(32));
            $csrfToken = bin2hex(random_bytes(32));
            $pdo->beginTransaction();
            try {
                $pdo->prepare(
                    'INSERT INTO jetons_rafraichissement_patients
                     (patient_id, jeton_hache, expire_a, user_agent, adresse_ip)
                     VALUES (:patient_id, :hash, :expire_a, :user_agent, :adresse_ip)'
                )->execute([
                    'patient_id' => (int) $patient['id'],
                    'hash' => hash('sha256', $refreshToken),
                    'expire_a' => gmdate('Y-m-d H:i:s', $now + $refreshTtl),
                    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                    'adresse_ip' => $_SERVER['REMOTE_ADDR'] ?? null,
                ]);
                $pdo->prepare(
                    'UPDATE patients
                     SET derniere_connexion = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                     WHERE id = :id'
                )->execute(['id' => (int) $patient['id']]);
                $pdo->commit();
            } finally {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
            }

            self::writeCookie('sges_access', $accessToken, self::cookieOptions($now + $ttl));
            self::writeCookie('sges_refresh', $refreshToken, self::cookieOptions($now + $refreshTtl, '/api/v1/auth'));
            self::writeCookie('sges_csrf', $csrfToken, self::cookieOptions($now + $refreshTtl, '/', false));

            JsonResponse::send([
                'message' => 'Connexion reussie.',
                'data' => [
                    'realm' => 'patient',
                    'csrf_token' => $csrfToken,
                    'patient' => [
                        'id' => (int) $patient['id'],
                        'nom' => $patient['nom'],
                        'prenom' => $patient['prenom'],
                        'email' => $patient['email'],
                        'numero_patient' => $patient['numero_patient'],
                    ],
                ],
            ]);
            return;
        }

        $stmt = $pdo->prepare(
            'SELECT u.id, u.nom, u.prenom, u.email, r.nom AS role_nom,
                    u.etablissement_id, u.mot_de_passe
             FROM utilisateurs u
             JOIN roles r ON r.id = u.role_id
             WHERE u.email = :email
               AND u.statut = \'actif\'
               AND u.deleted_at IS NULL'
        );
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch();

        if ($user === false || !password_verify($password, (string) $user['mot_de_passe'])) {
            JsonResponse::send(['message' => 'Identifiants invalides.'], 401, false);
            return;
        }

        $now = time();
        $ttl = (int) ($_ENV['JWT_TTL'] ?? 1800);
        $token = JwtService::encode([
            'sub' => (int) $user['id'],
            'realm' => 'personnel',
            'role' => $user['role_nom'],
            'etablissement_id' => (int) $user['etablissement_id'],
            'iat' => $now,
            'exp' => $now + $ttl,
        ]);

        $refreshTtl = (int) ($_ENV['JWT_REFRESH_TTL'] ?? 604800);
        $refreshToken = bin2hex(random_bytes(32));
        $refreshHash = hash('sha256', $refreshToken);
        $pdo->prepare(
            'INSERT INTO jetons_rafraichissement
             (utilisateur_id, jeton_hache, expire_a, user_agent, adresse_ip)
             VALUES (:utilisateur_id, :hash, :expire_a, :user_agent, :adresse_ip)'
        )->execute([
            'utilisateur_id' => (int) $user['id'],
            'hash' => $refreshHash,
            'expire_a' => gmdate('Y-m-d H:i:s', $now + $refreshTtl),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
            'adresse_ip' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
        self::writeCookie('sges_access', $token, self::cookieOptions($now + $ttl));
        self::writeCookie('sges_refresh', $refreshToken, self::cookieOptions($now + $refreshTtl, '/api/v1/auth'));

        $csrfToken = bin2hex(random_bytes(32));
        self::writeCookie('sges_csrf', $csrfToken, self::cookieOptions($now + $refreshTtl, '/', false));

        JsonResponse::send([
            'message' => 'Connexion reussie.',
            'data' => [
                'realm' => 'personnel',
                'csrf_token' => $csrfToken,
                'utilisateur' => [
                    'id' => (int) $user['id'],
                    'nom' => $user['nom'],
                    'prenom' => $user['prenom'],
                    'email' => $user['email'],
                    'role' => $user['role_nom'],
                    'etablissement_id' => (int) $user['etablissement_id'],
                ],
            ],
        ]);
    }

    public function refresh(): void
    {
        $body = json_decode(file_get_contents('php://input') ?: '{}', true);
        $refreshToken = (string) ($body['refresh_token'] ?? $_COOKIE['sges_refresh'] ?? '');
        if ($refreshToken === '') {
            JsonResponse::send(['message' => 'Refresh token requis.'], 401, false);
            return;
        }

        $pdo = Database::getConnection();
        $hash = hash('sha256', $refreshToken);
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                'SELECT r.id AS refresh_id, r.utilisateur_id AS account_id,
                        u.etablissement_id, role.nom AS role_nom
                 FROM jetons_rafraichissement r
                 JOIN utilisateurs u ON u.id = r.utilisateur_id
                 JOIN roles role ON role.id = u.role_id
                 WHERE r.jeton_hache = :hash
                   AND r.revoque = 0
                   AND r.expire_a > CURRENT_TIMESTAMP
                   AND u.statut = \'actif\'
                   AND u.deleted_at IS NULL
                 FOR UPDATE'
            );
            $stmt->execute(['hash' => $hash]);
            $session = $stmt->fetch();
            $realm = 'personnel';
            $refreshTable = 'jetons_rafraichissement';
            $accountColumn = 'utilisateur_id';

            if ($session === false) {
                $stmt = $pdo->prepare(
                    'SELECT r.id AS refresh_id, r.patient_id AS account_id,
                            p.etablissement_id
                     FROM jetons_rafraichissement_patients r
                     JOIN patients p ON p.id = r.patient_id
                     WHERE r.jeton_hache = :hash
                       AND r.revoque = 0
                       AND r.expire_a > CURRENT_TIMESTAMP
                       AND p.compte_actif = 1
                       AND p.deleted_at IS NULL
                     FOR UPDATE'
                );
                $stmt->execute(['hash' => $hash]);
                $session = $stmt->fetch();
                $realm = 'patient';
                $refreshTable = 'jetons_rafraichissement_patients';
                $accountColumn = 'patient_id';
            }

            if ($session === false) {
                $pdo->rollBack();
                JsonResponse::send(['message' => 'Refresh token invalide ou expire.'], 401, false);
                return;
            }

            $now = time();
            $ttl = (int) ($_ENV['JWT_TTL'] ?? 1800);
            $claims = [
                'sub' => (int) $session['account_id'],
                'realm' => $realm,
                'etablissement_id' => (int) $session['etablissement_id'],
                'iat' => $now,
                'exp' => $now + $ttl,
            ];
            if ($realm === 'personnel') {
                $claims['role'] = $session['role_nom'];
            }
            $accessToken = JwtService::encode($claims);

            $newRefreshToken = bin2hex(random_bytes(32));
            $update = $pdo->prepare(
                "UPDATE {$refreshTable}
                 SET revoque = 1, updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND revoque = 0"
            );
            $update->execute(['id' => (int) $session['refresh_id']]);
            if ($update->rowCount() !== 1) {
                $pdo->rollBack();
                JsonResponse::send(['message' => 'Refresh token deja utilise.'], 401, false);
                return;
            }

            $refreshTtl = (int) ($_ENV['JWT_REFRESH_TTL'] ?? 604800);
            $pdo->prepare(
                "INSERT INTO {$refreshTable}
                 ({$accountColumn}, jeton_hache, expire_a, user_agent, adresse_ip)
                 VALUES (:account_id, :hash, :expire_a, :user_agent, :adresse_ip)"
            )->execute([
                'account_id' => (int) $session['account_id'],
                'hash' => hash('sha256', $newRefreshToken),
                'expire_a' => gmdate('Y-m-d H:i:s', $now + $refreshTtl),
                'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
                'adresse_ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);
            $csrfToken = bin2hex(random_bytes(32));
            $pdo->commit();
        } finally {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
        }

        self::writeCookie('sges_access', $accessToken, self::cookieOptions($now + $ttl));
        self::writeCookie('sges_refresh', $newRefreshToken, self::cookieOptions($now + $refreshTtl, '/api/v1/auth'));
        self::writeCookie('sges_csrf', $csrfToken, self::cookieOptions($now + $refreshTtl, '/', false));
        JsonResponse::send(['message' => 'Jeton renouvele.', 'data' => ['csrf_token' => $csrfToken]]);
    }

    public function logout(): void
    {
        $refreshToken = (string) ($_COOKIE['sges_refresh'] ?? '');
        if ($refreshToken !== '') {
            $pdo = Database::getConnection();
            $hash = hash('sha256', $refreshToken);
            $pdo->prepare(
                'UPDATE jetons_rafraichissement
                 SET revoque = 1, updated_at = CURRENT_TIMESTAMP
                 WHERE jeton_hache = :hash AND revoque = 0'
            )->execute(['hash' => $hash]);
            $pdo->prepare(
                'UPDATE jetons_rafraichissement_patients
                 SET revoque = 1, updated_at = CURRENT_TIMESTAMP
                 WHERE jeton_hache = :hash AND revoque = 0'
            )->execute(['hash' => $hash]);
        }

        $expires = time() - 3600;
        self::writeCookie('sges_access', '', self::cookieOptions($expires));
        self::writeCookie('sges_refresh', '', self::cookieOptions($expires, '/api/v1/auth'));
        self::writeCookie('sges_csrf', '', self::cookieOptions($expires, '/', false));
        JsonResponse::send(['message' => 'Deconnexion reussie.']);
    }

    public function profile(): void
    {
        $token = $_COOKIE['sges_access'] ?? null;
        if ($token === null && isset($_SERVER['HTTP_AUTHORIZATION'])) {
            if (preg_match('/^Bearer\s+(.+)$/i', $_SERVER['HTTP_AUTHORIZATION'], $matches)) {
                $token = $matches[1];
            }
        }

        if ($token === null) {
            JsonResponse::send(['message' => 'Authentification requise.'], 401, false);
            return;
        }

        try {
            $payload = JwtService::decode($token);
        } catch (\RuntimeException $exception) {
            JsonResponse::send(['message' => $exception->getMessage()], 401, false);
            return;
        }

        if (($payload['realm'] ?? 'personnel') === 'patient') {
            $stmt = Database::getConnection()->prepare(
                'SELECT id, nom, prenom, email, numero_patient
                 FROM patients
                 WHERE id = :id
                   AND compte_actif = 1
                   AND deleted_at IS NULL'
            );
            $stmt->execute(['id' => (int) ($payload['sub'] ?? 0)]);
            $patient = $stmt->fetch();
            if ($patient === false) {
                JsonResponse::send(['message' => 'Compte patient introuvable.'], 401, false);
                return;
            }

            JsonResponse::send([
                'message' => 'Profil patient authentifie.',
                'data' => [
                    'realm' => 'patient',
                    'patient' => [
                        'id' => (int) $patient['id'],
                        'nom' => $patient['nom'],
                        'prenom' => $patient['prenom'],
                        'email' => $patient['email'],
                        'numero_patient' => $patient['numero_patient'],
                    ],
                    'permissions' => [],
                ],
            ]);
            return;
        }

        $stmt = Database::getConnection()->prepare(
            'SELECT u.id, u.nom, u.prenom, u.email, u.etablissement_id, r.id AS role_id, r.nom AS role
             FROM utilisateurs u
             JOIN roles r ON r.id = u.role_id
             WHERE u.id = :id AND u.statut = \'actif\' AND u.deleted_at IS NULL'
        );
        $stmt->execute(['id' => (int) ($payload['sub'] ?? 0)]);
        $user = $stmt->fetch();
        if ($user === false) {
            JsonResponse::send(['message' => 'Compte utilisateur introuvable.'], 401, false);
            return;
        }

        $permissionQuery = Database::getConnection()->prepare(
            'SELECT module, action
             FROM matrice_rbac
             WHERE role_id = :role_id
               AND autorise = 1
               AND deleted_at IS NULL
             ORDER BY module, action'
        );
        $permissionQuery->execute(['role_id' => (int) $user['role_id']]);
        $permissions = $permissionQuery->fetchAll();
        unset($user['role_id']);

        JsonResponse::send([
            'message' => 'Profil authentifie.',
            'data' => [
                'realm' => 'personnel',
                'utilisateur' => $user,
                'permissions' => $permissions,
            ],
        ]);
    }

    private static function cookieOptions(int $expires, string $path = '/', bool $httpOnly = true): array
    {
        $sameSite = $_ENV['COOKIE_SAMESITE'] ?? 'Lax';
        if (!in_array($sameSite, ['Lax', 'Strict', 'None'], true)) {
            throw new \RuntimeException('COOKIE_SAMESITE doit valoir Lax, Strict ou None.');
        }

        $secure = ($_ENV['APP_ENV'] ?? 'local') === 'production'
            || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        if ($sameSite === 'None' && !$secure) {
            throw new \RuntimeException('COOKIE_SAMESITE=None exige HTTPS.');
        }

        return [
            'expires' => $expires,
            'path' => $path,
            'secure' => $secure,
            'httponly' => $httpOnly,
            'samesite' => $sameSite,
        ];
    }

    private static function writeCookie(string $name, string $value, array $options): void
    {
        if (!setcookie($name, $value, $options)) {
            throw new \RuntimeException('Impossible de configurer un cookie d\'authentification.');
        }
    }
}
