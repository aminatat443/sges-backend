<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

/**
 * Verrou de la chaine de commandement clinique (module demo CHU Novacare, 16/07/2026).
 *
 * Principe : les acteurs d'execution (Infirmier en Chef qui affecte un soin / attribue un lit,
 * Infirmier de salle qui valide l'acte, Interne/Sage-femme qui saisit) font AVANCER le dossier
 * localement (statut soins_executes) mais NE PEUVENT PAS transmettre a l'Etat.
 *
 * Seul le decideur habilite CLOTURE, SIGNE et DECLENCHE l'envoi vers le DPU national :
 *   - Consultation  -> Medecin du Service / Specialiste (role medecin_specialiste) ou Chirurgien ;
 *   - Planning bloc  -> Chirurgien / Chef de Service (role chirurgien).
 * Apres signature, la ressource est verrouillee en lecture seule (voir estVerrouille()).
 *
 * Cette classe est un COMPLEMENT a inclure dans le traitement de formulaires existant : elle ne
 * remplace aucun controleur, elle expose des methodes appelees au bon moment du workflow.
 */
final class FannValidationManager
{
    /** Types de ressource portant un statut_validation. */
    public const TYPES = ['consultation', 'planning_operatoire'];

    /** Roles autorises a viser/signer selon le type de ressource (chaine de commandement). */
    private const ROLES_VISA = [
        'consultation' => ['medecin_specialiste', 'chirurgien'],
        'planning_operatoire' => ['chirurgien'],
    ];

    private const STATUTS_VERROUILLES = ['valide_par_specialiste', 'valide_par_chirurgien'];

    public function __construct(private ?DpuServiceClient $dpu = null)
    {
        $this->dpu ??= new DpuServiceClient();
    }

    /**
     * Fait avancer le dossier cote local sans le transmettre a l'Etat (execution des soins).
     * Appele quand l'Infirmier en Chef affecte/hospitalise ou quand l'Infirmier de salle valide.
     */
    public function marquerSoinsExecutes(string $type, int $ressourceId): bool
    {
        if (!$this->typeValide($type) || $this->estVerrouille($type, $ressourceId)) {
            return false;
        }

        return $this->majStatutValidation($type, $ressourceId, 'soins_executes');
    }

    /**
     * La ressource est-elle validee/signee (et donc en lecture seule cote SIH) ?
     */
    public function estVerrouille(string $type, int $ressourceId): bool
    {
        if (!$this->typeValide($type)) {
            return false;
        }
        $table = $this->table($type);
        $stmt = Database::getConnection()->prepare("SELECT statut_validation FROM {$table} WHERE id = :id");
        $stmt->execute(['id' => $ressourceId]);
        $statut = $stmt->fetchColumn();

        return $statut !== false && in_array((string) $statut, self::STATUTS_VERROUILLES, true);
    }

    /**
     * Cloture, signe et transmet le resume (Encounter) au DPU national. Seul un role habilite
     * (voir ROLES_VISA) peut declencher l'envoi ; sinon l'operation est refusee.
     *
     * @return array{ok: bool, code: int, message: string, reference: ?string, verrouille: bool}
     */
    public function cloturerEtSignerDossier(string $type, int $ressourceId, int $utilisateurId, string $roleUtilisateur): array
    {
        if (!$this->typeValide($type)) {
            return $this->resultat(false, 0, 'Type de ressource inconnu.');
        }
        if (!in_array($roleUtilisateur, self::ROLES_VISA[$type], true)) {
            // Chaine de commandement : un executant ne peut pas signer a la place du decideur.
            return $this->resultat(false, 403, 'Seul le specialiste (consultation) ou le chirurgien (bloc) peut cloturer et signer ce dossier.', null, $this->estVerrouille($type, $ressourceId));
        }
        if ($this->estVerrouille($type, $ressourceId)) {
            return $this->resultat(true, 200, 'Dossier deja signe et verrouille.', null, true);
        }

        $encounter = $this->construireEncounter($type, $ressourceId);
        if ($encounter === null) {
            return $this->resultat(false, 404, 'Ressource introuvable ou patient sans identifiant national.');
        }

        // Envoi securise vers le DPU national (JWT RS256 + signature + anti-rejeu, via DpuServiceClient).
        $reponse = $this->dpu->envoyerEncounter($encounter);

        // Trace systematique de la tentative (succes comme echec) pour le suivi de synchro.
        $this->journaliser($type, $ressourceId, (int) $encounter['patient_id'], $utilisateurId, (string) $encounter['nonce_ref'], (int) $reponse['code'], $reponse['corps']['reference_dpu'] ?? null, $reponse['erreur']);

        if (!$reponse['ok']) {
            // Coupure SENUM SA / erreur : le dossier reste en attente (pending), non verrouille.
            $this->majDpuStatusPatient((int) $encounter['patient_id'], 'error');

            return $this->resultat(false, (int) $reponse['code'], $reponse['erreur'] ?? 'Echec de transmission au DPU national.', null, false);
        }

        // Succes : on verrouille (lecture seule) et on marque le patient synchronise.
        $statutFinal = $roleUtilisateur === 'chirurgien' && $type === 'planning_operatoire'
            ? 'valide_par_chirurgien'
            : 'valide_par_specialiste';
        $this->majStatutValidation($type, $ressourceId, $statutFinal);
        $this->majDpuStatusPatient((int) $encounter['patient_id'], 'synchronized');

        return $this->resultat(true, (int) $reponse['code'], 'Dossier cloture, signe et transmis au DPU national.', $reponse['corps']['reference_dpu'] ?? null, true);
    }

