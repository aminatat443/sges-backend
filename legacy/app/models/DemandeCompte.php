<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;
use PDO;

/**
 * Demande de modification des informations de compte (#11). L'utilisateur soumet, l'administrateur
 * traite. Champs modifiables proposes a la demande (l'admin applique ensuite via la fiche utilisateur).
 */
final class DemandeCompte
{
    public const CHAMPS = [
        'nom' => 'Nom',
        'prenom' => 'Prenom',
        'email' => 'Adresse e-mail',
        'telephone' => 'Telephone',
        'autre' => 'Autre (preciser dans le motif)',
    ];

    public const STATUTS = [
        'en_attente' => 'En attente',
        'traitee' => 'Traitee',
        'refusee' => 'Refusee',
    ];

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO demandes_compte (utilisateur_id, etablissement_id, champ, valeur_actuelle, valeur_souhaitee, motif)
             VALUES (:utilisateur_id, :etablissement_id, :champ, :valeur_actuelle, :valeur_souhaitee, :motif)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("demandes_compte_id_seq");
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT d.*, u.nom AS demandeur_nom, u.prenom AS demandeur_prenom, u.email AS demandeur_email
             FROM demandes_compte d
             INNER JOIN utilisateurs u ON u.id = d.utilisateur_id
             WHERE d.id = :id AND d.deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resultat === false ? null : $resultat;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listerPourUtilisateur(int $utilisateurId): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM demandes_compte WHERE utilisateur_id = :u AND deleted_at IS NULL ORDER BY created_at DESC'
        );
        $stmt->execute(['u' => $utilisateurId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Demandes d'un etablissement (vue administrateur), les en attente d'abord.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function listerPourEtablissement(int $etablissementId, ?string $statut = null): array
    {
        $conditions = ['d.deleted_at IS NULL', 'd.etablissement_id = :e'];
        $params = ['e' => $etablissementId];
        if ($statut !== null && isset(self::STATUTS[$statut])) {
            $conditions[] = 'd.statut = :s';
            $params['s'] = $statut;
        }

        $stmt = Database::getConnection()->prepare(
            'SELECT d.*, u.nom AS demandeur_nom, u.prenom AS demandeur_prenom, u.email AS demandeur_email
             FROM demandes_compte d
             INNER JOIN utilisateurs u ON u.id = d.utilisateur_id
             WHERE ' . implode(' AND ', $conditions) . "
             ORDER BY (d.statut = 'en_attente') DESC, d.created_at DESC"
        );
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function compterEnAttente(int $etablissementId): int
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT COUNT(*) FROM demandes_compte WHERE etablissement_id = :e AND statut = 'en_attente' AND deleted_at IS NULL"
        );
        $stmt->execute(['e' => $etablissementId]);

        return (int) $stmt->fetchColumn();
    }

    public static function traiter(int $id, string $statut, int $traitePar, ?string $reponse): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE demandes_compte SET statut = :s, traite_par = :t, traite_le = CURRENT_TIMESTAMP, reponse_admin = :r
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['s' => $statut, 't' => $traitePar, 'r' => $reponse, 'id' => $id]);
    }
}
