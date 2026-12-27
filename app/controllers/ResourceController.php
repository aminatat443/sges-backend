<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middlewares\JwtAuthMiddleware;
use App\Services\AuthorizationService;
use App\Services\Database;
use App\Services\JsonResponse;

final class ResourceController
{
    private const SAFE_COLUMNS = [
        'etablissements' => [
            'id', 'code_etablissement', 'nom', 'type_etablissement_id', 'region',
            'departement', 'commune', 'adresse', 'telephone', 'email',
            'responsable', 'statut', 'created_at', 'updated_at',
        ],
        'utilisateurs' => [
            'id', 'etablissement_id', 'role_id', 'nom', 'prenom', 'email',
            'telephone', 'statut', 'derniere_connexion', 'created_at', 'updated_at',
        ],
        'patients' => [
            'id', 'etablissement_id', 'numero_patient', 'nom', 'prenom',
            'date_naissance', 'sexe', 'adresse', 'telephone', 'email', 'statut',
            'created_at', 'updated_at',
        ],
    ];

    private const WRITABLE_COLUMNS = [
        'etablissements' => [
            'code_etablissement', 'nom', 'type_etablissement_id', 'region',
            'departement', 'commune', 'adresse', 'telephone', 'email',
            'responsable', 'statut',
        ],
        'utilisateurs' => [
            'etablissement_id', 'role_id', 'nom', 'prenom', 'email', 'telephone',
            'mot_de_passe', 'statut',
        ],
        'patients' => [
            'etablissement_id', 'numero_patient', 'nom', 'prenom', 'date_naissance',
            'sexe', 'adresse', 'telephone', 'email', 'statut',
        ],
    ];

    private const TABLES = [
        'etablissements',
        'utilisateurs',
        'patients',
    ];

