<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;
use PDO;

final class Patient
{
    /**
     * Dashboard : nombre de patients actifs de l'etablissement.
     */
    public static function compterActifs(int $etablissementId): int
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT COUNT(*) FROM patients
             WHERE etablissement_id = :etablissement_id AND statut = 'actif' AND deleted_at IS NULL"
        );
        $stmt->execute(['etablissement_id' => $etablissementId]);

        return (int) $stmt->fetchColumn();
    }

    private const SORTABLE_COLUMNS = [
        'nom' => 'nom',
        'date_naissance' => 'date_naissance',
        'date_creation' => 'created_at',
    ];

    public static function paginate(
        int $page,
        int $perPage,
        array $filtres,
        ?string $search,
        string $sort,
        string $direction,
        ?int $etablissementId
    ): array {
        $pdo = Database::getConnection();
        $conditions = ['deleted_at IS NULL'];
        $params = [];

        if ($etablissementId !== null) {
            $conditions[] = 'etablissement_id = :etablissement_id';
            $params['etablissement_id'] = $etablissementId;
        }

        if ($search !== null && trim($search) !== '') {
            // Recherche sur le nom/prenom/telephone/email/numero ET la date de naissance (au format
            // stocke AAAA-MM-JJ comme au format saisi JJ/MM/AAAA), pour retrouver un patient par son
            // identite complete (nom + date de naissance).
            $colonnes = ['nom', 'prenom', 'telephone', 'email', 'numero_patient'];
            $recherches = [];
            foreach ($colonnes as $i => $colonne) {
                $recherches[] = "{$colonne} LIKE :recherche{$i}";
                $params["recherche{$i}"] = '%' . $search . '%';
            }
            $recherches[] = "CONCAT(nom, ' ', prenom) LIKE :recherche_np";
            $params['recherche_np'] = '%' . $search . '%';
            $recherches[] = "date_naissance LIKE :recherche_ddn";
            $params['recherche_ddn'] = '%' . $search . '%';
            $recherches[] = "TO_CHAR(date_naissance, 'DD/MM/YYYY') LIKE :recherche_ddnfr";
            $params['recherche_ddnfr'] = '%' . $search . '%';
            $conditions[] = '(' . implode(' OR ', $recherches) . ')';
        }

        if (!empty($filtres['statut'])) {
            $conditions[] = 'statut = :statut';
            $params['statut'] = $filtres['statut'];
        }

        // Filtre par date de naissance exacte (champ dedie de recherche du patient).
        if (!empty($filtres['date_naissance']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $filtres['date_naissance']) === 1) {
            $conditions[] = 'date_naissance = :filtre_ddn';
            $params['filtre_ddn'] = $filtres['date_naissance'];
        }

        $where = implode(' AND ', $conditions);
        $orderColumn = self::SORTABLE_COLUMNS[$sort] ?? 'nom';
        $orderDirection = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM patients WHERE {$where}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $pdo->prepare(
            "SELECT * FROM patients WHERE {$where} ORDER BY {$orderColumn} {$orderDirection} LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue(':' . $key, $value);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return ['data' => $stmt->fetchAll(), 'total' => $total];
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM patients WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    /**
     * Marque le dossier medical du patient comme etabli (des qu'un medecin cloture une
     * consultation). Sert a signaler au secretaire/medecin les patients "sans dossier".
     */
    public static function marquerDossierComplet(int $id): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE patients SET dossier_medical_complet = 1, updated_at = CURRENT_TIMESTAMP WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
    }

    /**
     * Recherche anti-doublon (3.4.3) : correspondance sur nom+prenom+date de naissance,
     * ou telephone, ou email.
     */
    public static function trouverDoublons(
        string $nom,
        string $prenom,
        string $dateNaissance,
        ?string $telephone,
        ?string $email,
        ?int $excludeId = null
    ): array {
        $conditions = ['deleted_at IS NULL'];
        $sousConditions = ['(nom = :nom AND prenom = :prenom AND date_naissance = :date_naissance)'];
        $params = ['nom' => $nom, 'prenom' => $prenom, 'date_naissance' => $dateNaissance];

        if (!empty($telephone)) {
            $sousConditions[] = 'telephone = :telephone';
            $params['telephone'] = $telephone;
        }

        if (!empty($email)) {
            $sousConditions[] = 'email = :email';
            $params['email'] = $email;
        }

        $conditions[] = '(' . implode(' OR ', $sousConditions) . ')';

        if ($excludeId !== null) {
            $conditions[] = 'id != :exclude_id';
            $params['exclude_id'] = $excludeId;
        }

        $where = implode(' AND ', $conditions);
        $stmt = Database::getConnection()->prepare("SELECT * FROM patients WHERE {$where}");
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO patients
                (etablissement_id, nom, prenom, date_naissance, sexe, adresse, telephone, email, groupe_sanguin, statut)
             VALUES
                (:etablissement_id, :nom, :prenom, :date_naissance, :sexe, :adresse, :telephone, :email, :groupe_sanguin, :statut)'
        );
        $stmt->execute($data);
        $id = (int) $pdo->lastInsertId("patients_id_seq");

        self::assignerNumeroPatient($id);

        return $id;
    }

    /**
     * Portail patient (18/07/2026) : un patient possede un compte portail si mot_de_passe ou google_id
     * est renseigne. Recherche du compte a la connexion par e-mail.
     */
    public static function trouverCompteParEmail(string $email): ?array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT * FROM patients
             WHERE email = :email AND (mot_de_passe IS NOT NULL OR google_id IS NOT NULL)
               AND deleted_at IS NULL
             ORDER BY id LIMIT 1"
        );
        $stmt->execute(['email' => $email]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    /** Recherche d'un patient (dossier) par e-mail, meme sans compte portail (pour lier un compte Google). */
    public static function trouverParEmail(string $email): ?array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM patients WHERE email = :email AND deleted_at IS NULL ORDER BY id LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    /** Rattache un identifiant Google a un patient existant (connexion Google d'un dossier deja cree). */
    public static function lierGoogle(int $id, string $googleId): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE patients SET google_id = :g, auth_provider = COALESCE(auth_provider, 'google'), updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute(['g' => $googleId, 'id' => $id]);
    }

    public static function trouverParGoogleId(string $googleId): ?array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT * FROM patients WHERE google_id = :g AND deleted_at IS NULL LIMIT 1"
        );
        $stmt->execute(['g' => $googleId]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    /** Un compte portail existe-t-il deja pour cet e-mail ? (unicite a l'inscription) */
    public static function compteExistePourEmail(string $email): bool
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT 1 FROM patients
             WHERE email = :email AND (mot_de_passe IS NOT NULL OR google_id IS NOT NULL)
               AND deleted_at IS NULL LIMIT 1"
        );
        $stmt->execute(['email' => $email]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Recherche un DOSSIER patient existant (cree par le personnel) correspondant a l'identite fournie
     * et n'ayant PAS encore de compte portail, pour relier le patient qui se connecte a son dossier
     * medical. Correspondance stricte sur nom + prenom + date de naissance dans l'etablissement.
     */
    public static function trouverDossierSansCompte(string $nom, string $prenom, string $dateNaissance, int $etablissementId): ?array
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT * FROM patients
             WHERE etablissement_id = :e
               AND LOWER(TRIM(nom)) = LOWER(:nom) AND LOWER(TRIM(prenom)) = LOWER(:prenom)
               AND date_naissance = :ddn
               AND mot_de_passe IS NULL AND google_id IS NULL
               AND statut = 'actif' AND deleted_at IS NULL
             ORDER BY id LIMIT 1"
        );
        $stmt->execute(['e' => $etablissementId, 'nom' => trim($nom), 'prenom' => trim($prenom), 'ddn' => $dateNaissance]);
        $resultat = $stmt->fetch();

        return $resultat === false ? null : $resultat;
    }

    /**
     * Rattache des identifiants de connexion (portail) a un dossier patient existant : le compte
     * connecte pointe alors sur le vrai dossier medical (consultations, examens, etc.).
     */
    public static function rattacherCompte(int $id, ?string $motDePasse, string $authProvider, ?string $googleId, string $email, ?string $telephone): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE patients SET
                mot_de_passe = :mdp, auth_provider = :prov, google_id = :gid,
                email = :email, telephone = COALESCE(telephone, :tel),
                compte_actif = 1, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute(['mdp' => $motDePasse, 'prov' => $authProvider, 'gid' => $googleId, 'email' => $email, 'tel' => $telephone, 'id' => $id]);
    }

    /** Cree un patient AVEC compte portail (colonnes d'authentification). Genere le numero patient. */
    public static function creerCompte(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO patients
                (etablissement_id, nom, prenom, date_naissance, sexe, telephone, email, mot_de_passe, auth_provider, google_id, groupe_sanguin, statut, compte_actif)
             VALUES
                (:etablissement_id, :nom, :prenom, :date_naissance, :sexe, :telephone, :email, :mot_de_passe, :auth_provider, :google_id, :groupe_sanguin, :statut, 1)'
        );
        $stmt->execute($data);
        $id = (int) $pdo->lastInsertId("patients_id_seq");

        self::assignerNumeroPatient($id);

        return $id;
    }

    /** Mise a jour par le patient lui-meme (portail) : telephone, date de naissance, groupe sanguin. */
    public static function majContactPortail(int $id, ?string $telephone, string $dateNaissance, string $groupeSanguin): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE patients SET telephone = :tel, date_naissance = :ddn, groupe_sanguin = :groupe, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['tel' => $telephone, 'ddn' => $dateNaissance, 'groupe' => $groupeSanguin, 'id' => $id]);
    }

    public static function enregistrerConnexionPortail(int $id): void
    {
        $stmt = Database::getConnection()->prepare('UPDATE patients SET derniere_connexion = CURRENT_TIMESTAMP WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /** Marque la visite guidee du portail comme vue/ignoree (ne plus l'afficher). */
    public static function marquerOnboardingVu(int $id): void
    {
        $stmt = Database::getConnection()->prepare('UPDATE patients SET onboarding_vu = 1 WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE patients SET
                nom = :nom,
                prenom = :prenom,
                date_naissance = :date_naissance,
                sexe = :sexe,
                adresse = :adresse,
                telephone = :telephone,
                email = :email,
                groupe_sanguin = :groupe_sanguin
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute($data + ['id' => $id]);
    }

    public static function updateStatut(int $id, string $statut): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE patients SET statut = :statut WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['statut' => $statut, 'id' => $id]);
    }

    public static function declarerDeces(int $id, string $dateDeces): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE patients SET statut = 'decede', date_deces = :date_deces WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute(['date_deces' => $dateDeces, 'id' => $id]);
    }

    /**
     * Anonymisation (3.4.16) : ecrase les colonnes P2 identifiantes, conserve les donnees
     * cliniques (deja dans des tables dediees) a des fins statistiques.
     */
    public static function anonymiser(int $id): void
    {
        $stmt = Database::getConnection()->prepare(
            "UPDATE patients SET
                statut = 'anonymise',
                nom = 'ANONYME',
                prenom = 'ANONYME',
                adresse = NULL,
                telephone = NULL,
                email = NULL,
                personne_urgence = NULL,
                telephone_urgence = NULL
             WHERE id = :id AND deleted_at IS NULL"
        );
        $stmt->execute(['id' => $id]);
    }

    public static function reassignerEtablissement(int $id, int $etablissementId): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE patients SET etablissement_id = :etablissement_id WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute(['etablissement_id' => $etablissementId, 'id' => $id]);
    }

    /**
     * Confidentialite avancee (13/07/2026) : verrouille ou deverrouille le dossier.
     * Le referent n'est defini que lorsqu'on verrouille ; le deverrouillage l'efface.
     */
    public static function definirConfidentialite(int $id, bool $confidentiel, ?int $medecinReferentId): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE patients SET confidentiel = :confidentiel, medecin_referent_id = :medecin_referent_id
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute([
            'confidentiel' => $confidentiel ? 1 : 0,
            'medecin_referent_id' => $confidentiel ? $medecinReferentId : null,
            'id' => $id,
        ]);
    }

    private static function assignerNumeroPatient(int $id): void
    {
        $numero = 'PAT-' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
        $stmt = Database::getConnection()->prepare('UPDATE patients SET numero_patient = :numero WHERE id = :id');
        $stmt->execute(['numero' => $numero, 'id' => $id]);
    }
}
