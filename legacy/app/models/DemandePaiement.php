<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

/**
 * Demande de paiement mobile pour l'encaissement present iel par QR (22/07/2026). Le caissier cree la
 * demande (en_attente) ; le patient scanne le QR et paie ; le systeme la marque payee et cree le ticket.
 */
final class DemandePaiement
{
    /**
     * @param array<string, mixed> $donnees
     */
    public static function creer(array $donnees): string
    {
        $code = 'PAY-' . strtoupper(bin2hex(random_bytes(8)));
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO demandes_paiement
                (code, etablissement_id, consultation_id, patient_id, caissier_id, montant, mode_paiement)
             VALUES (:code, :e, :consult, :patient, :caissier, :montant, :mode)'
        );
        $stmt->execute([
            'code' => $code,
            'e' => (int) $donnees['etablissement_id'],
            'consult' => $donnees['consultation_id'] ?? null,
            'patient' => (int) $donnees['patient_id'],
            'caissier' => (int) $donnees['caissier_id'],
            'montant' => (float) $donnees['montant'],
            'mode' => (string) $donnees['mode_paiement'],
        ]);

        return $code;
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function trouverParCode(string $code): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT d.*, p.nom AS patient_nom, p.prenom AS patient_prenom, p.numero_patient
             FROM demandes_paiement d
             INNER JOIN patients p ON p.id = d.patient_id
             WHERE d.code = :code AND d.deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute(['code' => $code]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    public static function marquerPaye(int $id, int $ticketId, string $numeroTransaction): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE demandes_paiement
             SET statut = 'paye', ticket_id = :ticket, numero_transaction = :tx, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND statut = 'en_attente'"
        );
        $stmt->execute(['ticket' => $ticketId, 'tx' => $numeroTransaction, 'id' => $id]);
    }
}
