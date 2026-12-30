<?php
$prenom = (string) ($patient['prenom'] ?? '');
$nom = (string) ($patient['nom'] ?? '');

$statutsRdv = ['en_attente' => 'En attente', 'confirme' => 'Confirmé', 'reporte' => 'Reporté', 'arrive' => 'Arrivé', 'en_consultation' => 'En consultation', 'annule' => 'Annulé', 'termine' => 'Terminé'];
$statutsExamen = ['prescrit' => 'Prescrit', 'planifie' => 'Planifié', 'en_cours' => 'En cours', 'resultat_disponible' => 'Résultat disponible', 'annule' => 'Annulé'];
$typesExamen = ['radiographie' => 'Radiographie', 'scanner' => 'Scanner', 'irm' => 'IRM', 'echographie' => 'Échographie', 'analyse_biologique' => 'Analyse biologique', 'autre' => 'Examen'];
$classeStatut = static function (string $s): string {
    return match ($s) {
        'confirme', 'termine', 'cloturee', 'resultat_disponible', 'arrive' => 'sges-badge-success',
        'annule' => 'sges-badge-danger',
        'en_consultation', 'en_cours', 'planifie' => 'sges-badge-info',
        default => 'sges-badge-warning',
    };
};

$titresOnglet = [
    'accueil' => ['Bonjour ' . $prenom, 'Voici un apercu de votre suivi au CHU Novacare.', 'graphique'],
    'profil' => ['Mon profil', 'Vos informations personnelles.', 'utilisateur'],
    'rendez-vous' => ['Mes rendez-vous', 'Vos rendez-vous a venir et passes.', 'calendrier'],
    'consultations' => ['Mes consultations', 'Historique de vos consultations.', 'stethoscope'],
    'examens' => ['Mes examens & resultats', 'Consultez et telechargez vos comptes rendus.', 'presse-papiers'],
    'operations' => ['Mes operations', 'Vos interventions prevues ou passees.', 'coeur-pouls'],
];
[$titrePage, $sousTitre, $iconePage] = $titresOnglet[$onglet] ?? $titresOnglet['accueil'];

$rdvActifs = array_filter($rendezVous ?? [], static fn (array $r): bool => !in_array($r['statut'], ['annule', 'termine'], true));
$examensResultats = array_filter($examens ?? [], static fn (array $ex): bool => $ex['statut'] === 'resultat_disponible');
?>
<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone"><?= sges_icone($iconePage, 24) ?></span>
    <div>
      <h1><?= e($titrePage) ?></h1>
      <p class="sous-titre"><?= e($sousTitre) ?></p>
    </div>
  </div>
  <div class="actions">
    <?php if ($onglet === 'consultations'): ?>
      <a href="<?= e(url('/espace/admission/medecine-generale')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Programmer une consultation</a>
    <?php else: ?>
      <a href="<?= e(url('/espace/rendez-vous/nouveau')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Prendre un rendez-vous</a>
    <?php endif; ?>
  </div>
</div>

