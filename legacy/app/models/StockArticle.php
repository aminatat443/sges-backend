<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Database;
use PDO;

/**
 * Article de stock quantifiable : medicament de pharmacie ou consommable (#10).
 * Les entrees/sorties passent par enregistrerMouvement() qui met a jour la quantite
 * dans une transaction pour garantir la coherence stock <-> journal.
 */
final class StockArticle
{
    public const CATEGORIES = ['medicament' => 'Medicament', 'consommable' => 'Consommable'];

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function listerPourEtablissement(int $etablissementId, ?string $categorie = null, ?string $recherche = null): array
    {
        $conditions = ['etablissement_id = :e', 'deleted_at IS NULL', "statut = 'actif'"];
        $params = ['e' => $etablissementId];

        if ($categorie !== null && isset(self::CATEGORIES[$categorie])) {
            $conditions[] = 'categorie = :c';
            $params['c'] = $categorie;
        }
        if ($recherche !== null && trim($recherche) !== '') {
            $conditions[] = '(nom LIKE :q OR code LIKE :q2)';
            $params['q'] = '%' . $recherche . '%';
            $params['q2'] = '%' . $recherche . '%';
        }

        $stmt = Database::getConnection()->prepare(
            'SELECT * FROM stock_articles WHERE ' . implode(' AND ', $conditions) . ' ORDER BY nom ASC'
        );
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::getConnection()->prepare('SELECT * FROM stock_articles WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
        $resultat = $stmt->fetch(PDO::FETCH_ASSOC);

        return $resultat === false ? null : $resultat;
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO stock_articles (etablissement_id, categorie, nom, code, unite, quantite, seuil_alerte)
             VALUES (:etablissement_id, :categorie, :nom, :code, :unite, :quantite, :seuil_alerte)'
        );
        $stmt->execute($data);

        return (int) $pdo->lastInsertId("stock_articles_id_seq");
    }

    public static function update(int $id, array $data): void
    {
        $stmt = Database::getConnection()->prepare(
            'UPDATE stock_articles SET categorie = :categorie, nom = :nom, code = :code,
                    unite = :unite, seuil_alerte = :seuil_alerte
             WHERE id = :id AND deleted_at IS NULL'
        );
        $stmt->execute($data + ['id' => $id]);
    }

    public static function archiver(int $id): void
    {
        $stmt = Database::getConnection()->prepare('UPDATE stock_articles SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id AND deleted_at IS NULL');
        $stmt->execute(['id' => $id]);
    }

    /**
     * Enregistre une entree ou une sortie et ajuste la quantite de maniere atomique.
     * Refuse une sortie superieure au stock disponible.
     */
    public static function enregistrerMouvement(int $articleId, int $etablissementId, string $type, int $quantite, ?string $motif, ?int $utilisateurId): bool
    {
        $pdo = Database::getConnection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT quantite FROM stock_articles WHERE id = :id AND etablissement_id = :e AND deleted_at IS NULL FOR UPDATE');
            $stmt->execute(['id' => $articleId, 'e' => $etablissementId]);
            $ligne = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($ligne === false) {
                $pdo->rollBack();
                return false;
            }

            $nouvelleQuantite = $type === 'entree' ? (int) $ligne['quantite'] + $quantite : (int) $ligne['quantite'] - $quantite;
            if ($nouvelleQuantite < 0) {
                $pdo->rollBack();
                return false;
            }

            $pdo->prepare('UPDATE stock_articles SET quantite = :q WHERE id = :id')
                ->execute(['q' => $nouvelleQuantite, 'id' => $articleId]);
            $pdo->prepare(
                'INSERT INTO mouvements_stock (article_id, etablissement_id, type, quantite, motif, utilisateur_id)
                 VALUES (:a, :e, :t, :q, :m, :u)'
            )->execute(['a' => $articleId, 'e' => $etablissementId, 't' => $type, 'q' => $quantite, 'm' => $motif, 'u' => $utilisateurId]);

            $pdo->commit();

            return true;
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function historiqueMouvements(int $articleId, int $limite = 20): array
    {
        $stmt = Database::getConnection()->prepare(
            'SELECT m.*, u.nom AS utilisateur_nom, u.prenom AS utilisateur_prenom
             FROM mouvements_stock m
             LEFT JOIN utilisateurs u ON u.id = m.utilisateur_id
             WHERE m.article_id = :a
             ORDER BY m.created_at DESC
             LIMIT ' . (int) $limite
        );
        $stmt->execute(['a' => $articleId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function compterAlertes(int $etablissementId): int
    {
        $stmt = Database::getConnection()->prepare(
            "SELECT COUNT(*) FROM stock_articles
             WHERE etablissement_id = :e AND deleted_at IS NULL AND statut = 'actif' AND quantite <= seuil_alerte"
        );
        $stmt->execute(['e' => $etablissementId]);

        return (int) $stmt->fetchColumn();
    }
}
