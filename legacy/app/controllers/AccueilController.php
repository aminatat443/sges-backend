<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\TicketAdmission;

/**
 * Page d'accueil publique du portail CHU Novacare (18/07/2026) : presentation de l'etablissement, services,
 * tarifs et parcours en ligne. Point d'entree principal du systeme pour les visiteurs non connectes.
 */
final class AccueilController extends Controller
{
    /**
     * Verification publique de l'authenticite d'un recu (scan du QR par le vigile).
     * /ticket/verifier?t=<numero>&c=<code>.
     */
    public function verifierTicket(): void
    {
        $numero = trim((string) ($_GET['t'] ?? ''));
        $code = trim((string) ($_GET['c'] ?? ''));
        $ticket = $numero !== '' ? TicketAdmission::trouverParNumero($numero) : null;

        $valide = $ticket !== null
            && $code !== ''
            && hash_equals((string) ($ticket['code_verification'] ?? ''), $code)
            && $ticket['statut'] === 'paye';

        $this->view('accueil/verifier-ticket', [
            'titre' => 'Vérification du reçu - CHU Novacare',
            'valide' => $valide,
            'ticket' => $valide ? $ticket : null,
        ], 'layouts/public');
    }

    public function index(): void
    {
        // Le personnel connecte est renvoye vers son back-office, sauf demande explicite portal=1.
        // Le visiteur et le patient connecte voient l'accueil public.
        if (!empty($_SESSION['utilisateur_id']) && ($_GET['portal'] ?? '') !== '1') {
            $this->redirect('/');
        }

        $this->view('accueil/index', [
            'titre' => 'CHU Novacare',
            'services' => self::services(),
            'tarifs' => self::tarifs(),
            'etapes' => self::etapes(),
            'imagesHero' => self::imagesHero(),
        ], 'layouts/public');
    }

    /**
     * Images du diaporama du hero (deposees dans public/assets/images). Seules celles reellement
     * presentes sont retenues, pour rester robuste si un fichier manque.
     *
     * @return array<int, string>
     */
    private static function imagesHero(): array
    {
        $dossier = SGES_ROOT . '/frontend/public/assets/images/';
        $assetsExternes = trim((string) ($_ENV['SGES_FRONTEND_STATIC_URL'] ?? '')) !== '';
        $candidats = ['img_1.jpg', 'img_2png.png', 'img_3.png', 'img_4.jpg', 'imgs_5.jpg'];
        $images = [];
        foreach ($candidats as $fichier) {
            if ($assetsExternes || is_file($dossier . $fichier)) {
                $images[] = asset('images/' . $fichier);
            }
        }

        return $images;
    }

