<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DocumentMedical;

/**
 * Certificat de deces (#15). Genere un PDF officiel (logo SGES + informations du defunt) via
 * dompdf et l'enregistre dans les Documents du patient (categorie administratif, chiffre au repos).
 */
final class CertificatDecesService
{
    private const TITRE_DOCUMENT = 'Certificat de deces';

    /**
     * Genere le PDF et l'enregistre dans les Documents du patient s'il n'existe pas deja.
     * Retourne l'id du document (existant ou nouvellement cree).
     *
     * @param array<string, mixed> $patient
     */
    public static function enregistrerDansDocuments(array $patient, string $etablissementNom, string $declarantNom, int $auteurId): int
    {
        $existant = self::documentExistant((int) $patient['id']);
        if ($existant !== null) {
            return $existant;
        }

        $pdf = self::construirePdf($patient, $etablissementNom, $declarantNom);

        return DocumentMedicalService::creerDepuisContenu(
            (int) $patient['id'],
            $pdf,
            'application/pdf',
            'pdf',
            self::TITRE_DOCUMENT,
            [
                'categorie' => 'administratif',
                'module_origine' => 'certificat_deces',
                'description' => 'Certificat de deces genere automatiquement.',
                'date_document' => (string) ($patient['date_deces'] ?? date('Y-m-d')),
                'niveau_confidentialite' => 'restreint',
                'mots_cles' => 'certificat, deces',
            ],
            $auteurId,
            (int) $patient['etablissement_id']
        );
    }

    /**
     * @param array<string, mixed> $patient
     */
    public static function construirePdf(array $patient, string $etablissementNom, string $declarantNom): string
    {
        return PdfService::genererDepuisHtml(self::html($patient, $etablissementNom, $declarantNom));
    }

    private static function documentExistant(int $patientId): ?int
    {
        foreach (DocumentMedical::listerPourPatient($patientId) as $document) {
            if (($document['module_origine'] ?? '') === 'certificat_deces' && ($document['statut'] ?? '') === 'actif') {
                return (int) $document['id'];
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $patient
     */
    private static function html(array $patient, string $etablissementNom, string $declarantNom): string
    {
        $logo = PdfService::logoDataUri();
        $nom = self::echapper(trim(($patient['prenom'] ?? '') . ' ' . ($patient['nom'] ?? '')));
        $numero = self::echapper((string) ($patient['numero_patient'] ?? '-'));
        $sexe = ($patient['sexe'] ?? '') === 'F' ? 'Feminin' : (($patient['sexe'] ?? '') === 'M' ? 'Masculin' : '-');
        $naissance = self::formatDate($patient['date_naissance'] ?? null);
        $deces = self::formatDate($patient['date_deces'] ?? null);
        $etab = self::echapper($etablissementNom);
        $declarant = self::echapper($declarantNom);
        $emisLe = date('d/m/Y a H:i');
        $reference = 'CD-' . str_pad((string) ($patient['id'] ?? 0), 6, '0', STR_PAD_LEFT);

        $enteteLogo = $logo !== '' ? '<img src="' . $logo . '" style="height:64px;">' : '<div style="font-size:22px;font-weight:bold;color:#197EAD;">SGES</div>';

        return '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
            @page { margin: 28mm 22mm; }
            body { font-family: "DejaVu Sans", sans-serif; color: #0F172A; font-size: 12px; }
            .entete { text-align: center; border-bottom: 2px solid #197EAD; padding-bottom: 12px; margin-bottom: 22px; }
            .entete .sous { color: #475569; font-size: 11px; margin-top: 4px; }
            .titre { text-align: center; font-size: 20px; font-weight: bold; letter-spacing: 1px; margin: 26px 0 6px; color: #0F172A; }
            .reference { text-align: center; color: #475569; font-size: 11px; margin-bottom: 24px; }
            table.infos { width: 100%; border-collapse: collapse; margin: 0 auto 26px; }
            table.infos td { padding: 8px 10px; border-bottom: 1px solid #E2E8F0; }
            table.infos td.libelle { color: #475569; width: 40%; }
            table.infos td.valeur { font-weight: bold; }
            .mention { margin: 24px 0; line-height: 1.6; text-align: justify; }
            .signatures { margin-top: 42px; width: 100%; }
            .signatures td { width: 50%; vertical-align: top; padding-top: 30px; }
            .ligne-signature { border-top: 1px solid #94A3B8; margin-top: 40px; padding-top: 6px; color: #475569; font-size: 11px; }
            .pied { position: fixed; bottom: -14mm; left: 0; right: 0; text-align: center; color: #94A3B8; font-size: 9px; }
        </style></head><body>
            <div class="entete">
                ' . $enteteLogo . '
                <div class="sous">' . $etab . '</div>
                <div class="sous">CHU Novacare</div>
            </div>

            <div class="titre">CERTIFICAT DE DECES</div>
            <div class="reference">Reference : ' . $reference . '</div>

            <table class="infos">
                <tr><td class="libelle">Nom et prenom du defunt</td><td class="valeur">' . $nom . '</td></tr>
                <tr><td class="libelle">Numero de dossier patient</td><td class="valeur">' . $numero . '</td></tr>
                <tr><td class="libelle">Sexe</td><td class="valeur">' . $sexe . '</td></tr>
                <tr><td class="libelle">Date de naissance</td><td class="valeur">' . $naissance . '</td></tr>
                <tr><td class="libelle">Date du deces</td><td class="valeur">' . $deces . '</td></tr>
                <tr><td class="libelle">Etablissement</td><td class="valeur">' . $etab . '</td></tr>
            </table>

            <div class="mention">
                Je soussigne(e), professionnel(le) de sante habilite(e) de l\'etablissement susmentionne,
                certifie que la personne designee ci-dessus est decedee a la date indiquee. Le present
                certificat est etabli pour servir et valoir ce que de droit.
            </div>

            <table class="signatures">
                <tr>
                    <td>Fait a Dakar, le ' . self::echapper($emisLe) . '</td>
                    <td>
                        <div>Le professionnel declarant :</div>
                        <div class="ligne-signature">' . $declarant . '</div>
                    </td>
                </tr>
            </table>

            <div class="pied">Document genere par SGES - ' . self::echapper($emisLe) . ' - Reference ' . $reference . '</div>
        </body></html>';
    }

    private static function formatDate(?string $date): string
    {
        if ($date === null || $date === '' || $date === '0000-00-00') {
            return '-';
        }
        $ts = strtotime($date);

        return $ts === false ? self::echapper($date) : date('d/m/Y', $ts);
    }

    private static function echapper(string $valeur): string
    {
        return htmlspecialchars($valeur, ENT_QUOTES, 'UTF-8');
    }
}
