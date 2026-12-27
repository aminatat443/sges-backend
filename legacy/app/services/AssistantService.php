<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Assistant du site CHU Novacare (21/07/2026) : repond aux questions frequentes des visiteurs et patients
 * (rendez-vous, tickets, paiement, resultats, services, urgences, compte...).
 *
 * Implementation par BASE DE CONNAISSANCES LOCALE : la question est normalisee puis comparee aux
 * intentions connues par recouvrement de mots-cles. Cette approche fonctionne immediatement, hors
 * ligne, sans exposer de donnees medicales a un tiers. Elle est concue pour etre remplacee/completee
 * par un vrai modele de langage (ex. API Claude) le moment venu : il suffira de brancher un appel dans
 * repondre() lorsque config/assistant.php fournira une cle (cf. commentaire ci-dessous).
 */
final class AssistantService
{
    /**
     * Repond a une question libre.
     *
     * @return array{reponse:string, liens:array<int,array{libelle:string,url:string}>, suggestions:array<int,string>}
     */
    public static function repondre(string $question): array
    {
        // POINT D'EXTENSION — modele externe (API Claude) :
        //   $cle = config('assistant.api_key');
        //   if ($cle) { return self::viaModele($question, self::baseConnaissances()); }
        // Tant qu'aucune cle n'est fournie, on utilise la base de connaissances locale ci-dessous.

        $q = self::normaliser($question);
        if ($q === '') {
            return self::reponseParDefaut('Posez-moi votre question : rendez-vous, ticket, paiement, resultats, services, urgences...');
        }

        $meilleur = null;
        $meilleurScore = 0;
        foreach (self::baseConnaissances() as $intention) {
            $score = 0;
            foreach ($intention['mots'] as $motCle) {
                if (str_contains($q, $motCle)) {
                    // Un mot-cle compose (avec espace) est plus discriminant qu'un mot isole.
                    $score += 1 + substr_count($motCle, ' ');
                }
            }
            if ($score > $meilleurScore) {
                $meilleurScore = $score;
                $meilleur = $intention;
            }
        }

        if ($meilleur === null || $meilleurScore === 0) {
            return self::reponseParDefaut("Je ne suis pas sur d'avoir bien compris. Voici les sujets sur lesquels je peux vous aider :");
        }

        return [
            'reponse' => $meilleur['reponse'],
            'liens' => self::liensAbsolus($meilleur['liens'] ?? []),
            'suggestions' => $meilleur['suggestions'] ?? self::suggestionsParDefaut(),
        ];
    }

    /** Suggestions affichees a l'ouverture du chat et en cas de non-comprehension. */
    public static function suggestionsParDefaut(): array
    {
        return [
            'Comment prendre un rendez-vous ?',
            'Comment acheter un ticket de consultation ?',
            'Comment consulter mes resultats ?',
            'Quels sont les moyens de paiement ?',
        ];
    }

    /**
     * @param array{reponse?:string} $_
     * @return array{reponse:string, liens:array<int,array{libelle:string,url:string}>, suggestions:array<int,string>}
     */
    private static function reponseParDefaut(string $reponse): array
    {
        return ['reponse' => $reponse, 'liens' => [], 'suggestions' => self::suggestionsParDefaut()];
    }

    /**
     * @param array<int,array{libelle:string,url:string}> $liens
     * @return array<int,array{libelle:string,url:string}>
     */
    private static function liensAbsolus(array $liens): array
    {
        return array_map(static fn (array $l): array => ['libelle' => $l['libelle'], 'url' => url($l['url'])], $liens);
    }

    /** Minuscule + suppression des accents et de la ponctuation, pour une comparaison robuste. */
    private static function normaliser(string $texte): string
    {
        $texte = mb_strtolower(trim($texte), 'UTF-8');
        $accents = ['a' => 'àáâä', 'e' => 'éèêë', 'i' => 'îï', 'o' => 'ôö', 'u' => 'ùûü', 'c' => 'ç'];
        foreach ($accents as $base => $variantes) {
            $texte = str_replace(mb_str_split($variantes), $base, $texte);
        }
        $texte = preg_replace('/[^a-z0-9 ]+/', ' ', $texte) ?? '';

        return trim(preg_replace('/\s+/', ' ', $texte) ?? '');
    }

