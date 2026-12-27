<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Role;
use App\Models\Utilisateur;
use InvalidArgumentException;

final class UtilisateurService
{
    private const PAR_PAGE = 20;

    public static function lister(
        int $page,
        array $filtres,
        ?string $search,
        string $sort,
        string $direction,
        ?int $etablissementId
    ): array {
        $page = max(1, $page);

        $resultat = Utilisateur::paginate($page, self::PAR_PAGE, $filtres, $search, $sort, $direction, $etablissementId);

        return [
            'utilisateurs' => $resultat['data'],
            'total' => $resultat['total'],
            'page' => $page,
            'parPage' => self::PAR_PAGE,
            'totalPages' => (int) max(1, ceil($resultat['total'] / self::PAR_PAGE)),
        ];
    }

    public static function trouver(int $id): array
    {
        $utilisateur = Utilisateur::findById($id);

        if ($utilisateur === null) {
            throw new InvalidArgumentException('Utilisateur introuvable.');
        }

        return $utilisateur;
    }

    /**
     * @return array<string, string>
     */
    public static function valider(array $donnees, ?int $idExclu = null): array
    {
        $erreurs = [];

        if (trim($donnees['nom'] ?? '') === '') {
            $erreurs['nom'] = 'Le nom est obligatoire.';
        }

        if (trim($donnees['prenom'] ?? '') === '') {
            $erreurs['prenom'] = 'Le prenom est obligatoire.';
        }

        $email = mb_strtolower(trim($donnees['email'] ?? ''));

        if ($email === '') {
            $erreurs['email'] = "L'email professionnel est obligatoire.";
        } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $erreurs['email'] = 'Adresse email invalide.';
        } else {
            $existant = $idExclu === null
                ? Utilisateur::findByEmail($email)
                : Utilisateur::findByEmailAutre($email, $idExclu);

            if ($existant !== null) {
                $erreurs['email'] = 'Cet email est deja utilise.';
            }
        }

        if (empty($donnees['role_id'])) {
            $erreurs['role_id'] = 'Le role est obligatoire.';
        }

        if (empty($donnees['etablissement_id'])) {
            $erreurs['etablissement_id'] = "L'etablissement de rattachement est obligatoire.";
        }

        return $erreurs;
    }

    /**
     * @return array{id: int, mot_de_passe_temporaire: string}
     */
    public static function creer(array $donnees): array
    {
        $motDePasseTemporaire = self::genererMotDePasseTemporaire();

        $prenom = trim($donnees['prenom']);
        $nom = trim($donnees['nom']);

        $id = Utilisateur::create([
            'etablissement_id' => (int) $donnees['etablissement_id'],
            'role_id' => (int) $donnees['role_id'],
            'nom' => $nom,
            'prenom' => $prenom,
            'email' => mb_strtolower(trim($donnees['email'])),
            'telephone' => trim($donnees['telephone'] ?? '') !== '' ? trim($donnees['telephone']) : null,
            'mot_de_passe' => self::hacherMotDePasse($motDePasseTemporaire),
            'statut' => 'actif',
        ]);

        NotificationService::envoyer($id, 'compte_cree', ['prenom' => $prenom, 'nom' => $nom]);

        return ['id' => $id, 'mot_de_passe_temporaire' => $motDePasseTemporaire];
    }

    public static function modifier(int $id, array $donnees): void
    {
        Utilisateur::update($id, [
            'nom' => trim($donnees['nom']),
            'prenom' => trim($donnees['prenom']),
            'email' => mb_strtolower(trim($donnees['email'])),
            'telephone' => trim($donnees['telephone'] ?? '') !== '' ? trim($donnees['telephone']) : null,
            'role_id' => (int) $donnees['role_id'],
            'etablissement_id' => (int) $donnees['etablissement_id'],
        ]);
    }

    /**
     * @throws TransitionInvalideException si l'utilisateur n'est pas dans un statut
     *   permettant la suspension (Workflow Engine, tache 1.5)
     */
    public static function suspendre(int $id, string $motif): void
    {
        $utilisateur = self::trouver($id);
        WorkflowEngine::verifierTransition('utilisateur', $utilisateur['statut'], 'suspendu');
        Utilisateur::updateStatut($id, 'suspendu', $motif);
        self::notifierChangementStatut($utilisateur, 'suspendu');
    }

    /**
     * @throws TransitionInvalideException si l'utilisateur n'est pas dans un statut
     *   permettant la reactivation (Workflow Engine, tache 1.5)
     */
    public static function reactiver(int $id): void
    {
        $utilisateur = self::trouver($id);
        WorkflowEngine::verifierTransition('utilisateur', $utilisateur['statut'], 'actif');
        Utilisateur::updateStatut($id, 'actif', null);
        self::notifierChangementStatut($utilisateur, 'actif');
    }

    /**
     * @throws TransitionInvalideException si l'utilisateur n'est pas dans un statut
     *   permettant la desactivation (Workflow Engine, tache 1.5)
     */
    public static function desactiver(int $id, string $motif): void
    {
        $utilisateur = self::trouver($id);
        WorkflowEngine::verifierTransition('utilisateur', $utilisateur['statut'], 'desactive');
        // Notifier avant le Soft Delete : une fois deleted_at renseigne, l'utilisateur
        // n'est plus trouvable par NotificationService (meme filtre que toutes les lectures).
        self::notifierChangementStatut($utilisateur, 'desactive');
        Utilisateur::softDelete($id, $motif);
    }

    /**
     * @return array{id: int, mot_de_passe_temporaire: string}
     */
    public static function reinitialiserMotDePasse(int $id): array
    {
        $motDePasseTemporaire = self::genererMotDePasseTemporaire();
        Utilisateur::updateMotDePasse($id, self::hacherMotDePasse($motDePasseTemporaire));

        return ['id' => $id, 'mot_de_passe_temporaire' => $motDePasseTemporaire];
    }

    public static function rolesDisponibles(): array
    {
        return Role::lister();
    }

    private static function notifierChangementStatut(array $utilisateur, string $nouveauStatut): void
    {
        NotificationService::envoyer((int) $utilisateur['id'], 'changement_statut_compte', [
            'prenom' => $utilisateur['prenom'],
            'nom' => $utilisateur['nom'],
            'nouveau_statut' => $nouveauStatut,
        ]);
    }

    private static function genererMotDePasseTemporaire(): string
    {
        return bin2hex(random_bytes(6)) . '-' . random_int(10, 99);
    }

    private static function hacherMotDePasse(string $motDePasse): string
    {
        $algorithme = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;

        return password_hash($motDePasse, $algorithme);
    }
}
