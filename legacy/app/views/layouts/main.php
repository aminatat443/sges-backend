<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($titre ?? 'CHU Novacare') ?></title>
  <link rel="icon" href="<?= e(asset('images/icon-192.png')) ?>" type="image/png" sizes="192x192">
  <script>
    // Applique le theme memorise avant le premier rendu (aucun flash de theme).
    (function () {
      try {
        if (localStorage.getItem('sges-theme') === 'dark') {
          document.documentElement.setAttribute('data-theme', 'dark');
        }
      } catch (e) { /* stockage indisponible : theme clair par defaut */ }
    })();
  </script>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="preconnect" href="https://cdn.jsdelivr.net">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

  <link href="<?= e(asset('css/variables.css')) ?>" rel="stylesheet">
  <link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet">
</head>
<body>
  <?php if (!empty($_SESSION['utilisateur_id'])): ?>
    <?php
    $roleIdNav = (int) ($_SESSION['role_id'] ?? 0);
    $notificationsNonLues = \App\Models\Notification::compterNonLues((int) $_SESSION['utilisateur_id']);

    // Chemin courant relatif a la racine de l'application (pour l'etat actif du menu).
    $baseNav = rtrim((string) parse_url(url('/'), PHP_URL_PATH), '/');
    $cheminNav = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if ($baseNav !== '' && str_starts_with($cheminNav, $baseNav)) {
        $cheminNav = substr($cheminNav, strlen($baseNav));
    }
    $cheminNav = '/' . ltrim($cheminNav, '/');

    // Icones SVG inline (DS 6.12) : trait outline 1.75, 18px.
    $iconesNav = [
        'dashboard' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/></svg>',
        'patients' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6"/><path d="M22 11h-6"/></svg>',
        'rdv' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>',
        'salle' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 3"/></svg>',
        'attente' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16M4 12h10M4 18h7"/></svg>',
        'consultations' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M4.8 2.3A.3.3 0 1 0 5 2.8a.3.3 0 0 0-.2-.5"/><path d="M8 15a6 6 0 0 0 12 0v-3"/><path d="M11 3a2 2 0 0 0-2 2v5a4 4 0 0 0 8 0V5a2 2 0 0 0-2-2"/><circle cx="20" cy="10" r="2"/></svg>',
        'ordonnances' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M9 13h6M12 10v6"/></svg>',
        'medicaments' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="8" width="18" height="13" rx="2"/><path d="M8 8V6a4 4 0 0 1 8 0v2"/><path d="M12 12v5M9.5 14.5h5"/></svg>',
        'agenda' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M8 2v4M16 2v4M3 10h18M8 14h3M8 18h6"/></svg>',
        'planning' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M3 10h18M8 2v4M16 2v4M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h.01"/></svg>',
        'stock' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="M3.27 6.96 12 12.01l8.73-5.05M12 22.08V12"/></svg>',
        'equipements' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>',
        'bloc' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M14.5 3.5 21 10l-9.5 9.5a2.12 2.12 0 0 1-3-3z"/><path d="M11 6 3.5 13.5a2.12 2.12 0 0 0 0 3l1 1"/><path d="m14 13-3 3"/></svg>',
        'examens' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12h4l2 5 4-12 2 7h6"/></svg>',
        'transferts' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M17 3l4 4-4 4"/><path d="M21 7H9"/><path d="M7 21l-4-4 4-4"/><path d="M3 17h12"/></svg>',
        'hospitalisations' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M2 4v16"/><path d="M2 8h18a2 2 0 0 1 2 2v10"/><path d="M2 17h20"/><path d="M6 8v9"/></svg>',
        'urgences' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>',
        'traitements' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M8.5 14h2l1.5-3 2 5 1.5-2h2"/></svg>',
        'tickets' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M2 9V7a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v2a2 2 0 0 0 0 4v2a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2v-2a2 2 0 0 0 0-4z"/><path d="M13 5v14"/></svg>',
        'validation' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>',
        'services' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M12 8v8M8 12h8"/></svg>',
        'utilisateurs' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>',
        'etablissements' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M12 9v4M10 11h4"/><path d="M9 21v-4h6v4"/></svg>',
        'notifications' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>',
        'compte' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="10" r="3"/><path d="M6.5 19a5.5 5.5 0 0 1 11 0"/></svg>',
        'activite' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>',
        // Activite secretaire (consultations + RV du mois) : graphique en barres, distinct de l'icone Examens.
        'activite_mois' => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>',
    ];

    $peut = static fn (string $module): bool => \App\Models\MatriceRbac::estAutorise($roleIdNav, $module, 'view');
    $peutFaire = static fn (string $module, string $action): bool => \App\Models\MatriceRbac::estAutorise($roleIdNav, $module, $action);

    // "Traitement" fusionne les anciens menus "Soins du jour" (vue d'execution des soignants)
    // et "Traitements" (liste de prescription) en une seule entree (15/07/2026). Les soignants
    // d'execution atterrissent sur leur journee de soins, les autres roles sur la liste ;
    // le 5e element surligne l'entree sur les deux chemins (/soins et /traitements).
    // Rappels de role pour la visibilite du menu par profil (16/07/2026, retours utilisateur).
    $roleCourant = $_SESSION['role'] ?? '';
    $estMedecinRole = in_array($roleCourant, ['medecin', 'medecin_specialiste', 'interne'], true);
    $estInterneRole = $roleCourant === 'interne';
    $estChirurgienRole = $roleCourant === 'chirurgien';
    $estInfirmierRole = in_array($roleCourant, ['infirmier', 'infirmier_chef', 'infirmier_urgentiste', 'sage_femme'], true);
    $estSecretaireRole = in_array($roleCourant, ['secretaire', 'agent_accueil'], true);
    $estUrgentisteRole = in_array($roleCourant, ['urgentiste', 'infirmier_urgentiste'], true);
    $estAdminRole = in_array($roleCourant, ['administrateur_etablissement', 'super_administrateur', 'directeur'], true);
    $estCaissierRole = $roleCourant === 'caissier';
    $estSoignantExecutant = $estInfirmierRole;

    // [libelle, chemin, cle icone, visible, (chemins actifs additionnels)] - filtre par RBAC +
    // regles de visibilite par role. Le controleur reste le garde reel des acces.
    $navPrincipale = [
        ['Dashboard', '/dashboard', 'dashboard', true],
        // 2e dashboard du chirurgien : indicateurs/cartes deplaces hors de l'accueil (banniere + planning).
        ['Activite', '/synthese', 'activite', $estChirurgienRole],
        // Patients : masque pour le caissier (guichetier comptable) - il encaisse d'apres le resume
        // de consultation envoye par le secretariat, sans acceder aux dossiers patients (17/07/2026).
        ['Patients', '/patients', 'patients', $peut('patients') && !$estCaissierRole],
        ['Tickets', '/tickets', 'tickets', $peut('tickets') && !$estCaissierRole],
        ['Gestion financiere', '/caisse/finances', 'activite', $peut('tickets')],
        // Rendez-vous integre desormais la liste d'attente (plus de menu separe). L'interne n'a
        // pas de rendez-vous : il ne traite que les consultations que le generaliste lui affecte.
        ['Rendez-vous', '/rendez-vous', 'rdv', $peut('rendez_vous') && !$estInterneRole && !$estUrgentisteRole],
        // Planning de la semaine : agenda personnel (medecin/chirurgien) ou de tous les praticiens (admin).
        // Retire du secretaire (17/07/2026) : il passe par "Agenda" pour gerer les rendez-vous des professionnels.
        ['Planning', '/planning', 'planning', $peut('rendez_vous') && !$estInterneRole && ($estMedecinRole || $estChirurgienRole || $estAdminRole)],
        // Salle d'attente : masquee pour secretaire, chirurgien, infirmier et interne.
        ['Salle d\'attente', '/salle-attente', 'salle', $peut('rendez_vous') && !$estSecretaireRole && !$estChirurgienRole && !$estInfirmierRole && !$estInterneRole && !$estUrgentisteRole],
        // Bloc operatoire : chef de chirurgie, major de bloc, infirmier de bloc, admins (RBAC).
        ['Bloc operatoire', '/bloc', 'bloc', $peut('bloc_operatoire')],
        // Operations effectuees du mois + comptes-rendus (PDF telechargeables).
        ['Operations effectuees', '/bloc/effectuees', 'examens', $peut('bloc_operatoire')],
        ['Consultations', '/consultations', 'consultations', $peut('consultations') && !$estUrgentisteRole],
        // Suivi secretaire : activite du mois (consultations + rendez-vous, avec selecteur de mois et filtre).
        ['Activite', '/activite', 'activite_mois', $peut('consultations') && $estSecretaireRole],
        // Module Examens / Imagerie (Lot B) : prescripteur (mes examens), secretaire (planning),
        // laborantin / radiologue (examens a realiser de leur service).
        ['Mes examens', '/examens/mes-examens', 'examens', $peutFaire('examens', 'create')],
        ['Planning examens', '/examens/planning', 'examens', $peutFaire('examens', 'planifier')],
        ['Examens a realiser', '/examens/travail', 'examens', $peutFaire('examens', 'realiser')],
        ['Validation DPU', '/fann/validation', 'validation', in_array($roleCourant, ['medecin', 'medecin_specialiste', 'chirurgien', 'administrateur_etablissement', 'super_administrateur'], true)],
        // Urgences : uniquement pour les roles urgentistes (et l'administration).
        // Urgences : le cockpit complet est desormais sur le dashboard du medecin/infirmier urgentiste
        // (17/07/2026), l'entree de menu ne reste donc que pour l'administration (supervision).
        ['Urgences', '/urgences', 'urgences', $peut('urgences') && $estAdminRole],
        // SAMU : situation temps reel des urgences (lits dispo, saturation) par etablissement.
        ['Situation urgences (SAMU)', '/samu', 'coeur-pouls', $peut('samu')],
        // Lits : masque pour medecin, chirurgien et secretaire (reste pour les infirmiers + admin).
        // Lits : masque aussi pour le MEDECIN urgentiste (mais garde pour l'infirmier urgentiste qui organise les lits d'urgence).
        ['Lits', '/hospitalisations', 'hospitalisations', $peut('hospitalisations') && !$estMedecinRole && !$estChirurgienRole && !$estSecretaireRole && $roleCourant !== 'urgentiste'],
        // Hospitalisation : pour tout medecin (tous services), la liste de SES patients hospitalises.
        ['Hospitalisation', '/mes-hospitalisations', 'hospitalisations', $peut('hospitalisations') && in_array($roleCourant, ['medecin', 'medecin_specialiste', 'chirurgien', 'urgentiste', 'sage_femme'], true)],
        // Traitement : masque pour le secretaire.
        ['Traitement', $estSoignantExecutant ? '/soins' : '/traitements', 'traitements', $peut('traitements') && !$estSecretaireRole, ['/soins', '/traitements']],
        ['Medicaments', '/referentiel-medicaments', 'medicaments', $peut('referentiel_medicaments')],
        // Module Pharmacie / Stock & Equipements (gestionnaire de stock + pharmacien).
        ['Stock & pharmacie', '/stock', 'stock', $peut('stock')],
        ['Equipements', '/equipements', 'equipements', $peut('equipements')],
        // Agenda : reserve au secretaire medical et a l'agent d'accueil, seuls a gerer l'agenda des
        // professionnels (17/07/2026, demande utilisateur). Retire de TOUS les autres roles (infirmier,
        // administration, medecins/chirurgiens - qui disposent de leur "Planning" personnel - et interne).
        ['Agenda', '/agenda/ressources', 'agenda', $peut('ressources_planifiables') && $estSecretaireRole],
        // Transferts : masque pour secretaire et chirurgien.
        ['Transferts', '/transferts', 'transferts', $peut('transferts') && !$estSecretaireRole && !$estChirurgienRole && !$estUrgentisteRole],
    ];

    $navAdministration = [
        ['Services', '/services', 'services', $peut('services')],
        ['Quotas consultations', '/quotas', 'tickets', $peut('services')],
        ['Utilisateurs', '/utilisateurs', 'utilisateurs', $peut('utilisateurs')],
        ['Demandes de compte', '/compte/demandes', 'utilisateurs', $estAdminRole],
        ['Etablissements', '/etablissements', 'etablissements', $peut('etablissements')],
        // Notifications et « Mon compte » ne sont PLUS dans la sidebar : ils sont accessibles en haut a
        // droite (cloche de notifications + menu profil). La section Administration ne s'affiche donc que
        // pour les roles disposant d'items d'administration (elle est masquee pour le personnel medical,
        // le secretaire et le caissier).
    ];

    $estActif = static function (string $chemin, array $cheminsAdditionnels = []) use ($cheminNav): bool {
        foreach (array_merge([$chemin], $cheminsAdditionnels) as $cheminCandidat) {
            if ($cheminCandidat === '/') {
                if ($cheminNav === '/') {
                    return true;
                }
                continue;
            }
            if ($cheminNav === $cheminCandidat || str_starts_with($cheminNav, $cheminCandidat . '/')) {
                return true;
            }
        }

        return false;
    };

    $initiales = strtoupper(mb_substr(trim($_SESSION['nom_complet'] ?? '?'), 0, 1));

    // Etablissement de l'utilisateur (menu profil + bandeau haut du dashboard, charte §3).
    $etablissementNomNav = null;
    if (!empty($_SESSION['etablissement_id'])) {
        $etablissementNav = \App\Models\Etablissement::find((int) $_SESSION['etablissement_id']);
        $etablissementNomNav = $etablissementNav['nom'] ?? null;
    }

    // Logo SGES : fichier depose dans public/assets/images/ (logo.svg/png/webp/jpg) sinon monogramme « S ».
    $dossierLogos = SGES_ROOT . '/frontend/public/assets/images/';
    $fichierLogo = null;
    foreach (['logo.svg', 'logo.png', 'logo.webp', 'logo.jpg', 'logo.jpeg'] as $candidatLogo) {
        if (is_file($dossierLogos . $candidatLogo)) { $fichierLogo = $candidatLogo; break; }
    }
    if ($fichierLogo === null && trim((string) ($_ENV['SGES_FRONTEND_STATIC_URL'] ?? '')) !== '') {
        $fichierLogo = 'logo.svg';
    }

    // Fil d'ariane (charte §3) : Accueil > Section > Page courante.
    $filAriane = [['Accueil', url('/dashboard')]];
    if ($cheminNav !== '/') {
        $sectionCourante = null;
        foreach (array_merge($navPrincipale, $navAdministration) as [$libelleFil, $cheminFil]) {
            if ($cheminFil !== '/' && ($cheminNav === $cheminFil || str_starts_with($cheminNav, $cheminFil . '/'))) {
                $sectionCourante = [$libelleFil, $cheminFil];
                break;
            }
        }
        if ($sectionCourante !== null) {
            $estSousPage = $cheminNav !== $sectionCourante[1];
            $filAriane[] = [$sectionCourante[0], $estSousPage ? url($sectionCourante[1]) : null];
            if ($estSousPage && !empty($titre) && $titre !== $sectionCourante[0]) {
                $filAriane[] = [$titre, null];
            }
        } elseif (!empty($titre)) {
            $filAriane[] = [$titre, null];
        }
    }
    ?>
    <div class="sges-shell" id="sges-shell">
      <aside class="sges-sidebar">
        <a href="<?= e(url('/dashboard')) ?>" class="sges-sidebar-brand">
          <?php if ($fichierLogo !== null): ?>
            <img src="<?= e(asset('images/' . $fichierLogo)) ?>" alt="Logo CHU Novacare" class="sges-sidebar-logo-img">
          <?php else: ?>
            <span class="sges-logo">F</span>
            <span>CHU Novacare<small>Dakar</small></span>
          <?php endif; ?>
        </a>
        <nav class="sges-nav">
          <?php foreach ($navPrincipale as $itemNav): ?>
            <?php [$libelle, $chemin, $icone, $visible] = $itemNav; ?>
            <?php if ($visible): ?>
              <a href="<?= e(url($chemin)) ?>" class="sges-nav-item <?= $estActif($chemin, $itemNav[4] ?? []) ? 'active' : '' ?>">
                <?= $iconesNav[$icone] ?>
                <span><?= e($libelle) ?></span>
              </a>
            <?php endif; ?>
          <?php endforeach; ?>

          <?php $aItemsAdmin = false; foreach ($navAdministration as $itemAdmin) { if ($itemAdmin[3]) { $aItemsAdmin = true; break; } } ?>
          <?php if ($aItemsAdmin): ?>
            <div class="sges-nav-admin">
              <div class="sges-nav-section">Administration</div>
              <?php foreach ($navAdministration as [$libelle, $chemin, $icone, $visible]): ?>
                <?php if ($visible): ?>
                  <a href="<?= e(url($chemin)) ?>" class="sges-nav-item <?= $estActif($chemin) ? 'active' : '' ?>">
                    <?= $iconesNav[$icone] ?>
                    <span><?= e($libelle) ?></span>
                  </a>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </nav>
      </aside>
      <div class="sges-sidebar-overlay" id="sges-sidebar-overlay"></div>

      <!-- Palette de commandes (Ctrl+K) : navigation rapide + recherche patient (charte : navigation rapide, verre autorise pour la recherche) -->
      <div class="sges-palette" id="sges-palette" aria-hidden="true" hidden>
        <div class="sges-palette-overlay" data-palette-fermer></div>
        <div class="sges-palette-panneau" role="dialog" aria-modal="true" aria-label="Palette de commandes">
          <div class="sges-palette-recherche">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
            <input type="text" id="sges-palette-input" placeholder="Aller a une page ou rechercher un patient..." autocomplete="off" spellcheck="false">
            <kbd>Échap</kbd>
          </div>
          <div class="sges-palette-liste" id="sges-palette-liste">
            <?php foreach ([['Navigation', $navPrincipale], ['Administration', $navAdministration]] as [$sectionPalette, $entreesPalette]): ?>
              <?php foreach ($entreesPalette as [$libelle, $chemin, $icone, $visible]): ?>
                <?php if ($visible): ?>
                  <a href="<?= e(url($chemin)) ?>" class="sges-palette-item" data-libelle="<?= e(mb_strtolower($libelle)) ?>">
                    <?= $iconesNav[$icone] ?>
                    <span class="libelle"><?= e($libelle) ?></span>
                    <span class="section"><?= e($sectionPalette) ?></span>
                  </a>
                <?php endif; ?>
              <?php endforeach; ?>
            <?php endforeach; ?>
            <?php if ($peut('patients')): ?>
              <a href="<?= e(url('/patients')) ?>" class="sges-palette-item" id="sges-palette-action-patient" hidden>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                <span class="libelle">Rechercher &laquo;&nbsp;<em id="sges-palette-terme"></em>&nbsp;&raquo; dans les patients</span>
                <span class="section">Recherche</span>
              </a>
            <?php endif; ?>
            <div class="sges-palette-vide" id="sges-palette-vide" hidden>Aucun resultat.</div>
          </div>
          <div class="sges-palette-pied">
            <span><kbd>↑</kbd><kbd>↓</kbd> naviguer</span>
            <span><kbd>↵</kbd> ouvrir</span>
            <span><kbd>Échap</kbd> fermer</span>
            <span class="ms-auto"><kbd>Ctrl K</kbd> ou <kbd>/</kbd></span>
          </div>
        </div>
      </div>

      <div class="sges-main">
        <header class="sges-topbar">
          <button type="button" class="sges-burger" id="sges-burger" aria-label="Ouvrir le menu">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
          </button>

          <nav class="sges-fil-ariane" aria-label="Fil d'ariane">
            <?php foreach ($filAriane as $indexFil => [$libelleFil, $lienFil]): ?>
              <?php if ($indexFil > 0): ?><span class="separateur" aria-hidden="true">›</span><?php endif; ?>
              <?php if ($lienFil !== null): ?>
                <a href="<?= e($lienFil) ?>"><?= e($libelleFil) ?></a>
              <?php else: ?>
                <span class="courant" aria-current="page"><?= e($libelleFil) ?></span>
              <?php endif; ?>
            <?php endforeach; ?>
          </nav>

          <?php if ($peut('patients')): ?>
            <form class="sges-recherche-globale d-none d-md-flex" method="get" action="<?= e(url('/patients')) ?>" role="search">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
              <input type="search" name="q" placeholder="Rechercher un patient..." aria-label="Rechercher un patient">
              <kbd class="raccourci" id="sges-raccourci-palette" title="Palette de commandes (Ctrl+K)">Ctrl K</kbd>
            </form>
          <?php endif; ?>

          <div class="sges-topbar-right">
            <button type="button" class="sges-topbar-icone" id="sges-theme-toggle" title="Basculer le theme clair/sombre"
                    aria-label="Basculer le theme clair/sombre" style="border:0;background:none;cursor:pointer;">
              <svg class="icone-lune" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
              <svg class="icone-soleil" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
            </button>
            <?php $notificationsRecentes = \App\Models\Notification::listerRecentes((int) $_SESSION['utilisateur_id'], 8); ?>
            <div class="sges-notif" id="sges-notif" data-csrf="<?= e(csrf_token()) ?>" data-marquer-lu-url="<?= e(url('/notifications/tout-lire')) ?>">
              <button type="button" class="sges-topbar-icone" id="sges-notif-bouton" title="Notifications"
                      aria-label="Notifications" aria-haspopup="true" aria-expanded="false"
                      style="border:0;background:none;cursor:pointer;">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                <?php if ($notificationsNonLues > 0): ?><span class="sges-point-notif" aria-hidden="true"></span><?php endif; ?>
              </button>

              <div class="sges-notif-panneau" role="dialog" aria-label="Notifications">
                <div class="sges-notif-entete">
                  <span class="titre">Notifications</span>
                  <?php if ($notificationsNonLues > 0): ?>
                    <span class="sges-badge-compteur sges-badge"><?= e((string) $notificationsNonLues) ?></span>
                  <?php endif; ?>
                  <div class="sges-notif-filtres" role="tablist">
                    <button type="button" class="actif" data-notif-filtre="toutes">Toutes</button>
                    <button type="button" data-notif-filtre="non-lues">Non lues</button>
                  </div>
                </div>

                <div class="sges-notif-liste">
                  <?php if ($notificationsRecentes === []): ?>
                    <div class="sges-notif-vide">
                      <?= sges_icone('cloche', 26) ?>
                      <p>Aucune notification pour le moment.</p>
                    </div>
                  <?php endif; ?>
                  <?php foreach ($notificationsRecentes as $notifItem): ?>
                    <?php $notifNonLue = $notifItem['statut'] === 'non_lu'; ?>
                    <div class="sges-notif-item <?= $notifNonLue ? 'non-lue' : '' ?>" data-notif-statut="<?= $notifNonLue ? 'non-lue' : 'lue' ?>"
                         data-notif-id="<?= e((string) $notifItem['id']) ?>" data-notif-url="<?= e(url('/notifications/' . $notifItem['id'] . '/lire')) ?>"
                         data-notif-lien="<?= e((string) ($notifItem['lien'] ?? '')) ?>"
                         <?= ($notifNonLue || !empty($notifItem['lien'])) ? 'style="cursor:pointer;"' : '' ?>>
                      <span class="icone"><?= sges_icone(['transfert' => 'transfert', 'rendez_vous' => 'calendrier', 'liste_attente' => 'liste', 'securite' => 'bouclier'][$notifItem['type']] ?? 'cloche', 15) ?></span>
                      <div class="contenu">
                        <div class="titre"><?= e($notifItem['titre']) ?></div>
                        <?php if (!empty($notifItem['message'])): ?>
                          <div class="message"><?= e(mb_strimwidth($notifItem['message'], 0, 90, '...')) ?></div>
                        <?php endif; ?>
                        <div class="date"><?= e(date('d/m/Y H:i', strtotime($notifItem['created_at']))) ?></div>
                      </div>
                      <?php if ($notifNonLue): ?><span class="puce" aria-label="Non lue"></span><?php endif; ?>
                    </div>
                  <?php endforeach; ?>
                </div>

                <div class="sges-notif-pied">
                  <?php if ($notificationsNonLues > 0): ?>
                    <form method="post" action="<?= e(url('/notifications/tout-lire')) ?>" class="m-0">
                      <?= csrf_field() ?>
                      <input type="hidden" name="retour" value="<?= e($cheminNav) ?>">
                      <button type="submit" class="sges-notif-action"><?= sges_icone('coche', 14) ?>Tout marquer comme lu</button>
                    </form>
                  <?php endif; ?>
                  <a href="<?= e(url('/notifications')) ?>" class="sges-notif-action">Voir toutes les notifications<?= sges_icone('chevron-droite', 14) ?></a>
                </div>
              </div>
            </div>

            <div class="sges-profil" id="sges-profil">
              <button type="button" class="sges-profil-bouton" aria-haspopup="true" aria-expanded="false">
                <span class="sges-avatar"><?= e($initiales) ?></span>
                <span class="sges-user-meta">
                  <span class="nom d-block"><?= e($_SESSION['nom_complet'] ?? '') ?></span>
                  <span class="role d-block"><?= e(ucfirst(str_replace('_', ' ', $_SESSION['role'] ?? ''))) ?></span>
                </span>
                <svg class="chevron" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
              </button>
              <div class="sges-menu" role="menu">
                <div class="sges-menu-entete">
                  <span class="sges-avatar"><?= e($initiales) ?></span>
                  <div>
                    <div class="nom"><?= e($_SESSION['nom_complet'] ?? '') ?></div>
                    <div class="detail"><?= e(ucfirst(str_replace('_', ' ', $_SESSION['role'] ?? ''))) ?></div>
                    <?php if ($etablissementNomNav !== null): ?>
                      <div class="detail"><?= e($etablissementNomNav) ?></div>
                    <?php endif; ?>
                  </div>
                </div>
                <div class="sges-menu-separateur" role="separator"></div>
                <a class="sges-menu-item" role="menuitem" href="<?= e(url('/compte')) ?>">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                  Mon compte
                </a>
                <a class="sges-menu-item" role="menuitem" href="<?= e(url('/notifications')) ?>">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                  Notifications
                  <?php if ($notificationsNonLues > 0): ?><span class="sges-nav-badge"><?= e((string) $notificationsNonLues) ?></span><?php endif; ?>
                </a>
                <div class="sges-menu-separateur" role="separator"></div>
                <form method="post" action="<?= e(url('/deconnexion')) ?>" class="m-0">
                  <?= csrf_field() ?>
                  <button type="submit" class="sges-menu-item sges-menu-item-danger" role="menuitem">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
                    Se deconnecter
                  </button>
                </form>
              </div>
            </div>
          </div>
        </header>
        <main class="sges-content">
          <?php if ($cheminNav === '/' && $etablissementNomNav !== null): ?>
            <div class="sges-etab-entete">
              <span class="sges-etab-entete-icone"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M3 21h18"/><path d="M5 21V7l7-4 7 4v14"/><path d="M12 9v4M10 11h4"/><path d="M9 21v-4h6v4"/></svg></span>
              <span><?= e($etablissementNomNav) ?></span>
            </div>
          <?php endif; ?>
          <?php if ($cheminNav !== '/'): // pas de bouton retour sur le dashboard (page d'accueil) ?>
            <button type="button" class="sges-retour" id="sges-retour"
                    data-app-base="<?= e(rtrim(url('/'), '/')) ?>"
                    aria-label="Retour a la page precedente" title="Retour a la page precedente" hidden>
              <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/></svg>
              <span>Retour</span>
            </button>
          <?php endif; ?>
          <?= $content ?>
        </main>
      </div>
    </div>
  <?php else: ?>
    <?= $content ?>
  <?php endif; ?>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="<?= e(asset('js/app.js')) ?>"></script>
  <?php if (!empty($_SESSION['utilisateur_id'])): ?>
  <script>
    // Signal sonore temps reel a l'arrivee d'une nouvelle notification (ex. rendez-vous pris en ligne
    // par un patient) : le compteur de notifications non lues est interroge periodiquement ; toute
    // hausse declenche un bip et met a jour la pastille de la cloche.
    (function () {
      var url = '<?= e(url('/notifications/compteur')) ?>';
      var dernier = <?= (int) ($notificationsNonLues ?? 0) ?>;
      var boutonNotif = document.getElementById('sges-notif-bouton');
      var audioCtx = null;

      function revelerPoint() {
        if (!boutonNotif || boutonNotif.querySelector('.sges-point-notif')) { return; }
        var pt = document.createElement('span');
        pt.className = 'sges-point-notif';
        pt.setAttribute('aria-hidden', 'true');
        boutonNotif.appendChild(pt);
      }

      function bip() {
        try {
          audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
          if (audioCtx.state === 'suspended') { audioCtx.resume(); }
          [0, 160].forEach(function (dep) {
            var o = audioCtx.createOscillator(), g = audioCtx.createGain();
            o.type = 'sine'; o.frequency.value = 880;
            o.connect(g); g.connect(audioCtx.destination);
            var t = audioCtx.currentTime + dep / 1000;
            g.gain.setValueAtTime(0.0001, t);
            g.gain.exponentialRampToValueAtTime(0.5, t + 0.02);
            g.gain.exponentialRampToValueAtTime(0.0001, t + 0.13);
            o.start(t); o.stop(t + 0.14);
          });
        } catch (e) { /* audio indisponible */ }
      }

      function verifier() {
        fetch(url, { headers: { 'Accept': 'application/json' }, cache: 'no-store' })
          .then(function (r) { return r.json(); })
          .then(function (d) {
            var n = (d && typeof d.nonLues === 'number') ? d.nonLues : dernier;
            if (n > dernier) {
              bip();
              revelerPoint();
            }
            dernier = n;
          })
          .catch(function () { /* silencieux */ });
      }

      // Debloque l'audio au premier geste utilisateur (politique navigateur d'autoplay).
      document.addEventListener('click', function amorce() {
        try { audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)(); } catch (e) {}
        document.removeEventListener('click', amorce);
      }, { once: true });

      setInterval(verifier, 15000);
    })();
  </script>
  <?php endif; ?>
</body>
</html>