<?php if ($onglet === 'accueil'): ?>
  <?php if (!empty($montrerVisite)) { require __DIR__ . '/../components/visite-guidee.php'; } ?>
  <?php if (($evenementsAujourdhui ?? []) !== []): ?>
    <div class="portail-aujourdhui mb-4">
      <div class="portail-aujourdhui-tete">
        <span class="ico"><?= sges_icone('calendrier', 18) ?></span>
        <div>
          <strong>Aujourd'hui</strong>
          <small><?= count($evenementsAujourdhui) ?> événement<?= count($evenementsAujourdhui) > 1 ? 's' : '' ?> prévu<?= count($evenementsAujourdhui) > 1 ? 's' : '' ?> le <?= e(date('d/m/Y')) ?></small>
        </div>
      </div>
      <div class="portail-aujourdhui-liste">
        <?php foreach ($evenementsAujourdhui as $ev): ?>
          <a href="<?= e(url($ev['lien'])) ?>" class="portail-aujourdhui-item">
            <span class="heure"><?= sges_icone('horloge', 14) ?><?= e($ev['heure']) ?></span>
            <span class="ico-type"><?= sges_icone($ev['type'] === 'rdv' ? 'calendrier' : 'stethoscope', 18) ?></span>
            <span class="corps">
              <span class="titre"><?= e($ev['titre']) ?></span>
              <?php if ($ev['detail'] !== ''): ?><span class="detail"><?= e($ev['detail']) ?></span><?php endif; ?>
            </span>
            <span class="fleche"><?= sges_icone('chevron-droite', 16) ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <?php $ddnManquante = empty($patient['date_naissance']) || $patient['date_naissance'] === '0000-00-00'; ?>
  <?php if ($ddnManquante): ?>
    <div class="sges-alert sges-alert-warning d-flex gap-2 align-items-center mb-4">
      <span class="flex-shrink-0"><?= sges_icone('alerte', 20) ?></span>
      <div class="flex-grow-1">
        <strong>Complétez votre date de naissance.</strong>
        Elle nous permet de relier votre compte à votre dossier médical existant au CHU Novacare et de sécuriser vos données.
      </div>
      <a href="<?= e(url('/espace/profil')) ?>" class="sges-btn sges-btn-primary flex-shrink-0"><?= sges_icone('utilisateur', 16) ?>Ajouter ma date de naissance</a>
    </div>
  <?php endif; ?>

  <div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><div class="sges-stat"><div class="haut"><span class="sges-stat-icone"><?= sges_icone('calendrier', 20) ?></span><div class="chiffres"><div class="valeur"><?= count($rdvActifs) ?></div></div></div><div class="libelle">Rendez-vous à venir</div></div></div>
    <div class="col-6 col-xl-3"><div class="sges-stat turquoise"><div class="haut"><span class="sges-stat-icone"><?= sges_icone('stethoscope', 20) ?></span><div class="chiffres"><div class="valeur"><?= count($consultations ?? []) ?></div></div></div><div class="libelle">Consultations</div></div></div>
    <div class="col-6 col-xl-3"><div class="sges-stat vert"><div class="haut"><span class="sges-stat-icone"><?= sges_icone('presse-papiers', 20) ?></span><div class="chiffres"><div class="valeur"><?= count($examensResultats) ?></div></div></div><div class="libelle">Résultats disponibles</div></div></div>
    <div class="col-6 col-xl-3"><div class="sges-stat orange"><div class="haut"><span class="sges-stat-icone"><?= sges_icone('coeur-pouls', 20) ?></span><div class="chiffres"><div class="valeur"><?= count($operations ?? []) ?></div></div></div><div class="libelle">Opérations</div></div></div>
  </div>

  <div class="sges-card mb-4">
    <div class="sges-card-header">Actions rapides</div>
    <div class="sges-card-body">
      <div class="portail-hero-actions-rapides">
        <a href="<?= e(url('/espace/admission/medecine-generale')) ?>" class="portail-action-rapide">
          <span class="ico"><?= sges_icone('coche', 18) ?></span>
          <span>Programmer une consultation<small>Médecine générale / sage-femme — sans rendez-vous</small></span>
        </a>
        <a href="<?= e(url('/espace/examens')) ?>" class="portail-action-rapide">
          <span class="ico"><?= sges_icone('telecharger', 18) ?></span>
          <span>Mes résultats d'examens<small><?= count($examensResultats) ?> résultat(s) disponible(s)</small></span>
        </a>
        <a href="<?= e(url('/espace/profil')) ?>" class="portail-action-rapide">
          <span class="ico"><?= sges_icone('utilisateur', 18) ?></span>
          <span>Mon profil<small>Coordonnées et informations personnelles</small></span>
        </a>
      </div>
    </div>
  </div>

  <?php if (($rendezVous ?? []) !== []): ?>
    <div class="sges-card">
      <div class="sges-card-header d-flex justify-content-between align-items-center">
        <span>Prochains rendez-vous</span>
        <a href="<?= e(url('/espace/rendez-vous')) ?>" class="text-small">Tout voir</a>
      </div>
      <div class="table-responsive"><table class="sges-table">
        <thead><tr><th>Date</th><th>Heure</th><th>Praticien</th><th>Statut</th></tr></thead>
        <tbody>
          <?php foreach (array_slice($rendezVous, 0, 5) as $r): ?>
            <tr>
              <td><?= e(date('d/m/Y', strtotime((string) $r['date_rdv']))) ?></td>
              <td><?= e(substr((string) $r['heure_rdv'], 0, 5)) ?></td>
              <td><?= e($r['professionnel_nom'] ?? '—') ?></td>
              <td><span class="sges-badge <?= $classeStatut($r['statut']) ?>"><?= e($statutsRdv[$r['statut']] ?? $r['statut']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    </div>
  <?php endif; ?>

<?php elseif ($onglet === 'profil'): ?>
  <?php
  $errP = static fn (string $c): string => isset(($erreurs ?? [])[$c]) ? '<div class="invalid-feedback d-block">' . e(($erreurs ?? [])[$c]) . '</div>' : '';
  $erreurDonneesMedicales = !empty($erreurDonneesMedicales);
  $allergiesActives = array_filter($allergies ?? [], static fn (array $a): bool => ($a['statut'] ?? '') === 'actif');
  $allergiesTexte = $erreurDonneesMedicales
      ? 'Information indisponible'
      : ($allergiesActives !== [] ? implode(', ', array_map(static fn (array $a): string => (string) ($a['nom_allergene'] ?? ''), $allergiesActives)) : 'Aucune connue');
  $carte = $cartePrincipale ?? null;
  $jetonQr = (string) ($carte['qr_code'] ?? ($patient['numero_patient'] ?? ''));
  $ddnVal = (string) ((($donnees['date_naissance'] ?? '') !== '') ? $donnees['date_naissance'] : ($patient['date_naissance'] ?? ''));
  $telVal = (string) ((($donnees['telephone'] ?? '') !== '') ? $donnees['telephone'] : ($patient['telephone'] ?? ''));
  $groupeVal = (string) ((($donnees['groupe_sanguin'] ?? '') !== '') ? $donnees['groupe_sanguin'] : ($patient['groupe_sanguin'] ?? 'inconnu'));
  $groupesSanguins = ['inconnu', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];
  ?>
  <?php if (!empty($majOk)): ?>
    <div class="sges-alert sges-alert-success d-flex gap-2 mb-4"><span class="flex-shrink-0"><?= sges_icone('coche', 18) ?></span><div>Vos informations ont été mises à jour.</div></div>
  <?php endif; ?>

  <?php if ($erreurDonneesMedicales): ?>
    <div class="sges-alert sges-alert-warning d-flex gap-2 align-items-start mb-4" role="alert">
      <span class="flex-shrink-0"><?= sges_icone('alerte', 20) ?></span>
      <div>
        <strong>Une information médicale ne peut pas être lue.</strong>
        <p class="mb-3">Les données d'allergies sont indisponibles. Ne considérez pas cela comme « aucune allergie connue »; contactez le personnel médical avant tout soin.</p>
        <div class="d-flex gap-2 flex-wrap">
          <a href="<?= e(url('/')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
          <a href="<?= e(url('/') . '#contact') ?>" class="sges-btn sges-btn-secondary">Corriger</a>
        </div>
      </div>
    </div>
    <details class="mb-4">
      <summary class="sges-btn sges-btn-primary">Continuer sans les données d'allergies</summary>
      <div class="mt-4">
  <?php endif; ?>

  <div class="row g-4">
    <div class="col-12 col-lg-6">
      <div class="sges-card">
        <div class="sges-card-header">Ma carte patient</div>
        <div class="sges-card-body">
          <div style="background:linear-gradient(135deg,var(--sges-primary-700,#197EAD),var(--sges-primary,#3DB1E1));border-radius:18px;padding:20px;color:#fff;box-shadow:var(--sges-shadow-md,0 10px 30px rgba(15,23,42,.12));">
            <div style="display:flex;justify-content:space-between;gap:16px;">
              <div style="min-width:0;">
                <div style="font-size:11px;letter-spacing:.08em;text-transform:uppercase;opacity:.85;">CHU Novacare · Carte de santé</div>
                <div style="font-size:19px;font-weight:700;margin-top:6px;"><?= e($prenom . ' ' . $nom) ?></div>
                <div style="font-size:12px;opacity:.9;"><?= e($patient['numero_patient'] ?? '') ?></div>
                <div style="display:flex;gap:18px;flex-wrap:wrap;margin-top:14px;">
                  <div><div style="font-size:10px;text-transform:uppercase;opacity:.8;">Groupe sanguin</div><div style="font-size:16px;font-weight:700;"><?= ($patient['groupe_sanguin'] ?? 'inconnu') !== 'inconnu' ? e((string) $patient['groupe_sanguin']) : 'Non renseigné' ?></div></div>
                  <div style="min-width:0;"><div style="font-size:10px;text-transform:uppercase;opacity:.8;">Allergies</div><div style="font-size:13px;font-weight:600;max-width:200px;"><?= e($allergiesTexte) ?></div></div>
                </div>
              </div>
              <?php if ($jetonQr !== ''): ?>
                <div style="text-align:center;flex-shrink:0;">
                  <div id="qr-carte" data-qr="<?= e($jetonQr) ?>" style="background:#fff;border-radius:10px;padding:8px;width:96px;height:96px;display:flex;align-items:center;justify-content:center;"><span style="color:#0F172A;font-size:9px;font-family:monospace;">QR</span></div>
                </div>
              <?php endif; ?>
            </div>
            <?php if ($carte !== null): ?>
              <div style="display:flex;justify-content:space-between;align-items:flex-end;margin-top:16px;padding-top:12px;border-top:1px solid rgba(255,255,255,.25);gap:12px;flex-wrap:wrap;">
                <div><div style="font-size:10px;text-transform:uppercase;opacity:.8;">Numéro de carte</div><div style="font-size:16px;font-weight:700;letter-spacing:.05em;"><?= e($carte['numero_carte'] ?? 'N/A') ?></div></div>
                <div style="text-align:right;font-size:10px;opacity:.8;"><?= !empty($carte['date_emission']) ? 'Émise le ' . e(date('d/m/Y', strtotime((string) $carte['date_emission']))) : '' ?></div>
              </div>
            <?php else: ?>
              <div style="margin-top:12px;padding-top:10px;border-top:1px solid rgba(255,255,255,.25);font-size:11px;opacity:.85;">Pas de carte physique : vos informations de sécurité restent disponibles ci-dessus.</div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-6">
      <div class="sges-card">
        <div class="sges-card-header">Mes informations</div>
        <div class="sges-card-body">
          <form method="post" action="<?= e(url('/espace/profil')) ?>">
            <?= csrf_field() ?>
            <div class="sges-fiche mb-3">
              <div><div class="libelle">Prénom</div><div class="valeur"><?= e($prenom) ?></div></div>
              <div><div class="libelle">Nom</div><div class="valeur"><?= e($nom) ?></div></div>
              <div><div class="libelle">E-mail</div><div class="valeur"><?= e($patient['email'] ?? '—') ?></div></div>
              <div><div class="libelle">Sexe</div><div class="valeur"><?= ($patient['sexe'] ?? '') === 'M' ? 'Masculin' : (($patient['sexe'] ?? '') === 'F' ? 'Féminin' : '—') ?></div></div>
            </div>
            <div class="row g-3">
              <div class="col-12 col-md-6">
                <label class="sges-label" for="telephone">Téléphone</label>
                <input type="tel" class="sges-input" id="telephone" name="telephone" value="<?= e($telVal) ?>" placeholder="+221 77 000 00 00">
              </div>
              <div class="col-12 col-md-6">
                <label class="sges-label" for="date_naissance">Date de naissance</label>
                <input type="date" class="sges-input <?= isset(($erreurs ?? [])['date_naissance']) ? 'is-invalid' : '' ?>" id="date_naissance" name="date_naissance" value="<?= e($ddnVal) ?>" max="<?= e(date('Y-m-d')) ?>" required>
                <?= $errP('date_naissance') ?>
              </div>
              <div class="col-12 col-md-6">
                <label class="sges-label" for="groupe_sanguin">Groupe sanguin</label>
                <select class="sges-input" id="groupe_sanguin" name="groupe_sanguin">
                  <?php foreach ($groupesSanguins as $g): ?>
                    <option value="<?= e($g) ?>" <?= $groupeVal === $g ? 'selected' : '' ?>><?= $g === 'inconnu' ? 'Non renseigné' : e($g) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>
            <div class="d-flex justify-content-end mt-3">
              <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('coche', 16) ?>Enregistrer</button>
            </div>
          </form>
          <div class="sges-alert sges-alert-info d-flex gap-2 mt-3 mb-0">
            <span class="flex-shrink-0"><?= sges_icone('info', 18) ?></span>
            <div>Pour modifier votre nom ou votre e-mail, contactez l'accueil du CHU Novacare.</div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.js"></script>
  <script>
    (function () {
      var b = document.getElementById('qr-carte');
      if (!b || typeof qrcode !== 'function') { return; }
      try {
        var q = qrcode(0, 'M'); q.addData(b.getAttribute('data-qr') || ''); q.make();
        b.innerHTML = q.createSvgTag({ cellSize: 3, margin: 0, scalable: true });
        var s = b.querySelector('svg'); if (s) { s.setAttribute('width', '80'); s.setAttribute('height', '80'); }
      } catch (e) {}
    })();
  </script>
  <?php if ($erreurDonneesMedicales): ?>
      </div>
    </details>
  <?php endif; ?>

<?php elseif ($onglet === 'rendez-vous'): ?>
  <?php if (($_GET['paye'] ?? '') === 'ok'): ?>
    <div class="sges-alert sges-alert-success d-flex gap-2 mb-4"><span class="flex-shrink-0"><?= sges_icone('coche', 18) ?></span><div>Paiement effectué. Votre ticket de consultation est enregistré.</div></div>
  <?php elseif (($_GET['paye'] ?? '') === 'deja'): ?>
    <div class="sges-alert sges-alert-info d-flex gap-2 mb-4"><span class="flex-shrink-0"><?= sges_icone('info', 18) ?></span><div>Ce ticket a déjà été payé.</div></div>
  <?php elseif (($_GET['paye'] ?? '') === 'annule'): ?>
    <div class="sges-alert sges-alert-info d-flex gap-2 mb-4"><span class="flex-shrink-0"><?= sges_icone('info', 18) ?></span><div>Paiement annulé. Votre rendez-vous est réservé ; vous pourrez régler le ticket plus tard.</div></div>
  <?php endif; ?>
  <?php if (($_GET['reporte'] ?? '') === 'ok'): ?>
    <div class="sges-alert sges-alert-success d-flex gap-2 mb-4"><span class="flex-shrink-0"><?= sges_icone('coche', 18) ?></span><div>Votre rendez-vous a été reporté. Le secrétariat est notifié.</div></div>
  <?php endif; ?>
  <?php if (($rendezVous ?? []) !== []): ?>
    <div class="sges-card sges-filtres mb-3" role="search">
      <div class="sges-filtres-corps">
        <div class="champ champ-large">
          <label class="sges-label" for="rech-rdv">Rechercher un rendez-vous</label>
          <input type="search" class="sges-input" id="rech-rdv" data-sges-filtre="#tbl-rdv" placeholder="Date, praticien, statut…" autocomplete="off">
        </div>
      </div>
    </div>
  <?php endif; ?>
  <div class="sges-card">
    <div class="sges-card-header">Mes rendez-vous</div>
    <?php if (($rendezVous ?? []) === []): ?>
      <div class="sges-vide"><?= sges_icone('calendrier', 36) ?><h4 class="mt-2 mb-1" style="font-size:17px;">Aucun rendez-vous</h4><p class="mb-3">Prenez votre premier rendez-vous en ligne.</p><a href="<?= e(url('/espace/rendez-vous/nouveau')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('plus', 16) ?>Prendre un rendez-vous</a></div>
    <?php else: ?>
      <div class="table-responsive"><table class="sges-table" id="tbl-rdv">
        <thead><tr><th>Date</th><th>Heure</th><th>Praticien</th><th>Statut</th><th>Ticket</th><th class="text-end">Action</th></tr></thead>
        <tbody>
          <?php foreach ($rendezVous as $r): ?>
            <?php $reportable = !in_array($r['statut'], ['annule', 'termine', 'arrive', 'en_consultation'], true); ?>
            <tr>
              <td><?= e(date('d/m/Y', strtotime((string) $r['date_rdv']))) ?></td>
              <td><?= e(substr((string) $r['heure_rdv'], 0, 5)) ?></td>
              <td><?= e($r['professionnel_nom'] ?? '—') ?></td>
              <td>
                <?php $futurRdv = ((string) $r['date_rdv'] >= date('Y-m-d')) && in_array($r['statut'], ['en_attente', 'confirme', 'reporte'], true); ?>
                <?php if ($futurRdv): ?><span class="sges-badge sges-badge-warning">À venir</span>
                <?php else: ?><span class="sges-badge <?= $classeStatut($r['statut']) ?>"><?= e($statutsRdv[$r['statut']] ?? $r['statut']) ?></span><?php endif; ?>
              </td>
              <td>
                <?php $tk = ($ticketsParRdv ?? [])[(int) $r['id']] ?? null; ?>
                <?php if (!empty($r['gratuit'])): ?>
                  <span class="sges-badge sges-badge-success">Suivi · gratuit</span>
                <?php elseif ($tk !== null): ?>
                  <div class="sges-actions-ligne">
                    <a href="<?= e(url('/espace/tickets/' . $tk['id'] . '/recu')) ?>" class="sges-btn-icone" title="Voir le ticket" aria-label="Voir le ticket"><?= sges_icone('oeil') ?></a>
                    <a href="<?= e(url('/espace/tickets/' . $tk['id'] . '/recu-pdf')) ?>" class="sges-btn-icone primaire" title="Télécharger le ticket" aria-label="Télécharger le ticket"><?= sges_icone('telecharger') ?></a>
                  </div>
                <?php elseif (!in_array($r['statut'], ['annule', 'termine'], true)): ?>
                  <a href="<?= e(url('/espace/rendez-vous/' . $r['id'] . '/paiement')) ?>" class="sges-btn sges-btn-primary" style="padding:6px 12px;">Payer</a>
                <?php else: ?><span class="text-secondary text-small">—</span><?php endif; ?>
              </td>
              <td class="text-end">
                <?php if ($reportable): ?>
                  <a href="<?= e(url('/espace/rendez-vous/' . $r['id'] . '/reporter')) ?>" class="sges-btn sges-btn-secondary" style="padding:6px 12px;"><?= sges_icone('rotation', 14) ?>Reporter</a>
                <?php else: ?><span class="text-secondary text-small">—</span><?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </div>

<?php elseif ($onglet === 'consultations'): ?>
  <?php $tc = $ticketsConsultation ?? []; ?>
  <?php if (($consultations ?? []) !== [] || $tc !== []): ?>
    <div class="sges-card sges-filtres mb-3" role="search">
      <div class="sges-filtres-corps">
        <div class="champ champ-large">
          <label class="sges-label" for="rech-consult">Rechercher une consultation</label>
          <input type="search" class="sges-input" id="rech-consult" data-sges-filtre="#tbl-consult" placeholder="Date, praticien, service, statut…" autocomplete="off">
        </div>
      </div>
    </div>
  <?php endif; ?>
  <div class="sges-card">
    <div class="sges-card-header">Mes consultations</div>
    <?php if (($consultations ?? []) === [] && $tc === []): ?>
      <div class="sges-vide"><?= sges_icone('stethoscope', 36) ?><h4 class="mt-2 mb-1" style="font-size:17px;">Aucune consultation</h4><p class="mb-0">Vos consultations (rendez-vous ou tickets d'admission) apparaîtront ici.</p></div>
    <?php else: ?>
      <div class="table-responsive"><table class="sges-table" id="tbl-consult">
        <thead><tr><th>Date</th><th>Praticien / Service</th><th>Statut</th><th class="text-end">Ticket</th></tr></thead>
        <tbody>
          <?php foreach ($tc as $t): ?>
            <tr>
              <td><?= !empty($t['date_admission']) ? e(date('d/m/Y', strtotime((string) $t['date_admission']))) : '—' ?></td>
              <td><?= e($t['service_libelle'] ?? 'Consultation') ?><br><span class="text-secondary text-small">Sans rendez-vous</span></td>
              <td><span class="sges-badge sges-badge-warning">À venir</span></td>
              <td class="text-end">
                <div class="sges-actions-ligne">
                  <a href="<?= e(url('/espace/tickets/' . $t['id'] . '/recu')) ?>" class="sges-btn-icone" title="Voir le ticket" aria-label="Voir le ticket"><?= sges_icone('oeil') ?></a>
                  <a href="<?= e(url('/espace/tickets/' . $t['id'] . '/recu-pdf')) ?>" class="sges-btn-icone primaire" title="Télécharger le ticket" aria-label="Télécharger le ticket"><?= sges_icone('telecharger') ?></a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php foreach ($consultations as $c): ?>
            <tr>
              <td><?= e(date('d/m/Y', strtotime((string) $c['date_consultation']))) ?></td>
              <td>Dr <?= e(trim(($c['professionnel_prenom'] ?? '') . ' ' . ($c['professionnel_nom'] ?? ''))) ?></td>
              <td><span class="sges-badge <?= $classeStatut($c['statut']) ?>"><?= e(ucfirst(str_replace('_', ' ', (string) $c['statut']))) ?></span></td>
              <td class="text-end"><span class="text-secondary text-small">—</span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </div>

<?php elseif ($onglet === 'examens'): ?>
  <?php if (($examens ?? []) !== []): ?>
    <div class="sges-card sges-filtres mb-3" role="search">
      <div class="sges-filtres-corps">
        <div class="champ champ-large">
          <label class="sges-label" for="rech-examens">Rechercher un examen</label>
          <input type="search" class="sges-input" id="rech-examens" data-sges-filtre="#tbl-examens" placeholder="Type, service, statut…" autocomplete="off">
        </div>
      </div>
    </div>
  <?php endif; ?>
  <div class="sges-card">
    <div class="sges-card-header">Mes examens & résultats</div>
    <?php if (($examens ?? []) === []): ?>
      <div class="sges-vide"><?= sges_icone('presse-papiers', 36) ?><h4 class="mt-2 mb-1" style="font-size:17px;">Aucun examen</h4><p class="mb-0">Vos examens prescrits apparaîtront ici.</p></div>
    <?php else: ?>
      <div class="table-responsive"><table class="sges-table" id="tbl-examens">
        <thead><tr><th>Examen</th><th>Prescrit le</th><th>Statut</th><th>Résultat</th><th class="text-end">Compte rendu</th></tr></thead>
        <tbody>
          <?php foreach ($examens as $ex): ?>
            <tr>
              <td><?= e($typesExamen[$ex['type_examen']] ?? ucfirst((string) $ex['type_examen'])) ?><?= !empty($ex['service_nom']) ? '<br><span class="text-secondary text-small">' . e($ex['service_nom']) . '</span>' : '' ?></td>
              <td><?= !empty($ex['date_prescription']) ? e(date('d/m/Y', strtotime((string) $ex['date_prescription']))) : '—' ?></td>
              <td><span class="sges-badge <?= $classeStatut($ex['statut']) ?>"><?= e($statutsExamen[$ex['statut']] ?? $ex['statut']) ?></span></td>
              <td><?= $ex['statut'] === 'resultat_disponible' && !empty($ex['resultat_conclusion']) ? e($ex['resultat_conclusion']) : '<span class="text-secondary">En attente</span>' ?></td>
              <td class="text-end">
                <?php if ($ex['statut'] === 'resultat_disponible'): ?>
                  <div class="sges-actions-ligne">
                    <a href="<?= e(url('/espace/examens/' . $ex['id'] . '/resultat?inline=1')) ?>" target="_blank" rel="noopener" class="sges-btn-icone" title="Voir" aria-label="Voir"><?= sges_icone('oeil') ?></a>
                    <a href="<?= e(url('/espace/examens/' . $ex['id'] . '/resultat')) ?>" class="sges-btn-icone primaire" title="Télécharger le PDF" aria-label="Télécharger"><?= sges_icone('telecharger') ?></a>
                  </div>
                <?php else: ?><span class="text-secondary text-small">—</span><?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </div>

<?php elseif ($onglet === 'operations'): ?>
  <div class="sges-card">
    <div class="sges-card-header">Mes opérations</div>
    <?php if (($operations ?? []) === []): ?>
      <div class="sges-vide"><?= sges_icone('coeur-pouls', 36) ?><h4 class="mt-2 mb-1" style="font-size:17px;">Aucune opération</h4><p class="mb-0">Vos interventions prévues ou passées apparaîtront ici.</p></div>
    <?php else: ?>
      <div class="table-responsive"><table class="sges-table">
        <thead><tr><th>Intervention</th><th>Date prévue</th><th>Chirurgien</th><th>Statut</th></tr></thead>
        <tbody>
          <?php foreach ($operations as $o): ?>
            <tr>
              <td><?= e($o['intervention'] ?? 'Intervention') ?></td>
              <td><?= !empty($o['date_prevue']) ? e(date('d/m/Y H:i', strtotime((string) $o['date_prevue']))) : '—' ?></td>
              <td><?= !empty($o['chirurgien_nom']) ? 'Dr ' . e(trim(($o['chirurgien_prenom'] ?? '') . ' ' . $o['chirurgien_nom'])) : '—' ?></td>
              <td><span class="sges-badge <?= $classeStatut((string) $o['statut']) ?>"><?= e(ucfirst(str_replace('_', ' ', (string) $o['statut']))) ?></span></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table></div>
    <?php endif; ?>
  </div>

<?php endif; ?>
