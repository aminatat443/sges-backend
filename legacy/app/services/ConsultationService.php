<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Consultation;
use App\Models\VersionConsultation;
use InvalidArgumentException;

/**
 * Consultations (chapitre 3.6, tache 3.8). Perimetre "de base" documente dans
 * DATABASE_SCHEMA.md table 6 : brouillon en_cours -> cloturee via WorkflowEngine,
 * diagnostic principal obligatoire pour cloturer (RCS-002), constantes saisissables seules
 * par l'infirmier (RCS-005), correction post-cloture versionnee et justifiee (RCS-003,
 * table 84), IMC calcule automatiquement, jamais saisi.
 */
final class ConsultationService
{
    private const PAR_PAGE = 20;

    /**
     * @var array<string, string>
     */
    public const TYPES = [
        'generale' => 'Consultation generale',
        'specialisee' => 'Consultation specialisee',
        'suivi' => 'Consultation de suivi',
        'urgence' => "Consultation d'urgence",
        'teleconsultation' => 'Teleconsultation',
        'domicile' => 'Consultation a domicile',
        'pre_operatoire' => 'Consultation pre-operatoire',
        'post_operatoire' => 'Consultation post-operatoire',
    ];

    /**
     * @var array<string, string>
     */
    public const CERTITUDES = [
        'confirme' => 'Confirme',
        'suspecte' => 'Suspecte',
        'a_confirmer' => 'A confirmer par examen',
    ];

    /**
     * Correspondance entre le type d'un rendez-vous (table 5) et le type de consultation
     * preselectionne au demarrage depuis ce rendez-vous (3.6.2/3.6.3).
     */
    private const TYPE_DEPUIS_RDV = [
        'consultation_generale' => 'generale',
        'consultation_specialisee' => 'specialisee',
        'controle' => 'suivi',
        'urgence' => 'urgence',
        'teleconsultation' => 'teleconsultation',
        'visite_domicile' => 'domicile',
    ];

    public static function lister(int $page, array $filtres, ?string $search, int $etablissementId, ?int $professionnelId = null, ?int $interneId = null): array
    {
        $page = max(1, $page);
        $resultat = Consultation::paginate($page, self::PAR_PAGE, $filtres, $search, $etablissementId, $professionnelId, $interneId);

        return [
            'consultations' => $resultat['data'],
            'total' => $resultat['total'],
            'page' => $page,
            'parPage' => self::PAR_PAGE,
            'totalPages' => (int) max(1, ceil($resultat['total'] / self::PAR_PAGE)),
        ];
    }

    public static function listerPourPatient(int $patientId): array
    {
        return Consultation::listerPourPatient($patientId);
    }

    /**
     * Dashboard : nombre de consultations en cours de l'etablissement.
     */
    public static function compterEnCours(int $etablissementId, ?int $professionnelId = null): int
    {
        return Consultation::compterEnCours($etablissementId, $professionnelId);
    }

    public static function compterPourDate(int $etablissementId, string $date, ?int $professionnelId = null): int
    {
        return Consultation::compterPourDate($etablissementId, $date, $professionnelId);
    }

    public static function trouver(int $id): array
    {
        $consultation = Consultation::find($id);

        if ($consultation === null) {
            throw new InvalidArgumentException('Consultation introuvable.');
        }

        return $consultation;
    }

    public static function trouverPourRendezVous(int $rendezVousId): ?array
    {
        return Consultation::trouverPourRendezVous($rendezVousId);
    }

    public static function typeDepuisRendezVous(string $typeRendezVous): string
    {
        return self::TYPE_DEPUIS_RDV[$typeRendezVous] ?? 'generale';
    }

    /**
     * 3.6.15 : modification libre uniquement avant cloture.
     */
    public static function modifiable(array $consultation): bool
    {
        return $consultation['statut'] === 'en_cours';
    }

    public static function cloturable(array $consultation): bool
    {
        return $consultation['statut'] === 'en_cours';
    }

    /**
     * RCS-003 : apres cloture, correction versionnee et justifiee uniquement.
     */
    public static function corrigible(array $consultation): bool
    {
        return $consultation['statut'] === 'cloturee';
    }

    /**
     * @return array<string, string>
     */
    public static function valider(array $donnees): array
    {
        $erreurs = [];

        if (!array_key_exists($donnees['type_consultation'] ?? '', self::TYPES)) {
            $erreurs['type_consultation'] = 'Le type de consultation est obligatoire.';
        }

        if (trim($donnees['motif'] ?? '') === '') {
            $erreurs['motif'] = 'Le motif est obligatoire.';
        }

        if (($donnees['certitude_diagnostic'] ?? '') !== '' && !array_key_exists($donnees['certitude_diagnostic'], self::CERTITUDES)) {
            $erreurs['certitude_diagnostic'] = 'Niveau de certitude invalide.';
        }

        return $erreurs + self::validerConstantes($donnees);
    }