    /**
     * Construit le resume clinique transmis a l'Etat. Volontairement minimal (pas de blob chiffre) :
     * identite, type d'acte, praticien, date. Un nonce_ref accompagne la trace locale.
     *
     * @return array<string, mixed>|null
     */
    private function construireEncounter(string $type, int $ressourceId): ?array
    {
        $pdo = Database::getConnection();
        $table = $this->table($type);
        $colonnePraticien = $type === 'consultation' ? 'professionnel_id' : 'chirurgien_id';

        $stmt = $pdo->prepare(
            "SELECT r.id, r.patient_id, r.{$colonnePraticien} AS praticien_id,
                    p.numero_patient, p.id_national_sante, p.nom AS patient_nom, p.prenom AS patient_prenom,
                    u.nom AS praticien_nom, u.prenom AS praticien_prenom
             FROM {$table} r
             INNER JOIN patients p ON p.id = r.patient_id
             LEFT JOIN utilisateurs u ON u.id = r.{$colonnePraticien}
             WHERE r.id = :id"
        );
        $stmt->execute(['id' => $ressourceId]);
        $ligne = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($ligne === false || empty($ligne['id_national_sante'])) {
            return null;
        }

        return [
            'type_ressource' => $type,
            'ressource_id' => (int) $ligne['id'],
            'patient_id' => (int) $ligne['patient_id'],
            'id_national_sante' => (string) $ligne['id_national_sante'],
            'numero_local' => $ligne['numero_patient'],
            'patient' => trim($ligne['patient_prenom'] . ' ' . $ligne['patient_nom']),
            'praticien' => $ligne['praticien_id'] !== null ? trim(($ligne['praticien_prenom'] ?? '') . ' ' . ($ligne['praticien_nom'] ?? '')) : null,
            'etablissement' => 'CHU Novacare - Gynecologie-Obstetrique',
            'date' => date('c'),
            'nonce_ref' => bin2hex(random_bytes(6)),
        ];
    }

    private function majStatutValidation(string $type, int $ressourceId, string $statut): bool
    {
        $table = $this->table($type);
        $stmt = Database::getConnection()->prepare("UPDATE {$table} SET statut_validation = :s WHERE id = :id");

        return $stmt->execute(['s' => $statut, 'id' => $ressourceId]);
    }

    private function majDpuStatusPatient(int $patientId, string $statut): void
    {
        $stmt = Database::getConnection()->prepare('UPDATE patients SET dpu_status = :s WHERE id = :id');
        $stmt->execute(['s' => $statut, 'id' => $patientId]);
    }

    private function journaliser(string $type, int $ressourceId, int $patientId, int $utilisateurId, string $nonce, int $code, ?string $reference, ?string $message): void
    {
        $stmt = Database::getConnection()->prepare(
            'INSERT INTO dpu_journal_envois (type_ressource, ressource_id, patient_id, envoye_par, nonce, code_http, reference_dpu, message)
             VALUES (:t, :r, :p, :u, :n, :c, :ref, :m)'
        );
        $stmt->execute([
            't' => $type, 'r' => $ressourceId, 'p' => $patientId, 'u' => $utilisateurId,
            'n' => $nonce, 'c' => $code ?: null, 'ref' => $reference, 'm' => $message,
        ]);
    }

    private function typeValide(string $type): bool
    {
        return in_array($type, self::TYPES, true);
    }

    private function table(string $type): string
    {
        // Liste blanche stricte (jamais d'interpolation d'entree utilisateur dans une requete).
        return $type === 'consultation' ? 'consultations' : 'planning_operatoire';
    }

    /**
     * @return array{ok: bool, code: int, message: string, reference: ?string, verrouille: bool}
     */
    private function resultat(bool $ok, int $code, string $message, ?string $reference = null, bool $verrouille = false): array
    {
        return ['ok' => $ok, 'code' => $code, 'message' => $message, 'reference' => $reference, 'verrouille' => $verrouille];
    }
}
