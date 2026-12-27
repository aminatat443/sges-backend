<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;
use PDO;

final class ListeAttente
{
    public static function paginate(int $page, int $perPage, array $filtres, int $etablissementId, ?int $professionnelRessourceId = null): array
    {
        $pdo = Database::getConnection();
        $conditions = ['l.deleted_at IS NULL', 'l.etablissement_id = :etablissement_id'];
        $params = ['etablissement_id' => $etablissementId];

        // Cantonnement praticien : ne montrer que les inscriptions qui lui sont adressees.
        if ($professionnelRessourceId !== null) {
            $conditions[] = 'l.professionnel_ressource_id = :scope_pro';
            $params['scope_pro'] = $professionnelRessourceId;
        }

        if (!empty($filtres['statut'])) {
            $conditions[] = 'l.statut = :statut';
            $params['statut'] = $filtres['statut'];
        }

        if (!empty($filtres['priorite'])) {
            $conditions[] = 'l.priorite = :priorite';
            $params['priorite'] = $filtres['priorite'];
        }

        if (!empty($filtres['professionnel_ressource_id'])) {
            $conditions[] = 'l.professionnel_ressource_id = :professionnel_id';
            $params['professionnel_id'] = $filtres['professionnel_ressource_id'];
        }

        $where = implode(' AND ', $conditions);
        $baseSql = 'FROM liste_attente l
             INNER JOIN patients p ON p.id = l.patient_id
             LEFT JOIN ressources_planifiables rp ON rp.id = l.professionnel_ressource_id
             WHERE ' . $where;

        $countStmt = $pdo->prepare('SELECT COUNT(*) ' . $baseSql);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $pdo->prepare(
            "SELECT l.*, p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient,
                    rp.nom AS professionnel_nom
             {$baseSql}
             ORDER BY (l.priorite = 'urgente') DESC, l.date_inscription ASC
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

    public static function listerPourPatient(int $patientId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT l.*, rp.nom AS professionnel_nom
             FROM liste_attente l
             LEFT JOIN ressources_planifiables rp ON rp.id = l.professionnel_ressource_id
             WHERE l.patient_id = :patient_id AND l.deleted_at IS NULL
             ORDER BY l.date_inscription DESC'
        );
        $stmt->execute(['patient_id' => $patientId]);

        return $stmt->fetchAll();
    }

    public static function existeInscriptionActive(int $patientId, ?int $professionnelRessourceId): bool
    {
        $sql = 'SELECT COUNT(*) FROM liste_attente
                WHERE patient_id = :patient_id AND deleted_at IS NULL AND statut IN (\'en_attente\', \'propose\')
                  AND professionnel_ressource_id ' . ($professionnelRessourceId === null ? 'IS NULL' : '= :professionnel_id');
        $params = ['patient_id' => $patientId];

        if ($professionnelRessourceId !== null) {
            $params['professionnel_id'] = $professionnelRessourceId;
        }

        $stmt = Database::getConnection()->prepare($sql);
        $stmt->execute($params);

        return ((int) $stmt->fetchColumn()) > 0;
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT l.*, p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient,
                    rp.nom AS professionnel_nom
             FROM liste_attente l
             INNER JOIN patients p ON p.id = l.patient_id
             LEFT JOIN ressources_planifiables rp ON rp.id = l.professionnel_ressource_id
             WHERE l.id = :id AND l.deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO liste_attente
                (patient_id, etablissement_id, professionnel_ressource_id, specialite, priorite, date_inscription, statut)
             VALUES
                (:patient_id, :etablissement_id, :professionnel_ressource_id, :specialite, :priorite, :date_inscription, :statut)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("liste_attente_id_seq");
    }

    public static function updateStatut(int $id, string $statut): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE liste_attente SET statut = :statut WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['statut' => $statut, 'id' => $id]);
    }
}