    /**
     * Services presentes sur le site. type = 'ticket' (medecine generale / sage-femme : admission
     * directe sans rendez-vous, on prend un ticket pour le jour) ou 'rdv' (specialites : rendez-vous
     * sur creneau). slug sert a la page de detail (/services/{slug}).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function services(): array
    {
        return [
            ['slug' => 'medecine-generale', 'icone' => 'stethoscope', 'titre' => 'Médecine générale', 'type' => 'ticket', 'repere' => 'Sans rendez-vous', 'description' => 'Premier recours : consultations sans rendez-vous. Prenez un ticket d\'admission pour le jour de votre choix et présentez-vous aux horaires d\'ouverture.', 'detail' => 'Le service de médecine générale assure le premier recours et oriente si besoin vers les spécialités. La consultation se fait sans rendez-vous : prenez simplement un ticket d\'admission en ligne pour le jour souhaité, réglez-le, et présentez votre reçu au vigile pour accéder directement au médecin.', 'points' => ['Consultations de premier recours', 'Sans rendez-vous : ticket d\'admission au jour', 'Orientation vers les spécialistes', 'Certificats et renouvellements d\'ordonnance']],
            ['slug' => 'maternite', 'icone' => 'coeur-pouls', 'titre' => 'Maternité & Sage-femme', 'type' => 'ticket', 'repere' => 'Sans rendez-vous', 'description' => 'Suivi de grossesse et consultations sage-femme sans rendez-vous : prenez un ticket d\'admission pour le jour et présentez-vous aux horaires d\'ouverture.', 'detail' => 'La maternité assure le suivi de grossesse, les consultations prénatales et postnatales et les consultations de sage-femme. L\'accès se fait sans rendez-vous : prenez un ticket d\'admission en ligne pour le jour de votre choix et présentez votre reçu à l\'entrée.', 'points' => ['Suivi de grossesse (CPN)', 'Consultations sage-femme sans rendez-vous', 'Préparation à la naissance', 'Suivi postnatal']],
            ['slug' => 'cardiologie', 'icone' => 'coeur-pouls', 'titre' => 'Cardiologie', 'type' => 'rdv', 'repere' => 'Centre d\'excellence', 'description' => 'Plateau technique de pointe (coronarographie, échocardiographie, USIC) et prise en charge des urgences cardiovasculaires. Renommée en Afrique de l\'Ouest.', 'detail' => 'La cardiologie du CHU Novacare rayonne sur toute l\'Afrique de l\'Ouest : coronarographie, échocardiographie avancée, stimulateurs et défibrillateurs, unité de soins intensifs cardiologiques (USIC). Prise en charge de l\'infarctus, des troubles du rythme, de l\'insuffisance cardiaque et de l\'hypertension compliquée.', 'points' => ['Coronarographie et cathétérisme', 'Échocardiographie avancée', 'USIC — urgences cardiaques 24h/24', 'Suivi de l\'insuffisance cardiaque']],
            ['slug' => 'nephrologie', 'icone' => 'seringue', 'titre' => 'Néphrologie & Hémodialyse', 'type' => 'rdv', 'repere' => 'Référence nationale', 'description' => 'Référence nationale pour l\'insuffisance rénale : séances de dialyse, suivi pré et post-transplantation.', 'detail' => 'Le service de néphrologie-hémodialyse est une référence nationale pour la prise en charge de l\'insuffisance rénale : séances d\'hémodialyse, suivi des patients dialysés chroniques, accompagnement pré et post-transplantation.', 'points' => ['Hémodialyse chronique', 'Consultations de néphrologie', 'Suivi de la transplantation', 'Prise en charge de l\'insuffisance rénale']],
            ['slug' => 'psychiatrie', 'icone' => 'utilisateur', 'titre' => 'Psychiatrie & Santé mentale', 'type' => 'rdv', 'repere' => 'Expertise historique', 'description' => 'Expertise historique et pionnière en Afrique subsaharienne. CEPIAD : sommeil, anxiété, dépression.', 'detail' => 'Pionnier de la psychiatrie en Afrique de l\'Ouest, le service prend en charge l\'ensemble des pathologies psychiatriques avec des approches modernes et culturellement adaptées. Le CEPIAD propose un accompagnement pour les troubles du sommeil, l\'anxiété et la dépression.', 'points' => ['Consultations psychiatriques', 'CEPIAD — sommeil, anxiété, dépression', 'Approches culturellement adaptées', 'Suivi psychologique']],
            ['slug' => 'neurochirurgie', 'icone' => 'stethoscope', 'titre' => 'Neurochirurgie & Neurologie', 'type' => 'rdv', 'repere' => 'Sous-région', 'description' => 'Tumeurs cérébrales, traumatismes crâniens, AVC, épilepsies et maladies neurodégénératives.', 'detail' => 'Le service traite les pathologies neurologiques complexes : tumeurs cérébrales, traumatismes crâniens, malformations vasculaires (neurochirurgie), ainsi que les AVC, épilepsies et maladies neurodégénératives (neurologie).', 'points' => ['Chirurgie des tumeurs cérébrales', 'Prise en charge des AVC', 'Épilepsies et maladies neurodégénératives', 'Traumatismes crâniens']],
            ['slug' => 'imagerie', 'icone' => 'oeil', 'titre' => 'Imagerie médicale', 'type' => 'rdv', 'repere' => '', 'description' => 'Radiologie, scanner, IRM, échographie et radiologie interventionnelle pour des diagnostics précis.', 'detail' => 'Le centre d\'imagerie propose une gamme complète d\'examens : radiologie conventionnelle, scanner, IRM, échographie et radiologie interventionnelle. Vos comptes rendus sont consultables et téléchargeables depuis votre espace patient.', 'points' => ['Scanner et IRM', 'Échographie', 'Radiologie interventionnelle', 'Résultats téléchargeables en ligne']],
            ['slug' => 'laboratoire', 'icone' => 'presse-papiers', 'titre' => 'Laboratoire d\'analyses', 'type' => 'prescription', 'repere' => '', 'description' => 'Analyses biologiques sur prescription de votre médecin. Résultats consultables et téléchargeables depuis votre espace.', 'detail' => 'Le laboratoire d\'analyses médicales réalise les prélèvements et analyses biologiques. Les analyses ne se prennent pas en ligne : elles sont prescrites par votre médecin lors d\'une consultation. Une fois prélevées, vos résultats sont consultables et téléchargeables depuis votre espace patient.', 'points' => ['Analyses biologiques sur prescription', 'Prélèvements', 'Résultats en ligne (PDF)', 'Bilans de contrôle']],
        ];
    }

    /**
     * Page de detail d'un service (/services/{slug}).
     */
    public function service(string $slug): void
    {
        $service = null;
        foreach (self::services() as $s) {
            if ($s['slug'] === $slug) { $service = $s; break; }
        }

        if ($service === null) {
            http_response_code(404);
            $this->view('errors/404', [], 'layouts/public');

            return;
        }

        $this->view('accueil/service', [
            'titre' => $service['titre'] . ' - CHU Novacare',
            'service' => $service,
            'autres' => array_values(array_filter(self::services(), static fn (array $s): bool => $s['slug'] !== $slug)),
        ], 'layouts/public');
    }

    /**
     * @return array<int, array{nom:string, prix:string, unite:string, detail:string}>
     */
    private static function tarifs(): array
    {
        return [
            ['nom' => 'Consultation générale', 'prix' => '3 000', 'unite' => 'FCFA', 'detail' => 'Médecine générale, premier recours'],
            ['nom' => 'Consultation spécialisée', 'prix' => '3 000 - 8 000', 'unite' => 'FCFA', 'detail' => 'Cardiologie, néphrologie, neurologie…'],
            ['nom' => 'Ticket de consultation', 'prix' => 'En ligne', 'unite' => '', 'detail' => 'Paiement Wave / Orange Money, sans file d\'attente'],
            ['nom' => 'Prise de rendez-vous', 'prix' => 'Gratuite', 'unite' => '', 'detail' => 'Sur les créneaux libres du praticien'],
        ];
    }

    /**
     * @return array<int, array{titre:string, description:string}>
     */
    private static function etapes(): array
    {
        return [
            ['titre' => 'Créez votre compte', 'description' => 'Inscription en ligne en 2 minutes, avec Google ou votre e-mail.'],
            ['titre' => 'Choisissez un créneau', 'description' => 'Sélectionnez le service et le praticien : seuls ses créneaux libres sont proposés.'],
            ['titre' => 'Payez en ligne', 'description' => 'Réglez votre ticket de consultation par Wave ou Orange Money, sans faire la queue.'],
            ['titre' => 'Recevez la confirmation', 'description' => 'Votre RDV apparaît dans votre espace ; le secrétariat est notifié en temps réel.'],
        ];
    }
}
