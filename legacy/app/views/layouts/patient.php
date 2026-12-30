<?php
$logoUrl = asset('images/logo.svg');
patient_connecte(); // resynchronise le nom en session depuis le dossier (evite un ancien nom affiche)
$nomPatient = trim((string) ($_SESSION['patient_nom_complet'] ?? 'Mon compte'));
$initiales = strtoupper(mb_substr($nomPatient, 0, 1) . mb_substr((string) (explode(' ', $nomPatient . ' ')[1] ?? ''), 0, 1));
if ($initiales === '') { $initiales = 'P'; }
$ongletActif = $onglet ?? 'accueil';

// Notifications flottantes du patient (cloche + panneau), calquees sur la cloche du personnel.
$patientIdCourant = (int) ($_SESSION['patient_id'] ?? 0);
$notifNonLuesTopbar = $patientIdCourant > 0 ? \App\Models\NotificationPatient::compteurNonLues($patientIdCourant) : 0;
$notifRecentesTopbar = $patientIdCourant > 0 ? \App\Models\NotificationPatient::listerPourPatient($patientIdCourant, 8) : [];
$notifIcones = ['rappel_rdv' => 'calendrier', 'rappel_consultation' => 'stethoscope', 'rappel_examen' => 'presse-papiers'];

// Navigation de l'espace patient (facon dashboard du personnel).
// « Mon profil » n'est pas dans cette liste : il est accessible via l'avatar en bas de la sidebar.
$navPatient = [
    ['accueil', 'Mon espace', '/espace', 'graphique'],
    ['rendez-vous', 'Rendez-vous', '/espace/rendez-vous', 'calendrier'],
    ['consultations', 'Consultations', '/espace/consultations', 'stethoscope'],
    ['examens', 'Examens & résultats', '/espace/examens', 'presse-papiers'],
    ['operations', 'Opérations', '/espace/operations', 'coeur-pouls'],
];
$libellesOnglets = ['profil' => 'Mon profil', 'notifications' => 'Mes notifications'];
foreach ($navPatient as [$cle, $lib]) { $libellesOnglets[$cle] = $lib; }
$libelleOnglet = $libellesOnglets[$ongletActif] ?? 'Mon espace';
$compteurNotif = (int) ($notifNonLues ?? 0);
?><!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($titre ?? 'Mon espace - CHU Novacare') ?></title>
  <link rel="icon" href="<?= e(asset('images/icon-192.png')) ?>" type="image/png" sizes="192x192">
  <script>(function () { try { if (localStorage.getItem('sges-theme') === 'dark') { document.documentElement.setAttribute('data-theme', 'dark'); } } catch (e) {} })();</script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= e(asset('css/variables.css')) ?>" rel="stylesheet">
  <link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet">
  <link href="<?= e(asset('css/portail.css')) ?>" rel="stylesheet">
