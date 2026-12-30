<?php

declare(strict_types=1);

function base_path(): string
{
    return defined('BASE_PATH') ? BASE_PATH : '';
}

function asset(string $path): string
{
    $chemin = ltrim($path, '/');
    $fichier = SGES_ROOT . '/frontend/public/assets/' . $chemin;
    $staticBase = rtrim(trim((string) ($_ENV['SGES_FRONTEND_STATIC_URL'] ?? '')), '/');

    // Cache-busting : la version suit la date de modification du fichier, ainsi
    // toute mise a jour CSS/JS est immediatement visible sans vider le cache.
    $version = is_file($fichier) ? (string) filemtime($fichier) : '1';

    if ($staticBase !== '') {
        return $staticBase . '/assets/' . $chemin . '?v=' . $version;
    }

    return base_path() . '/assets/' . $chemin . '?v=' . $version;
}

function url(string $path = '/'): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(?string $token): bool
{
    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Icone Lucide inline (charte §2 : SVG trait fin 1.75, 18-20px, bibliotheque officielle).
 * Centralise les traces pour que toutes les vues partagent les memes icones.
 */
function sges_icone(string $nom, int $taille = 18): string
{
    static $traces = [
        'oeil' => '<path d="M2.06 12.35a1 1 0 0 1 0-.7C3.42 8.1 7.22 5 12 5s8.58 3.1 9.94 6.65a1 1 0 0 1 0 .7C20.58 15.9 16.78 19 12 19s-8.58-3.1-9.94-6.65Z"/><circle cx="12" cy="12" r="3"/>',
        'crayon' => '<path d="M17 3a2.83 2.83 0 0 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>',
        'corbeille' => '<path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'moins' => '<path d="M5 12h14"/>',
        'recherche' => '<circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>',
        'retour' => '<path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/>',
        'chevron-droite' => '<path d="M9 18l6-6-6-6"/>',
        'chevron-gauche' => '<path d="M15 18l-6-6 6-6"/>',
        'chevron-bas' => '<path d="M6 9l6 6 6-6"/>',
        'telecharger' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="M7 10l5 5 5-5"/><path d="M12 15V3"/>',
        'imprimer' => '<path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8" rx="1"/>',
        'calendrier' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
        'horloge' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/>',
        'utilisateur' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'utilisateur-plus' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6"/><path d="M22 11h-6"/>',
        'alerte' => '<path d="M21.73 18l-8-14a2 2 0 0 0-3.46 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3Z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
        'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
        'coche' => '<path d="M20 6L9 17l-5-5"/>',
        'croix' => '<path d="M18 6L6 18M6 6l12 12"/>',
        'fichier' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/>',
        'stethoscope' => '<path d="M8 15a6 6 0 0 0 12 0v-3"/><path d="M11 3a2 2 0 0 0-2 2v5a4 4 0 0 0 8 0V5a2 2 0 0 0-2-2"/><circle cx="20" cy="10" r="2"/>',
        'etoile' => '<path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>',
        'pilule' => '<path d="M10.5 20.5L3.5 13.5a4.95 4.95 0 0 1 7-7l7 7a4.95 4.95 0 0 1-7 7Z"/><path d="M8.5 8.5l7 7"/>',
        'transfert' => '<path d="M17 3l4 4-4 4"/><path d="M21 7H9"/><path d="M7 21l-4-4 4-4"/><path d="M3 17h12"/>',
        'coeur-pouls' => '<path d="M19.5 12.57L12 20l-7.5-7.43A5 5 0 1 1 12 6.01a5 5 0 1 1 7.5 6.56"/><path d="M3.22 12H9.5l1.5-3 2 5 1.5-2h4.78"/>',
        'carte' => '<rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/>',
        'qr' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM21 14v3M14 21h3M21 21h.01"/>',
        'bouclier' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/>',
        'archive' => '<rect x="2" y="3" width="20" height="5" rx="1"/><path d="M4 8v11a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8"/><path d="M10 12h4"/>',
        'rotation' => '<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>',
        'lien-externe' => '<path d="M15 3h6v6"/><path d="M10 14L21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>',
        'filtre' => '<path d="M3 6h18"/><path d="M7 12h10"/><path d="M10 18h4"/>',
        'graphique' => '<path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/>',
        'batiment' => '<path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M12 9v4M10 11h4"/><path d="M9 21v-4h6v4"/>',
        'cloche' => '<path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>',
        'envoyer' => '<path d="M22 2L11 13"/><path d="M22 2l-7 20-4-9-9-4Z"/>',
        'pause' => '<rect x="14" y="4" width="4" height="16" rx="1"/><rect x="6" y="4" width="4" height="16" rx="1"/>',
        'lecture' => '<polygon points="6 3 20 12 6 21 6 3"/>',
        'liste' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'fusion' => '<path d="M6 3v6a6 6 0 0 0 6 6 6 6 0 0 1 6 6"/><path d="M18 3v6a6 6 0 0 1-1.5 3.95"/><path d="M15 18l3 3 3-3"/>',
        'seringue' => '<path d="M18 2l4 4"/><path d="M17 7l3-3"/><path d="M19 9L8.7 19.3a2.4 2.4 0 0 1-3.4 0L4 18a2.4 2.4 0 0 1 0-3.4L14.3 4.3"/><path d="M9 11l4 4"/><path d="M5 19l-3 3"/>',
        'presse-papiers' => '<rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M9 12h6M9 16h4"/>',
        'cadenas' => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
        'lit' => '<path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/>',
        'cadenas-ouvert' => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/>',
    ];

    $trace = $traces[$nom] ?? $traces['info'];

    return sprintf(
        '<svg width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
        . ' stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%2$s</svg>',
        $taille,
        $trace
    );
}

/**
 * Patient connecte au portail (realm patient), charge depuis la base — ou null si aucun patient
 * n'est connecte. Met a jour au passage le nom complet garde en session, afin qu'un changement de
 * nom dans le dossier se reflete immediatement dans l'interface (menu, sidebar) sans reconnexion.
 * Resultat mis en cache pour la duree de la requete.
 *
 * @return array<string, mixed>|null
 */
function patient_connecte(): ?array
{
    static $charge = false;
    static $cache = null;

    if ($charge) {
        return $cache;
    }
    $charge = true;

    if (empty($_SESSION['patient_id'])) {
        return $cache = null;
    }

    $cache = \App\Models\Patient::find((int) $_SESSION['patient_id']);
    if ($cache !== null) {
        $nom = trim((string) (($cache['prenom'] ?? '') . ' ' . ($cache['nom'] ?? '')));
        if ($nom !== '') {
            $_SESSION['patient_nom_complet'] = $nom;
        }
    }

    return $cache;
}
