<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\DocumentMedical;
use InvalidArgumentException;
use RuntimeException;

/**
 * Regles metier du module Documents du patient / GED (3.4.11). Donnee P3 : le contenu du
 * fichier lui-meme est chiffre au repos (SECURITY.md 6.2, 7.3), pas seulement des colonnes
 * texte comme pour les allergies/antecedents (2.2).
 */
final class DocumentMedicalService
{
    private const CATEGORIES = ['administratif', 'medical', 'biologique', 'imagerie', 'financier', 'personnalise'];
    private const CONFIDENTIALITES = ['public_interne', 'restreint', 'medical_sensible', 'tres_confidentiel'];

    // Perimetre "de base" (voir DATABASE_SCHEMA.md table 20) : PDF/JPEG/PNG uniquement,
    // memes formats que l'exemple de reference SECURITY.md 7.3. Type MIME reel (finfo),
    // jamais l'extension declaree ni le Content-Type envoye par le navigateur.
    private const MIMES_AUTORISES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    private const TAILLE_MAX_OCTETS = 10 * 1024 * 1024; // 10 Mo, meme limite que l'exemple SECURITY.md 7.3

    public static function listerPourPatient(int $patientId): array
    {
        return DocumentMedical::listerPourPatient($patientId);
    }

    public static function trouver(int $id): array
    {
        $document = DocumentMedical::find($id);

        if ($document === null) {
            throw new InvalidArgumentException('Document introuvable.');
        }

        return $document;
    }

    /**
     * @return array<string, string>
     */
    public static function valider(array $donnees): array
    {
        $erreurs = [];

        if (trim($donnees['titre'] ?? '') === '') {
            $erreurs['titre'] = 'Le nom du document est obligatoire.';
        }

        if (!in_array($donnees['categorie'] ?? '', self::CATEGORIES, true)) {
            $erreurs['categorie'] = 'La categorie est obligatoire.';
        }

        if (trim($donnees['date_document'] ?? '') === '') {
            $erreurs['date_document'] = 'La date est obligatoire.';
        }

        if (
            trim($donnees['niveau_confidentialite'] ?? '') !== ''
            && !in_array($donnees['niveau_confidentialite'], self::CONFIDENTIALITES, true)
        ) {
            $erreurs['niveau_confidentialite'] = 'Niveau de confidentialite invalide.';
        }

        return $erreurs;
    }