    public function index(string $resource): void
    {
        $payload = JwtAuthMiddleware::payload();
        if ($payload === null) {
            return;
        }

        $table = $this->table($resource);
        if ($table === null) {
            JsonResponse::send(['message' => 'Ressource introuvable.'], 404, false);
            return;
        }

        $pdo = Database::getConnection();
        if (!$this->authorized($pdo, $payload, $resource, 'view')) {
            return;
        }

        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $limit = filter_var($_GET['limit'] ?? 25, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
        if ($page === false || $limit === false) {
            JsonResponse::send(['message' => 'Parametres de pagination invalides.'], 422, false);
            return;
        }

        $params = [];
        $where = [];
        if ($this->hasColumn($pdo, $table, 'deleted_at')) {
            $where[] = 'deleted_at IS NULL';
        }
        $this->appendEstablishmentScope($pdo, $resource, $table, $payload, $where, $params);

        $from = ' FROM "' . $table . '"';
        $whereSql = '';
        if ($where !== []) {
            $whereSql = ' WHERE ' . implode(' AND ', $where);
        }
        $count = $pdo->prepare('SELECT COUNT(*)' . $from . $whereSql);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $stmt = $pdo->prepare(
            'SELECT ' . $this->selectColumns($table) . $from . $whereSql
            . ' ORDER BY id DESC LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $name => $value) {
            $stmt->bindValue(':' . $name, $value, \PDO::PARAM_INT);
        }
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($page - 1) * $limit, \PDO::PARAM_INT);
        $stmt->execute();
        JsonResponse::send([
            'message' => 'Liste chargee.',
            'data' => $stmt->fetchAll(),
            'meta' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => (int) ceil($total / $limit),
            ],
        ]);
    }

    public function show(string $resource, string $id): void
    {
        $payload = JwtAuthMiddleware::payload();
        if ($payload === null) {
            return;
        }

        $table = $this->table($resource);
        if ($table === null || !ctype_digit($id)) {
            JsonResponse::send(['message' => 'Ressource introuvable.'], 404, false);
            return;
        }

        $pdo = Database::getConnection();
        if (!$this->authorized($pdo, $payload, $resource, 'view')) {
            return;
        }

        $params = ['id' => (int) $id];
        $sql = 'SELECT ' . $this->selectColumns($table) . ' FROM "' . $table . '" WHERE id = :id';
        if ($this->hasColumn($pdo, $table, 'deleted_at')) {
            $sql .= ' AND deleted_at IS NULL';
        }
        $where = [];
        $this->appendEstablishmentScope($pdo, $resource, $table, $payload, $where, $params);
        if ($where !== []) {
            $sql .= ' AND ' . implode(' AND ', $where);
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        if ($row === false) {
            JsonResponse::send(['message' => 'Enregistrement introuvable.'], 404, false);
            return;
        }
        JsonResponse::send(['message' => 'Enregistrement charge.', 'data' => $row]);
    }

    public function create(string $resource): void
    {
        $payload = JwtAuthMiddleware::payload();
        if ($payload === null) {
            return;
        }
        $this->write($resource, null, $payload);
    }

    public function update(string $resource, string $id): void
    {
        $payload = JwtAuthMiddleware::payload();
        if ($payload === null) {
            return;
        }
        $this->write($resource, $id, $payload);
    }

    public function delete(string $resource, string $id): void
    {
        $payload = JwtAuthMiddleware::payload();
        if ($payload === null) {
            return;
        }
        $table = $this->table($resource);
        if ($table === null || !ctype_digit($id)) {
            JsonResponse::send(['message' => 'Ressource introuvable.'], 404, false);
            return;
        }

        $pdo = Database::getConnection();
        if (!$this->authorized($pdo, $payload, $resource, 'delete')) {
            return;
        }

        $columns = $this->columns($pdo, $table);
        if (!in_array('deleted_at', $columns, true)) {
            JsonResponse::send(['message' => 'Cette ressource ne prend pas en charge la suppression logique.'], 409, false);
            return;
        }

        $params = ['id' => (int) $id];
        $where = [];
        $this->appendEstablishmentScope($pdo, $resource, $table, $payload, $where, $params);
        $sql = 'UPDATE "' . $table . '" SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL';
        if ($where !== []) {
            $sql .= ' AND ' . implode(' AND ', $where);
        }
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        if ($stmt->rowCount() === 0) {
            JsonResponse::send(['message' => 'Enregistrement introuvable.'], 404, false);
            return;
        }
        JsonResponse::send(['message' => 'Suppression logique effectuee.']);
    }

    private function write(string $resource, ?string $id, array $payload): void
    {
        $table = $this->table($resource);
        if ($table === null) {
            JsonResponse::send(['message' => 'Ressource introuvable.'], 404, false);
            return;
        }
        if ($id !== null && !ctype_digit($id)) {
            JsonResponse::send(['message' => 'Identifiant invalide.'], 422, false);
            return;
        }

        $body = json_decode(file_get_contents('php://input') ?: '{}', true);
        if (!is_array($body)) {
            JsonResponse::send(['message' => 'Corps JSON invalide.'], 422, false);
            return;
        }

        $pdo = Database::getConnection();
        if (!$this->authorized($pdo, $payload, $resource, $id === null ? 'create' : 'update')) {
            return;
        }

        $allowed = array_diff(
            $this->columns($pdo, $table),
            ['id', 'created_at', 'updated_at', 'deleted_at']
        );
        if (isset(self::WRITABLE_COLUMNS[$table])) {
            $allowed = array_intersect($allowed, self::WRITABLE_COLUMNS[$table]);
        }
        $values = array_intersect_key($body, array_flip($allowed));
        if ($values === []) {
            JsonResponse::send(['message' => 'Aucune donnee modifiable fournie.'], 422, false);
            return;
        }

        if ($table === 'utilisateurs') {
            if (isset($values['email']) && filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
                JsonResponse::send(['message' => 'Adresse e-mail invalide.'], 422, false);
                return;
            }
            if (isset($values['mot_de_passe'])
                && (!is_string($values['mot_de_passe']) || strlen($values['mot_de_passe']) < 8)) {
                JsonResponse::send(['message' => 'Le mot de passe doit contenir au moins 8 caracteres.'], 422, false);
                return;
            }
            if ($id === null) {
                foreach (['nom', 'prenom', 'email', 'role_id', 'mot_de_passe'] as $requiredField) {
                    if (!isset($values[$requiredField]) || $values[$requiredField] === '') {
                        JsonResponse::send(['message' => "Le champ {$requiredField} est obligatoire."], 422, false);
                        return;
                    }
                }
            }
        }

        $role = (string) ($payload['role'] ?? '');
        if ($table === 'utilisateurs' && $id === null && !$this->isRestrictedRole($role)
            && (!isset($values['etablissement_id']) || (int) $values['etablissement_id'] < 1)) {
            JsonResponse::send(['message' => 'Le champ etablissement_id est obligatoire.'], 422, false);
            return;
        }
        if ($table === 'utilisateurs' && isset($values['role_id'])) {
            if (!ctype_digit((string) $values['role_id'])
                || !AuthorizationService::canAssignRole($pdo, $role, (int) $values['role_id'])) {
                JsonResponse::send(['message' => 'Attribution de ce role non autorisee.'], 403, false);
                return;
            }
        }
        if ($id !== null && $this->hasColumn($pdo, $table, 'etablissement_id') && $this->isRestrictedRole($role)) {
            if (isset($values['etablissement_id'])
                && (int) $values['etablissement_id'] !== (int) ($payload['etablissement_id'] ?? 0)) {
                JsonResponse::send(['message' => 'Changement d\'etablissement non autorise.'], 403, false);
                return;
            }
            unset($values['etablissement_id']);
        }
        if ($values === []) {
            JsonResponse::send(['message' => 'Aucune donnee modifiable autorisee.'], 422, false);
            return;
        }
        if ($table === 'utilisateurs' && isset($values['mot_de_passe'])) {
            $values['mot_de_passe'] = password_hash((string) $values['mot_de_passe'], PASSWORD_DEFAULT);
        }

        $params = [];
        if ($id === null) {
            if ($this->hasColumn($pdo, $table, 'etablissement_id') && $this->isRestrictedRole($role)) {
                $etablissementId = (int) ($payload['etablissement_id'] ?? 0);
                if ($etablissementId < 1) {
                    JsonResponse::send(['message' => 'Etablissement du compte manquant.'], 403, false);
                    return;
                }
                $values['etablissement_id'] = $etablissementId;
            }
            if ($table === 'patients' && $role === 'medecin') {
                $values['medecin_referent_id'] = (int) ($payload['sub'] ?? 0);
            }
            $names = array_keys($values);
            $sql = 'INSERT INTO "' . $table . '" ("' . implode('", "', $names) . '") VALUES (:'
                . implode(', :', $names) . ') RETURNING *';
        } else {
            $assignments = array_map(
                static fn(string $name): string => '"' . $name . '" = :' . $name,
                array_keys($values)
            );
            $sql = 'UPDATE "' . $table . '" SET ' . implode(', ', $assignments)
                . ', updated_at = CURRENT_TIMESTAMP WHERE id = :id';
            if (in_array('deleted_at', $this->columns($pdo, $table), true)) {
                $sql .= ' AND deleted_at IS NULL';
            }
            $values['id'] = (int) $id;
            $where = [];
            $this->appendEstablishmentScope($pdo, $resource, $table, $payload, $where, $params);
            if ($where !== []) {
                $sql .= ' AND ' . implode(' AND ', $where);
            }
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($values + $params);
        if ($id !== null && $stmt->rowCount() === 0) {
            JsonResponse::send(['message' => 'Enregistrement introuvable.'], 404, false);
            return;
        }
        if ($id !== null) {
            JsonResponse::send(['message' => 'Modification reussie.']);
            return;
        }

        $row = $stmt->fetch();
        if ($row === false) {
            JsonResponse::send(['message' => 'Impossible de confirmer la creation.'], 500, false);
            return;
        }
        if (isset(self::SAFE_COLUMNS[$table])) {
            $row = array_intersect_key($row, array_flip(self::SAFE_COLUMNS[$table]));
        }
        JsonResponse::send([
            'message' => 'Creation reussie.',
            'data' => $row,
        ], 201);
    }

    private function table(string $resource): ?string
    {
        return self::TABLES[$resource] ?? (in_array($resource, self::TABLES, true) ? $resource : null);
    }

    private function columns(\PDO $pdo, string $table): array
    {
        $stmt = $pdo->prepare("
            SELECT column_name
            FROM information_schema.columns
            WHERE table_schema = 'public' AND table_name = :table
            ORDER BY ordinal_position
        ");
        $stmt->execute(['table' => $table]);
        return $stmt->fetchAll(\PDO::FETCH_COLUMN);
    }

    private function hasColumn(\PDO $pdo, string $table, string $column): bool
    {
        return in_array($column, $this->columns($pdo, $table), true);
    }

    private function authorized(\PDO $pdo, array $payload, string $resource, string $action): bool
    {
        $role = (string) ($payload['role'] ?? '');
        if ($role !== '' && AuthorizationService::allows($pdo, $role, $resource, $action)) {
            return true;
        }

        JsonResponse::send(['message' => 'Permission insuffisante.'], 403, false);
        return false;
    }

    private function selectColumns(string $table): string
    {
        $columns = self::SAFE_COLUMNS[$table] ?? null;
        return $columns === null
            ? '*'
            : implode(', ', array_map(static fn(string $column): string => '"' . $column . '"', $columns));
    }

    private function appendEstablishmentScope(
        \PDO $pdo,
        string $resource,
        string $table,
        array $payload,
        array &$where,
        array &$params
    ): void {
        if (!$this->isRestrictedRole((string) ($payload['role'] ?? ''))) {
            return;
        }

        if ($resource === 'etablissements') {
            $where[] = 'id = :etablissement_id';
            $params['etablissement_id'] = (int) ($payload['etablissement_id'] ?? 0);
            return;
        }

        if ($resource === 'patients' && ($payload['role'] ?? '') === 'medecin') {
            $where[] = '(
                medecin_referent_id = :medecin_referent_id
                OR id IN (
                    SELECT patient_id FROM consultations
                    WHERE professionnel_id = :professionnel_id
                      AND etablissement_id = :consultation_etablissement_id
                      AND deleted_at IS NULL
                )
            )';
            $params['medecin_referent_id'] = (int) ($payload['sub'] ?? 0);
            $params['professionnel_id'] = (int) ($payload['sub'] ?? 0);
            $params['consultation_etablissement_id'] = (int) ($payload['etablissement_id'] ?? 0);
        }

        if ($this->hasColumn($pdo, $table, 'etablissement_id')) {
            $where[] = 'etablissement_id = :etablissement_id';
            $params['etablissement_id'] = (int) ($payload['etablissement_id'] ?? 0);
        }
    }

    private function isRestrictedRole(string $role): bool
    {
        return !in_array($role, ['super_administrateur', 'administrateur', 'super_administrator'], true);
    }
}
