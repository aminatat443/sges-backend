<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Referentiel des medicaments (3.7.5, table 38) - base de reference pour la prescription
 * assistee, administree par le Super Administrateur.
 */
final class ReferentielMedicament
{
    public static function lister(?string $recherche = null): array
    {
        $sql = 'SELECT * FROM referentiel_medicaments WHERE deleted_at IS NULL';
        $params = [];

        if ($recherche !== null && trim($recherche) !== '') {
            $sql .= ' AND (dci LIKE :r1 OR nom_commercial LIKE :r2 OR classe_therapeutique LIKE :r3)';
            $params = ['r1' => "%{$recherche}%", 'r2' => "%{$recherche}%", 'r3' => "%{$recherche}%"];
        }

        $stmt = Database::getConnection()->prepare($sql . ' ORDER BY dci');
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM referentiel_medicaments WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO referentiel_medicaments
                (dci, nom_commercial, classe_therapeutique, formes_disponibles, dosages_disponibles,
                 statut_generique, statut_controle, contre_indications, interactions_referencees)
             VALUES
                (:dci, :nom_commercial, :classe_therapeutique, :formes_disponibles, :dosages_disponibles,
                 :statut_generique, :statut_controle, :contre_indications, :interactions_referencees)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("referentiel_medicaments_id_seq");
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE referentiel_medicaments SET
                dci = :dci, nom_commercial = :nom_commercial, classe_therapeutique = :classe_therapeutique,
                formes_disponibles = :formes_disponibles, dosages_disponibles = :dosages_disponibles,
                statut_generique = :statut_generique, statut_controle = :statut_controle,
                contre_indications = :contre_indications, interactions_referencees = :interactions_referencees
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute($data + ['id' => $id]);
    }
}
