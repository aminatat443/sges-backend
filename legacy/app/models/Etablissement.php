<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;
use PDO;

final class Etablissement
{
    private const SORTABLE_COLUMNS = [
        'nom' => 'e.nom',
        'date_creation' => 'e.created_at',
        'region' => 'e.region',
        'type' => 't.libelle',
        'patients' => 'e.nom',
        'utilisateurs' => 'e.nom',
    ];

    private const FILTERABLE_COLUMNS = ['type_etablissement_id', 'region', 'departement', 'commune', 'statut'];

    public static function paginate(
        int $page,
        int $perPage,
        array $filters,
        ?string $search,
        string $sort,
        string $direction
    ): array {
        $pdo = Database::getConnection();

        $conditions = ['e.deleted_at IS NULL'];
        $params = [];

        if ($search !== null && trim($search) !== '') {
            $searchColumns = ['nom', 'code_etablissement', 'telephone', 'email', 'responsable', 'region', 'commune'];
            $searchConditions = [];

            foreach ($searchColumns as $index => $column) {
                $placeholder = "search{$index}";
                $searchConditions[] = "e.{$column} LIKE :{$placeholder}";
                $params[$placeholder] = '%' . $search . '%';
            }

            $conditions[] = '(' . implode(' OR ', $searchConditions) . ')';
        }

        foreach (self::FILTERABLE_COLUMNS as $field) {
            if (!empty($filters[$field])) {
                $conditions[] = "e.{$field} = :{$field}";
                $params[$field] = $filters[$field];
            }
        }

        $where = implode(' AND ', $conditions);
        $orderColumn = self::SORTABLE_COLUMNS[$sort] ?? 'e.nom';
        $orderDirection = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        $countStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM etablissements e INNER JOIN types_etablissement t ON t.id = e.type_etablissement_id WHERE {$where}"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);

        $stmt = $pdo->prepare(
            "SELECT e.*, t.libelle AS type_libelle
             FROM etablissements e
             INNER JOIN types_etablissement t ON t.id = e.type_etablissement_id
             WHERE {$where}
             ORDER BY {$orderColumn} {$orderDirection}
             LIMIT :limit OFFSET :offset"
        );

        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data' => $stmt->fetchAll(),
            'total' => $total,
        ];
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT e.*, t.libelle AS type_libelle
             FROM etablissements e
             INNER JOIN types_etablissement t ON t.id = e.type_etablissement_id
             WHERE e.id = :id AND e.deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();

        return $result === false ? null : $result;
    }

    public static function findByCode(string $code, ?int $excludeId = null): ?array
    {
        $sql = 'SELECT id FROM etablissements WHERE code_etablissement = :code AND deleted_at IS NULL';
        $params = ['code' => $code];

        if ($excludeId !== null) {
            $sql .= ' AND id != :excludeId';
            $params['excludeId'] = $excludeId;
        }

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($params);
        $result = $stmt->fetch();

        return $result === false ? null : $result;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO etablissements
                (code_etablissement, nom, type_etablissement_id, region, departement, commune, adresse, telephone, email, responsable, statut)
             VALUES
                (:code_etablissement, :nom, :type_etablissement_id, :region, :departement, :commune, :adresse, :telephone, :email, :responsable, :statut)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("etablissements_id_seq");
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE etablissements SET
                code_etablissement = :code_etablissement,
                nom = :nom,
                type_etablissement_id = :type_etablissement_id,
                region = :region,
                departement = :departement,
                commune = :commune,
                adresse = :adresse,
                telephone = :telephone,
                email = :email,
                responsable = :responsable
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute($data + ['id' => $id]);
    }

    public static function updateStatut(int $id, string $statut): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE etablissements SET statut = :statut WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['statut' => $statut, 'id' => $id]);
    }

    public static function types(): array
    {
        return Database::getConnection()
            ->query('SELECT id, libelle FROM types_etablissement WHERE deleted_at IS NULL ORDER BY libelle ASC')
            ->fetchAll();
    }

    public static function distinctValues(string $column): array
    {
        if (!in_array($column, ['region', 'departement', 'commune'], true)) {
            throw new \InvalidArgumentException('Colonne non autorisee pour une liste de valeurs distinctes.');
        }

        $stmt = Database::getConnection()->query(
            "SELECT DISTINCT {$column} FROM etablissements WHERE deleted_at IS NULL ORDER BY {$column} ASC"
        );

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function listerActifs(): array
    {
        return Database::getConnection()
            ->query("SELECT id, nom FROM etablissements WHERE deleted_at IS NULL AND statut = 'actif' ORDER BY nom ASC")
            ->fetchAll();
    }

    /**
     * Etablissements actifs autres que celui donne, pour peupler le select "etablissement
     * destinataire" d'un transfert (3.4.15).
     */
    public static function listerAutresQue(int $excludeId): array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT id, nom FROM etablissements WHERE deleted_at IS NULL AND statut = 'actif' AND id != :exclude_id ORDER BY nom ASC"
        );
        $stmt->execute(['exclude_id' => $excludeId]);

        return $stmt->fetchAll();
    }
}