    /**
     * @return array<string, string>
     */
    public static function validerConstantes(array $donnees): array
    {
        $erreurs = [];
        $bornes = [
            'frequence_cardiaque' => [10, 300],
            'temperature' => [25, 45],
            'frequence_respiratoire' => [4, 100],
            'saturation_oxygene' => [30, 100],
            'poids' => [0.3, 500],
            'taille' => [20, 260],
            'glycemie' => [0.1, 40],
            'perimetre_cranien' => [20, 70],
        ];

        foreach ($bornes as $champ => [$minimum, $maximum]) {
            $valeur = trim((string) ($donnees[$champ] ?? ''));

            if ($valeur === '') {
                continue;
            }

            if (!is_numeric($valeur) || (float) $valeur < $minimum || (float) $valeur > $maximum) {
                $erreurs[$champ] = "Valeur invalide ({$minimum} a {$maximum}).";
            }
        }

        return $erreurs;
    }

    public static function creer(int $patientId, int $professionnelId, int $etablissementId, array $donnees, ?int $rendezVousId): int
    {
        $maintenant = new \DateTime();

        return Consultation::create(self::formater($donnees) + [
            'patient_id' => $patientId,
            'professionnel_id' => $professionnelId,
            'rendez_vous_id' => $rendezVousId,
            'etablissement_id' => $etablissementId,
            'date_consultation' => $maintenant->format('Y-m-d'),
            'heure_debut' => $maintenant->format('Y-m-d H:i:s'),
            'statut' => 'en_cours',
        ]);
    }

    public static function modifier(int $id, array $donnees): void
    {
        Consultation::updateChamps($id, self::formater($donnees));
    }

    /**
     * RCS-005 : saisie des constantes et observations uniquement - jamais le diagnostic ni le
     * traitement, quel que soit le contenu soumis.
     */
    public static function enregistrerConstantes(int $id, array $donnees): void
    {
        $constantes = self::formaterConstantes($donnees);
        $constantes['observations'] = trim($donnees['observations'] ?? '') !== '' ? trim($donnees['observations']) : null;

        Consultation::updateChamps($id, $constantes);
    }

    /**
     * RCS-002 : un diagnostic principal est obligatoire pour cloturer.
     *
     * @return array<string, string>
     */
    public static function validerCloture(array $consultation): array
    {
        if (trim((string) ($consultation['diagnostic_principal'] ?? '')) === '') {
            return ['diagnostic_principal' => 'Un diagnostic principal est obligatoire pour cloturer la consultation (RCS-002).'];
        }

        return [];
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function cloturer(int $id): void
    {
        $consultation = self::trouver($id);
        WorkflowEngine::verifierTransition('consultation', $consultation['statut'], 'cloturee');
        Consultation::cloturer($id);
    }

    /**
     * RCS-003 : correction post-cloture - photographie l'etat anterieur complet (table 84)
     * avant d'appliquer les nouveaux champs, sans jamais changer le statut.
     */
    public static function corriger(int $id, array $donnees, string $motifCorrection, int $utilisateurId): void
    {
        $consultation = self::trouver($id);

        VersionConsultation::enregistrer(
            $id,
            $motifCorrection,
            array_intersect_key($consultation, array_flip(Consultation::CHAMPS_MEDICAUX)),
            $utilisateurId
        );

        Consultation::updateChamps($id, self::formater($donnees));
    }

    private static function formater(array $donnees): array
    {
        $texte = static fn (string $champ): ?string => trim($donnees[$champ] ?? '') !== '' ? trim($donnees[$champ]) : null;

        return self::formaterConstantes($donnees) + [
            'type_consultation' => $donnees['type_consultation'],
            'motif' => trim($donnees['motif']),
            'histoire_maladie' => $texte('histoire_maladie'),
            'symptomes' => $texte('symptomes'),
            'examen_clinique' => $texte('examen_clinique'),
            'observations' => $texte('observations'),
            'diagnostic_principal' => $texte('diagnostic_principal'),
            'diagnostics_secondaires' => $texte('diagnostics_secondaires'),
            'certitude_diagnostic' => ($donnees['certitude_diagnostic'] ?? '') !== '' ? $donnees['certitude_diagnostic'] : null,
            'traitement' => $texte('traitement'),
        ];
    }

    private static function formaterConstantes(array $donnees): array
    {
        $nombre = static fn (string $champ): ?string => trim((string) ($donnees[$champ] ?? '')) !== '' ? trim((string) $donnees[$champ]) : null;

        $poids = $nombre('poids');
        $taille = $nombre('taille');

        // 3.6.5 : IMC calcule automatiquement des que poids (kg) et taille (cm) sont connus.
        $imc = null;
        if ($poids !== null && $taille !== null && (float) $taille > 0) {
            $imc = (string) round(((float) $poids) / ((((float) $taille) / 100) ** 2), 1);
        }

        return [
            'tension_arterielle' => $nombre('tension_arterielle'),
            'frequence_cardiaque' => $nombre('frequence_cardiaque'),
            'temperature' => $nombre('temperature'),
            'frequence_respiratoire' => $nombre('frequence_respiratoire'),
            'saturation_oxygene' => $nombre('saturation_oxygene'),
            'poids' => $poids,
            'taille' => $taille,
            'imc' => $imc,
            'glycemie' => $nombre('glycemie'),
            'perimetre_cranien' => $nombre('perimetre_cranien'),
        ];
    }
}