</head>
<body>
  <div class="sges-shell" id="sges-shell">
    <aside class="sges-sidebar">
      <a href="<?= e(url('/')) ?>" class="sges-sidebar-brand" title="Retour au site CHU Novacare">
        <img src="<?= e($logoUrl) ?>" alt="CHU Novacare" class="sges-sidebar-logo-img">
      </a>
      <nav class="sges-nav">
        <?php foreach ($navPatient as [$cle, $libelle, $chemin, $icone]): ?>
          <a href="<?= e(url($chemin)) ?>" class="sges-nav-item <?= $ongletActif === $cle ? 'active' : '' ?>">
            <?= sges_icone($icone, 19) ?><span><?= e($libelle) ?></span>
          </a>
        <?php endforeach; ?>
      </nav>

      <!-- Profil patient en bas de la sidebar -->
      <div class="portail-sb-bas">
        <a href="<?= e(url('/')) ?>" class="sges-nav-item"><?= sges_icone('retour', 19) ?><span>Retour au site</span></a>
        <div class="portail-sb-profil">
          <a href="<?= e(url('/espace/profil')) ?>" class="portail-sb-user">
            <span class="portail-sb-avatar"><?= e($initiales) ?></span>
            <span class="portail-sb-info"><strong><?= e($nomPatient) ?></strong><small>Patient CHU Novacare</small></span>
          </a>
          <form method="post" action="<?= e(url('/deconnexion')) ?>" class="m-0">
            <?= csrf_field() ?>
            <button type="submit" class="portail-sb-logout" title="Déconnexion" aria-label="Déconnexion"><?= sges_icone('cadenas', 18) ?></button>
          </form>
        </div>
      </div>
    </aside>
    <div class="sges-sidebar-overlay" id="sges-sidebar-overlay"></div>

    <div class="sges-main">
      <header class="sges-topbar">
        <button type="button" class="sges-burger" id="sges-burger" aria-label="Ouvrir le menu">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <nav class="sges-fil-ariane" aria-label="Fil d'ariane">
          <a href="<?= e(url('/espace')) ?>">Mon espace</a>
          <?php if ($ongletActif !== 'accueil'): ?><span class="separateur" aria-hidden="true">›</span><span><?= e($libelleOnglet) ?></span><?php endif; ?>
        </nav>
        <div class="sges-notif sges-notif-fin" id="sges-notif" data-csrf="<?= e(csrf_token()) ?>" data-marquer-lu-url="<?= e(url('/espace/notifications/tout-lire')) ?>" style="margin-left:auto;">
          <button type="button" class="sges-topbar-icone" id="sges-notif-bouton" title="Notifications"
                  aria-label="Notifications" aria-haspopup="true" aria-expanded="false"
                  style="border:0;background:none;cursor:pointer;">
            <?= sges_icone('cloche', 20) ?>
            <?php if ($notifNonLuesTopbar > 0): ?><span class="sges-point-notif" aria-hidden="true"></span><?php endif; ?>
          </button>

          <div class="sges-notif-panneau" role="dialog" aria-label="Notifications">
            <div class="sges-notif-entete">
              <span class="titre">Notifications</span>
              <?php if ($notifNonLuesTopbar > 0): ?>
                <span class="sges-badge-compteur sges-badge"><?= e((string) $notifNonLuesTopbar) ?></span>
              <?php endif; ?>
              <div class="sges-notif-filtres" role="tablist">
                <button type="button" class="actif" data-notif-filtre="toutes">Toutes</button>
                <button type="button" data-notif-filtre="non-lues">Non lues</button>
              </div>
            </div>

            <div class="sges-notif-liste">
              <?php if ($notifRecentesTopbar === []): ?>
                <div class="sges-notif-vide">
                  <?= sges_icone('cloche', 26) ?>
                  <p>Aucune notification pour le moment.</p>
                </div>
              <?php endif; ?>
              <?php foreach ($notifRecentesTopbar as $notifItem): ?>
                <?php $notifNonLue = $notifItem['statut'] === 'non_lu'; ?>
                <div class="sges-notif-item <?= $notifNonLue ? 'non-lue' : '' ?>" data-notif-statut="<?= $notifNonLue ? 'non-lue' : 'lue' ?>"
                     data-notif-id="<?= e((string) $notifItem['id']) ?>" data-notif-url="<?= e(url('/espace/notifications/' . $notifItem['id'] . '/lire')) ?>"
                     <?= $notifNonLue ? 'style="cursor:pointer;"' : '' ?>>
                  <span class="icone"><?= sges_icone($notifIcones[$notifItem['type']] ?? 'cloche', 15) ?></span>
                  <div class="contenu">
                    <div class="titre"><?= e($notifItem['titre']) ?></div>
                    <?php if (!empty($notifItem['message'])): ?>
                      <div class="message"><?= e(mb_strimwidth((string) $notifItem['message'], 0, 90, '...')) ?></div>
                    <?php endif; ?>
                    <div class="date"><?= e(date('d/m/Y H:i', strtotime((string) $notifItem['created_at']))) ?></div>
                  </div>
                  <?php if ($notifNonLue): ?><span class="puce" aria-label="Non lue"></span><?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>

            <div class="sges-notif-pied">
              <?php if ($notifNonLuesTopbar > 0): ?>
                <form method="post" action="<?= e(url('/espace/notifications/tout-lire')) ?>" class="m-0">
                  <?= csrf_field() ?>
                  <button type="submit" class="sges-notif-action"><?= sges_icone('coche', 14) ?>Tout marquer comme lu</button>
                </form>
              <?php endif; ?>
              <a href="<?= e(url('/espace/notifications')) ?>" class="sges-notif-action">Voir toutes les notifications<?= sges_icone('chevron-droite', 14) ?></a>
            </div>
          </div>
        </div>
      </header>

      <main class="sges-content">
        <?= $content ?>
      </main>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="<?= e(asset('js/app.js')) ?>"></script>
  <?php require __DIR__ . '/../components/assistant-widget.php'; ?>
  <?php require __DIR__ . '/../components/whatsapp-widget.php'; ?>
  <?php require __DIR__ . '/../components/assistance-hub.php'; ?>
</body>
</html>