    /**
     * Base de connaissances : chaque intention a des mots-cles (deja normalises, sans accent), une
     * reponse, et d'eventuels liens/suggestions.
     *
     * @return array<int,array{mots:array<int,string>, reponse:string, liens?:array<int,array{libelle:string,url:string}>, suggestions?:array<int,string>}>
     */
    private static function baseConnaissances(): array
    {
        return [
            [
                'mots' => ['bonjour', 'salut', 'bonsoir', 'coucou', 'hello', 'ca va'],
                'reponse' => "Bonjour ! Je suis l'assistant du CHU Novacare. Je peux vous renseigner sur les rendez-vous, les tickets de consultation, les paiements, vos resultats d'examens, nos services et les urgences. Que puis-je faire pour vous ?",
            ],
            [
                'mots' => ['rendez vous', 'rendez-vous', 'rdv', 'prendre rendez', 'reserver', 'creneau', 'consultation specialisee'],
                'reponse' => "Pour prendre rendez-vous : creez votre compte (e-mail ou Google), choisissez le service et le praticien, puis un creneau libre. Vous reglez ensuite votre ticket de consultation en ligne (Wave ou Orange Money). Le rendez-vous apparait aussitot dans votre espace.",
                'liens' => [['libelle' => 'Prendre un rendez-vous', 'url' => '/espace/rendez-vous/nouveau'], ['libelle' => 'Creer un compte', 'url' => '/inscription']],
            ],
            [
                'mots' => ['ticket', 'medecine generale', 'sage femme', 'sans rendez', 'admission', 'file'],
                'reponse' => "En medecine generale et en maternite (sage-femme), c'est sans rendez-vous : achetez simplement un ticket d'admission en ligne pour le jour de votre choix, reglez-le, et presentez votre recu (avec son QR code) a l'entree pour acceder directement au medecin.",
                'liens' => [['libelle' => 'Programmer une consultation', 'url' => '/espace/admission/medecine-generale']],
            ],
            [
                'mots' => ['paiement', 'payer', 'wave', 'orange money', 'prix', 'tarif', 'cout', 'combien', 'coute', 'mobile money'],
                'reponse' => "Le paiement se fait en ligne par Wave ou Orange Money, sans faire la queue. A titre indicatif : consultation generale 3 000 FCFA, consultation specialisee de 3 000 a 8 000 FCFA, prise de rendez-vous gratuite. Apres paiement, vous obtenez un recu telechargeable avec un QR code d'authenticite.",
                'liens' => [['libelle' => 'Programmer une consultation', 'url' => '/espace/admission/medecine-generale']],
            ],
            [
                'mots' => ['resultat', 'resultats', 'examen', 'radio', 'scanner', 'irm', 'echographie', 'compte rendu', 'imagerie'],
                'reponse' => "Vos resultats d'examens (radio, scanner, IRM, analyses...) sont consultables et telechargeables en PDF depuis votre espace patient, onglet « Examens & resultats ». Vous recevez aussi un e-mail des qu'un resultat est disponible.",
                'liens' => [['libelle' => 'Mes examens & resultats', 'url' => '/espace/examens']],
            ],
            [
                'mots' => ['laboratoire', 'analyse biologique', 'prise de sang', 'labo', 'bilan sanguin', 'prelevement'],
                'reponse' => "Les analyses de laboratoire ne se prennent pas en ligne : elles sont prescrites par votre medecin lors d'une consultation. Une fois le prelevement effectue, vos resultats sont consultables et telechargeables depuis votre espace patient.",
                'liens' => [['libelle' => 'Mes examens & resultats', 'url' => '/espace/examens']],
            ],
            [
                'mots' => ['compte', 'inscription', 'inscrire', 'connexion', 'connecter', 'mot de passe', 'google', 'creer un compte', 'se connecter'],
                'reponse' => "Vous pouvez creer un compte en 2 minutes avec votre e-mail ou avec Google, puis vous connecter pour prendre rendez-vous, acheter un ticket et consulter vos resultats. Pensez a renseigner votre date de naissance : elle permet de relier votre compte a votre dossier medical existant.",
                'liens' => [['libelle' => 'Se connecter', 'url' => '/connexion'], ['libelle' => 'Creer un compte', 'url' => '/inscription']],
            ],
            [
                'mots' => ['urgence', 'urgences', 'samu', 'grave', 'accident', 'nuit', '24h', '24 24'],
                'reponse' => "Le service des urgences du CHU Novacare est ouvert 24h/24 et 7j/7. En cas d'urgence vitale, rendez-vous directement aux urgences ou appelez le SAMU. Les urgences ne necessitent ni compte ni rendez-vous en ligne.",
            ],
            [
                'mots' => ['horaire', 'heure', 'ouverture', 'ouvert', 'ferme', 'quand ouvre'],
                'reponse' => "Les consultations sur ticket d'admission se font le matin, de 08h00 a 13h00, du lundi au vendredi. Les rendez-vous specialises suivent les creneaux de chaque praticien. Le service des urgences, lui, est ouvert 24h/24.",
            ],
            [
                'mots' => ['service', 'services', 'specialite', 'specialites', 'cardiologie', 'nephrologie', 'dialyse', 'psychiatrie', 'neurochirurgie', 'maternite', 'neurologie'],
                'reponse' => "Le CHU Novacare propose notamment : medecine generale, maternite & sage-femme, cardiologie, nephrologie & hemodialyse, psychiatrie & sante mentale, neurochirurgie & neurologie, imagerie medicale et laboratoire d'analyses. Chaque service a sa page de detail sur le site.",
                'liens' => [['libelle' => 'Voir tous les services', 'url' => '/']],
            ],
            [
                'mots' => ['rappel', 'notification', 'oubli', 'prevenir', 'veille', 'me rappeler'],
                'reponse' => "Pas d'inquietude : vous recevez un rappel la veille de chaque rendez-vous, consultation ou examen, a la fois dans les notifications de votre espace (la cloche) et par e-mail.",
                'liens' => [['libelle' => 'Mes notifications', 'url' => '/espace/notifications']],
            ],
            [
                'mots' => ['recu', 'qr', 'authenticite', 'verifier', 'faux', 'preuve de paiement', 'vigile'],
                'reponse' => "Chaque recu de ticket porte un QR code : en le scannant, le vigile (ou vous-meme) verifie instantanement son authenticite sur le site du CHU Novacare. Vous pouvez telecharger votre recu en PDF depuis votre espace.",
            ],
            [
                'mots' => ['reporter', 'annuler', 'changer', 'modifier rendez', 'deplacer', 'decaler'],
                'reponse' => "Vous pouvez reporter un rendez-vous a venir depuis votre espace patient, onglet « Rendez-vous » : cliquez sur « Reporter » en face du rendez-vous concerne pour choisir un nouveau creneau.",
                'liens' => [['libelle' => 'Mes rendez-vous', 'url' => '/espace/rendez-vous']],
            ],
            [
                'mots' => ['contact', 'adresse', 'localisation', 'joindre', 'situe', 'ou se trouve', 'telephone hopital'],
                'reponse' => "Le CHU Novacare est situe a Dakar, au Senegal. Vous trouverez les coordonnees completes et le plan d'acces en bas de la page d'accueil du site.",
            ],
            [
                'mots' => ['merci', 'thanks', 'super', 'parfait', 'genial'],
                'reponse' => "Avec plaisir ! N'hesitez pas si vous avez d'autres questions. Prenez soin de vous.",
            ],
        ];
    }
}