    /**
     * Valide le fichier televerse independamment des autres champs du formulaire
     * (SECURITY.md 7.3) : erreur d'upload, taille, puis type MIME reel via finfo.
     */
    public static function validerFichier(?array $fichier): ?string
    {
        if ($fichier === null || ($fichier['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return 'Le fichier est obligatoire.';
        }

        if ($fichier['error'] !== UPLOAD_ERR_OK) {
            return 'Echec du televersement du fichier.';
        }

        if (!is_uploaded_file($fichier['tmp_name'])) {
            return 'Fichier invalide.';
        }

        if ($fichier['size'] > self::TAILLE_MAX_OCTETS) {
            return 'Le fichier depasse la taille maximale autorisee (10 Mo).';
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $fichier['tmp_name']);
        finfo_close($finfo);

        if (!array_key_exists($mime, self::MIMES_AUTORISES)) {
            return 'Type de fichier non autorise (PDF, JPEG ou PNG uniquement).';
        }

        return null;
    }

    public static function creer(int $patientId, array $donnees, array $fichier, int $auteurId, int $etablissementId): int
    {
        [$nomStockage, $mime, $taille, $hash] = self::stocker($fichier);

        return DocumentMedical::create([
            'patient_id' => $patientId,
            'categorie' => $donnees['categorie'],
            'titre' => trim($donnees['titre']),
            'description' => trim($donnees['description'] ?? '') !== '' ? trim($donnees['description']) : null,
            'module_origine' => 'manuel',
            'auteur_id' => $auteurId,
            'etablissement_id' => $etablissementId,
            'date_document' => $donnees['date_document'],
            'heure' => trim($donnees['heure'] ?? '') !== '' ? $donnees['heure'] : null,
            'statut' => 'actif',
            'commentaires' => trim($donnees['commentaires'] ?? '') !== '' ? trim($donnees['commentaires']) : null,
            'mots_cles' => trim($donnees['mots_cles'] ?? '') !== '' ? trim($donnees['mots_cles']) : null,
            'niveau_confidentialite' => trim($donnees['niveau_confidentialite'] ?? '') !== '' ? $donnees['niveau_confidentialite'] : 'restreint',
            'nom_fichier_original' => basename($fichier['name']),
            'nom_fichier_stockage' => $nomStockage,
            'type_mime' => $mime,
            'taille_octets' => $taille,
            'hash_sha256' => $hash,
        ]);
    }

    /**
     * Enregistre un document a partir d'un contenu binaire genere par l'application (ex. certificat
     * de deces PDF #15), sans passer par un upload. Meme stockage chiffre que creer.
     *
     * @param array<string, mixed> $meta categorie, date_document, niveau_confidentialite, module_origine, description
     */
    public static function creerDepuisContenu(int $patientId, string $contenu, string $mime, string $extension, string $titre, array $meta, int $auteurId, int $etablissementId): int
    {
        [$nomStockage, $taille, $hash] = self::ecrireContenu($contenu, $extension);

        return DocumentMedical::create([
            'patient_id' => $patientId,
            'categorie' => $meta['categorie'] ?? 'administratif',
            'titre' => $titre,
            'description' => $meta['description'] ?? null,
            'module_origine' => $meta['module_origine'] ?? 'systeme',
            'auteur_id' => $auteurId,
            'etablissement_id' => $etablissementId,
            'date_document' => $meta['date_document'] ?? date('Y-m-d'),
            'heure' => date('H:i:s'),
            'statut' => 'actif',
            'commentaires' => $meta['commentaires'] ?? null,
            'mots_cles' => $meta['mots_cles'] ?? null,
            'niveau_confidentialite' => $meta['niveau_confidentialite'] ?? 'restreint',
            'nom_fichier_original' => $titre . '.' . $extension,
            'nom_fichier_stockage' => $nomStockage,
            'type_mime' => $mime,
            'taille_octets' => $taille,
            'hash_sha256' => $hash,
        ]);
    }

    /**
     * Chiffre et ecrit un contenu binaire dans le repertoire de stockage.
     *
     * @return array{0: string, 1: int, 2: string} nom de stockage, taille, hash
     */
    private static function ecrireContenu(string $contenu, string $extension): array
    {
        $hash = hash('sha256', $contenu);
        $nomStockage = bin2hex(random_bytes(16)) . '.' . preg_replace('/[^a-z0-9]/i', '', $extension);
        $repertoire = self::repertoireStockage();

        if (!is_dir($repertoire) && !mkdir($repertoire, 0750, true) && !is_dir($repertoire)) {
            throw new RuntimeException('Impossible de creer le repertoire de stockage des documents.');
        }

        if (file_put_contents($repertoire . '/' . $nomStockage, EncryptionService::encrypt($contenu)) === false) {
            throw new RuntimeException('Impossible d\'ecrire le fichier chiffre sur le disque.');
        }

        return [$nomStockage, strlen($contenu), $hash];
    }

    public static function modifier(int $id, array $donnees): void
    {
        DocumentMedical::update($id, [
            'categorie' => $donnees['categorie'],
            'titre' => trim($donnees['titre']),
            'description' => trim($donnees['description'] ?? '') !== '' ? trim($donnees['description']) : null,
            'date_document' => $donnees['date_document'],
            'heure' => trim($donnees['heure'] ?? '') !== '' ? $donnees['heure'] : null,
            'commentaires' => trim($donnees['commentaires'] ?? '') !== '' ? trim($donnees['commentaires']) : null,
            'mots_cles' => trim($donnees['mots_cles'] ?? '') !== '' ? trim($donnees['mots_cles']) : null,
            'niveau_confidentialite' => trim($donnees['niveau_confidentialite'] ?? '') !== '' ? $donnees['niveau_confidentialite'] : 'restreint',
        ]);
    }

    /**
     * @throws TransitionInvalideException
     */
    public static function archiver(int $id): void
    {
        $document = self::trouver($id);
        WorkflowEngine::verifierTransition('document', $document['statut'], 'archive');
        DocumentMedical::updateStatut($id, 'archive');
    }

    /**
     * Dechiffre et retourne le contenu binaire du fichier, pour telechargement uniquement
     * (SECURITY.md 7.3 : jamais de lien direct, toujours servi par un controleur qui a deja
     * revalide RBAC/IDOR avant d'appeler cette methode).
     */
    public static function contenuDechiffre(array $document): string
    {
        $chemin = self::repertoireStockage() . '/' . $document['nom_fichier_stockage'];

        $contenuChiffre = file_get_contents($chemin);

        if ($contenuChiffre === false) {
            throw new RuntimeException('Fichier introuvable sur le disque.');
        }

        return EncryptionService::decrypt($contenuChiffre);
    }

    /**
     * @return array{0: string, 1: string, 2: int, 3: string} nom de stockage, mime, taille, hash
     */
    private static function stocker(array $fichier): array
    {
        $contenu = file_get_contents($fichier['tmp_name']);

        if ($contenu === false) {
            throw new RuntimeException('Impossible de lire le fichier televerse.');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $fichier['tmp_name']);
        finfo_close($finfo);

        $hash = hash('sha256', $contenu);
        $extension = self::MIMES_AUTORISES[$mime] ?? 'bin';
        $nomStockage = bin2hex(random_bytes(16)) . '.' . $extension;

        $repertoire = self::repertoireStockage();

        if (!is_dir($repertoire) && !mkdir($repertoire, 0750, true) && !is_dir($repertoire)) {
            throw new RuntimeException('Impossible de creer le repertoire de stockage des documents.');
        }

        $chiffre = EncryptionService::encrypt($contenu);

        if (file_put_contents($repertoire . '/' . $nomStockage, $chiffre) === false) {
            throw new RuntimeException('Impossible d\'ecrire le fichier chiffre sur le disque.');
        }

        return [$nomStockage, $mime, strlen($contenu), $hash];
    }

    private static function repertoireStockage(): string
    {
        return SGES_ROOT . '/backend/storage/uploads/documents';
    }
}
