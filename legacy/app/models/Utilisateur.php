<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;
use PDO;

final class Utilisateur
{
    private const SORTABLE_COLUMNS = [
        'nom' => 'u.nom',
        'role' => 'r.nom',
        'etablissement' => 'e.nom',
        'derniere_connexion' => 'u.derniere_connexion',
        'date_creation' => 'u.created_at',
    ];

    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT u.*, r.nom AS role_nom
             FROM utilisateurs u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.email = :email AND u.deleted_at IS NULL'
        );
        $stmt->execute(['email' => $email]);
        $result = $stmt->fetch();

        return $result === false ? null : $result;
    }

    public static function findByEmailAutre(string $email, int $excludeId): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT id FROM utilisateurs WHERE email = :email AND id != :id AND deleted_at IS NULL'
        );
        $stmt->execute(['email' => $email, 'id' => $excludeId]);
        $result = $stmt->fetch();

        return $result === false ? null : $result;
    }

    public static function paginate(
        int $page,
        int $perPage,
        array $filtres,
        ?string $search,
        string $sort,
        string $direction,
        ?int $etablissementId
    ): array {
        $pdo = Database::getConnection();
        $conditions = ['u.deleted_at IS NULL'];
        $params = [];

        if ($etablissementId !== null) {
            $conditions[] = 'u.etablissement_id = :etablissement_scope';
            $params['etablissement_scope'] = $etablissementId;
        }

        if ($search !== null && trim($search) !== '') {
            $colonnes = ['nom', 'prenom', 'email', 'telephone'];
            $recherches = [];
            foreach ($colonnes as $i => $colonne) {
                $recherches[] = "u.{$colonne} LIKE :recherche{$i}";
                $params["recherche{$i}"] = '%' . $search . '%';
            }
            $conditions[] = '(' . implode(' OR ', $recherches) . ')';
        }

        if (!empty($filtres['role_id'])) {
            $conditions[] = 'u.role_id = :role_id';
            $params['role_id'] = $filtres['role_id'];
        }

        if (!empty($filtres['etablissement_id'])) {
            $conditions[] = 'u.etablissement_id = :filtre_etablissement_id';
            $params['filtre_etablissement_id'] = $filtres['etablissement_id'];
        }

        if (!empty($filtres['statut'])) {
            $conditions[] = 'u.statut = :statut';
            $params['statut'] = $filtres['statut'];
        }

        $where = implode(' AND ', $conditions);
        $orderColumn = self::SORTABLE_COLUMNS[$sort] ?? 'u.nom';
        $orderDirection = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        $baseSql = 'FROM utilisateurs u
             INNER JOIN roles r ON r.id = u.role_id
             INNER JOIN etablissements e ON e.id = u.etablissement_id
             WHERE ' . $where;

        $countStmt = $pdo->prepare('SELECT COUNT(*) ' . $baseSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $pdo->prepare(
            "SELECT u.*, r.nom AS role_nom, e.nom AS etablissement_nom {$baseSql}
             ORDER BY {$orderColumn} {$orderDirection}
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE utilisateurs SET
                nom = :nom,
                prenom = :prenom,
                email = :email,
                telephone = :telephone,
                role_id = :role_id,
                etablissement_id = :etablissement_id
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute($data + ['id' => $id]);
    }

    public static function updateStatut(int $id, string $statut, ?string $motif): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE utilisateurs SET statut = :statut, motif_statut = :motif WHERE id = :id'
        );
        $stmt->execute(['statut' => $statut, 'motif' => $motif, 'id' => $id]);
    }

    public static function softDelete(int $id, string $motif): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE utilisateurs SET statut = 'desactive', motif_statut = :motif, deleted_at = CURRENT_TIMESTAMP WHERE id = :id"
        );
        $stmt->execute(['motif' => $motif, 'id' => $id]);
    }

    public static function findById(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT u.*, r.nom AS role_nom
             FROM utilisateurs u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.id = :id AND u.deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();

        return $result === false ? null : $result;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO utilisateurs
                (etablissement_id, role_id, nom, prenom, email, telephone, mot_de_passe, statut)
             VALUES
                (:etablissement_id, :role_id, :nom, :prenom, :email, :telephone, :mot_de_passe, :statut)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("utilisateurs_id_seq");
    }

    public static function updateDerniereConnexion(int $id): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE utilisateurs SET derniere_connexion = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
    }

    public static function updateMotDePasse(int $id, string $motDePasseHache): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE utilisateurs SET mot_de_passe = :mot_de_passe WHERE id = :id'
        );
        $stmt->execute(['mot_de_passe' => $motDePasseHache, 'id' => $id]);
    }

    /**
     * Liste les utilisateurs actifs d'un etablissement dont le role figure parmi ceux fournis
     * (ex. professionnels autorises a administrer un vaccin, pour peupler un select).
     */
    public static function listerParEtablissementEtRoles(int $etablissementId, array $roles): array
    {
        $marqueurs = implode(',', array_fill(0, count($roles), '?'));
        $stmt = Database::getConnection()->prepare(
            "SELECT u.id, u.nom, u.prenom, r.nom AS role_nom
             FROM utilisateurs u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.etablissement_id = ? AND u.statut = 'actif' AND u.deleted_at IS NULL
               AND r.nom IN ({$marqueurs})
             ORDER BY u.nom, u.prenom"
        );
        $stmt->execute([$etablissementId, ...$roles]);

        return $stmt->fetchAll();
    }

    /**
     * Soignants actifs d'un ou plusieurs services (pivot utilisateur_services) ayant l'un des roles
     * donnes. Sert a l'infirmier chef pour n'affecter des soins qu'aux infirmiers de SON service.
     *
     * @param array<int> $serviceIds
     * @param array<string> $roles
     * @return array<int, array<string, mixed>>
     */
    public static function listerParServicesEtRoles(int $etablissementId, array $serviceIds, array $roles): array
    {
        $serviceIds = array_values(array_unique(array_filter(array_map('intval', $serviceIds))));
        if ($serviceIds === [] || $roles === []) {
            return [];
        }
        $marqueursRoles = implode(',', array_fill(0, count($roles), '?'));
        $marqueursServices = implode(',', array_fill(0, count($serviceIds), '?'));
        $stmt = Database::getConnection()->prepare(
            "SELECT DISTINCT u.id, u.nom, u.prenom, r.nom AS role_nom
             FROM utilisateurs u
             INNER JOIN roles r ON r.id = u.role_id
             INNER JOIN utilisateur_services us ON us.utilisateur_id = u.id
             WHERE u.etablissement_id = ? AND u.statut = 'actif' AND u.deleted_at IS NULL
               AND r.nom IN ({$marqueursRoles}) AND us.service_id IN ({$marqueursServices})
             ORDER BY u.nom, u.prenom"
        );
        $stmt->execute([$etablissementId, ...$roles, ...$serviceIds]);

        return $stmt->fetchAll();
    }

    public static function update2fa(int $id, ?string $secretChiffre, bool $active): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE utilisateurs SET secret_2fa = :secret, deux_fa_active = :active WHERE id = :id'
        );
        $stmt->execute([
            'secret' => $secretChiffre,
            'active' => $active ? 1 : 0,
            'id' => $id,
        ]);
    }

    /**
     * IDs des services auxquels l'utilisateur est rattache (0 a N, table pivot utilisateur_services).
     * Un rattachement multiple permet a un infirmier/secretaire de couvrir plusieurs services.
     */
    public static function servicesIds(int $utilisateurId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT service_id FROM utilisateur_services WHERE utilisateur_id = :id ORDER BY service_id'
        );
        $stmt->execute(['id' => $utilisateurId]);

        return array_map('intval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * Remplace l'ensemble des services d'un utilisateur (rattachements multiples).
     */
    public static function syncServices(int $utilisateurId, array $serviceIds): void
    {
        $pdo = Database::getConnection();
        $pdo->prepare('DELETE FROM utilisateur_services WHERE utilisateur_id = :id')->execute(['id' => $utilisateurId]);

        $serviceIds = array_values(array_unique(array_filter(array_map('intval', $serviceIds))));
        if ($serviceIds === []) {
            return;
        }

        $stmt = $pdo->prepare('INSERT INTO utilisateur_services (utilisateur_id, service_id) VALUES (:u, :s)');
        foreach ($serviceIds as $serviceId) {
            $stmt->execute(['u' => $utilisateurId, 's' => $serviceId]);
        }
    }
}
