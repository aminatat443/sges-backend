<?php
$age = (new DateTime($patient['date_naissance']))->diff(new DateTime())->y;
$libellesStatutPatient = [
    'actif' => ['sges-badge-success', 'Actif'],
    'archive' => ['sges-badge-neutral', 'Archive'],
    'decede' => ['sges-badge-neutral', 'Decede'],
    'anonymise' => ['sges-badge-neutral', 'Anonymise'],
];
[$classeStatut, $libelleStatut] = $libellesStatutPatient[$patient['statut']] ?? ['sges-badge-neutral', $patient['statut']];
$initialesPatient = strtoupper(mb_substr($patient['prenom'], 0, 1) . mb_substr($patient['nom'], 0, 1));
// La carte patient (QR + groupe sanguin) est visible par tout le monde SAUF le caissier (aucun acces
// medical). Les ALLERGIES sur la carte ne s'affichent que si l'utilisateur a l'acces medical
// ($peutVoirAllergies) : le secretaire medical (administratif) ne les voit pas.
$estCaissier = ($_SESSION['role'] ?? '') === 'caissier';
$estSecretaire = in_array($_SESSION['role'] ?? '', ['secretaire', 'agent_accueil'], true);
$libellesGroupeSanguin = ['inconnu' => 'Non renseigne'];
$groupeSanguin = (string) ($patient['groupe_sanguin'] ?? 'inconnu');
$groupeSanguinLisible = $libellesGroupeSanguin[$groupeSanguin] ?? $groupeSanguin;
$allergiesTexte = trim((string) ($patient['allergies'] ?? ''));
$jetonQr = $cartePrincipale['qr_code'] ?? ($patient['numero_patient'] ?? '');

// Sections du dossier medical : [visible, libelle, chemin, icone].
$sectionsDossier = [
    // Rendez-vous, Consultations et Liste d'attente retires du dossier medical (16/07/2026) :
    // ces parcours se gerent depuis leurs modules dedies, pas depuis la fiche patient.
    [$peutVoirTraitements, 'Traitements', '/traitements', 'coeur-pouls'],
    [$peutVoirAllergies, 'Allergies', '/allergies', 'alerte'],
    [$peutVoirAntecedents, 'Antecedents medicaux', '/antecedents', 'coeur-pouls'],
    [$peutVoirVaccinations, 'Vaccinations', '/vaccinations', 'seringue'],
    [$peutVoirDocuments, 'Documents', '/documents', 'fichier'],
    [$peutVoirContacts, 'Contacts d\'urgence', '/contacts-urgence', 'utilisateur'],
    [$peutVoirAssurances, 'Assurances', '/assurances', 'bouclier'],
    [$peutVoirTransferts, 'Transferts', '/transferts', 'transfert'],
    [$peutFusionner, 'Fusion des doublons', '/fusion', 'fusion'],
    [$peutVoirCarte, 'Carte patient', '/carte', 'carte'],
    [$peutVoirJournalAcces, 'Journal d\'acces', '/journal-acces', 'horloge'],
];
$sectionsVisibles = array_filter($sectionsDossier, static fn (array $section): bool => (bool) $section[0]);
?>
<a href="<?= e(url('/patients')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Patients</a>

<div class="sges-page-entete">
  <div class="sges-entete-fiche">
    <span class="sges-avatar-grand"><?= e($initialesPatient) ?></span>
    <div class="min-w-0">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <h1><?= e($patient['prenom'] . ' ' . $patient['nom']) ?></h1>
        <span class="sges-badge <?= e($classeStatut) ?>"><?= e($libelleStatut) ?></span>
        <?php if (!empty($patient['confidentiel'])): ?>
          <span class="sges-badge sges-badge-danger" title="Dossier confidentiel : acces limite au medecin referent et aux administrateurs autorises">
            <?= sges_icone('cadenas', 12) ?> Confidentiel
          </span>
        <?php endif; ?>
        <?php if (($peutVoirAssurances ?? false) && ($patientAssure ?? false)): ?>
          <span class="sges-badge sges-badge-info" title="Couverture active<?= !empty($assuranceActive['compagnie']) ? ' : ' . e($assuranceActive['compagnie']) : (!empty($assuranceActive['nom_organisme']) ? ' : ' . e($assuranceActive['nom_organisme']) : '') ?>">
            <?= sges_icone('bouclier', 12) ?> Assure
          </span>
        <?php endif; ?>
      </div>
      <div class="meta">
        <span><?= e($patient['numero_patient'] ?? 'Sans numero') ?></span>
        <span class="point" aria-hidden="true"></span>
        <span><?= e((string) $age) ?> ans</span>
        <span class="point" aria-hidden="true"></span>
        <span><?= $patient['sexe'] === 'M' ? 'Masculin' : 'Feminin' ?></span>
        <?php if (($patient['groupe_sanguin'] ?? 'inconnu') !== 'inconnu'): ?>
          <span class="point" aria-hidden="true"></span>
          <span>Groupe <?= e($patient['groupe_sanguin']) ?></span>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="actions">
    <?php if ($patient['statut'] === 'actif'): ?>
      <?php if ($peutModifier): ?>
        <a href="<?= e(url('/patients/' . $patient['id'] . '/modifier')) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('crayon', 16) ?>Modifier</a>
      <?php endif; ?>
      <?php if ($peutDeclarerDeces): ?>
        <a href="<?= e(url('/patients/' . $patient['id'] . '/declarer-deces')) ?>" class="sges-btn sges-btn-secondary">Declarer le deces</a>
      <?php endif; ?>
      <button type="button" class="sges-btn sges-btn-secondary" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
              data-action="<?= e(url('/patients/' . $patient['id'] . '/archiver')) ?>"
              data-message="Archiver le dossier de <?= e($patient['prenom'] . ' ' . $patient['nom']) ?> ? Cette action utilise le Soft Delete (aucune donnee medicale n'est supprimee) mais le dossier ne sera plus modifiable.">
        <?= sges_icone('archive', 16) ?>Archiver
      </button>
    <?php elseif ($patient['statut'] === 'decede'): ?>
      <?php if ($peutDeclarerDeces): ?>
        <a href="<?= e(url('/patients/' . $patient['id'] . '/certificat-deces')) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('fichier', 16) ?>Certificat de deces (PDF)</a>
      <?php endif; ?>
    <?php elseif ($patient['statut'] === 'archive'): ?>      <?php if ($peutRestaurer): ?>
        <button type="button" class="sges-btn sges-btn-secondary" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                data-action="<?= e(url('/patients/' . $patient['id'] . '/restaurer')) ?>"
                data-message="Restaurer ce dossier ? Il redeviendra actif et de nouveau modifiable.">
          <?= sges_icone('rotation', 16) ?>Restaurer
        </button>
      <?php endif; ?>
      <?php if ($peutAnonymiser): ?>
        <button type="button" class="sges-btn sges-btn-danger" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
                data-action="<?= e(url('/patients/' . $patient['id'] . '/anonymiser')) ?>"
                data-message="Anonymiser ce dossier ? Cette action est irreversible : les donnees d'identite (nom, prenom, coordonnees) seront definitivement remplacees.">
          Anonymiser
        </button>
      <?php endif; ?>
    <?php endif; ?>
    <?php if ($peutAdmettre): ?>
      <a href="<?= e(url('/patients/' . $patient['id'] . '/hospitalisations/creer')) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('lit', 16) ?>Admettre</a>
    <?php elseif ($hospitalisationEnCours !== null): ?>
      <a href="<?= e(url('/hospitalisations/' . $hospitalisationEnCours['id'])) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('lit', 16) ?>Hospitalisation en cours</a>
    <?php endif; ?>
    <?php if ($peutActiverConfidentialite): ?>
      <button type="button" class="sges-btn sges-btn-secondary" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
              data-action="<?= e(url('/patients/' . $patient['id'] . '/confidentialite/activer')) ?>"
              data-message="Marquer ce dossier comme CONFIDENTIEL ? Vous en deviendrez le medecin referent : aucun autre praticien ne pourra le consulter ni le modifier (seuls vous et les administrateurs autorises y garderez acces). Toute tentative d'acces sera journalisee.">
        <?= sges_icone('cadenas', 16) ?>Rendre confidentiel
      </button>
    <?php endif; ?>
    <?php if ($peutDesactiverConfidentialite): ?>
      <button type="button" class="sges-btn sges-btn-secondary" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
              data-action="<?= e(url('/patients/' . $patient['id'] . '/confidentialite/desactiver')) ?>"
              data-message="Lever la confidentialite de ce dossier ? Il redeviendra accessible a tout le personnel autorise de l'etablissement.">
        <?= sges_icone('cadenas-ouvert', 16) ?>Lever la confidentialite
      </button>
    <?php endif; ?>
    <?php if (!$estSecretaire): // Vue 360 (synthese medicale) masquee pour le secretaire/agent d'accueil ?>
      <a href="<?= e(url('/patients/' . $patient['id'] . '/360')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('graphique', 16) ?>Vue 360°</a>
    <?php endif; ?>
  </div>
</div>

<?php if (!empty($patient['confidentiel']) && $medecinReferent !== null): ?>
  <div class="sges-alert sges-alert-warning d-flex gap-2 mb-4" role="alert">
    <span class="flex-shrink-0"><?= sges_icone('cadenas', 18) ?></span>
    <div>
      <strong>Dossier confidentiel.</strong>
      Medecin referent : Dr <?= e($medecinReferent['prenom'] . ' ' . $medecinReferent['nom']) ?>.
      Seuls le referent et les administrateurs autorises peuvent consulter ou modifier ce dossier ; chaque tentative d'acces est journalisee.
    </div>
  </div>
<?php endif; ?>

<?php if ($allergiesCritiques !== []): ?>
  <div class="sges-alert sges-alert-danger d-flex gap-2 mb-4" role="alert">
    <span class="flex-shrink-0"><?= sges_icone('alerte', 18) ?></span>
    <div>
      <strong>Allergies a risque eleve ou critique :</strong>
      <?= e(implode(', ', array_map(static fn (array $allergie): string => $allergie['nom_allergene'], $allergiesCritiques))) ?>
    </div>
  </div>
<?php endif; ?>

<?php
// #13 : antecedents marquants remontes en tete du dossier (fusion de la zone d'alerte Vue 360).
$categoriesAntecedent = [
    'maladie_chronique' => 'Maladie chronique',
    'chirurgie' => 'Chirurgie',
    'antecedent_familial' => 'Antecedent familial',
    'psychiatrique' => 'Psychiatrique',
    'obstetrical' => 'Obstetrical',
    'diagnostic' => 'Diagnostic',
];
$graviteAntecedent = ['faible' => 'sges-badge-neutral', 'moderee' => 'sges-badge-info', 'importante' => 'sges-badge-warning', 'critique' => 'sges-badge-danger'];
?>
<?php // Les antecedents medicaux sont affiches plus bas, apres la carte patient et les contacts d'urgence. ?>

<?php $afficheCarte = !$estCaissier; // carte patient : visible par tous sauf le caissier (aucun acces medical) ?>
<?php if ($afficheCarte || $peutVoirContacts): ?>
<div class="sges-cartes-cote mb-4">
<?php if ($afficheCarte): ?>
<div class="sges-card h-100 mb-0">
  <div class="sges-card-header">Carte patient</div>
  <div class="sges-card-body">
    <?php $statutCarte = $cartePrincipale !== null ? strtolower((string) $cartePrincipale['statut']) : null; ?>
    <div class="sges-carte-patient" style="max-width:480px;background:linear-gradient(135deg,var(--sges-primary-700),var(--sges-primary));border-radius:var(--sges-radius-lg);padding:18px 20px;color:#fff;box-shadow:var(--sges-shadow-md);">
      <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;">
        <div style="min-width:0;">
          <div style="font-size:11px;letter-spacing:.08em;text-transform:uppercase;opacity:.85;">CHU Novacare · Carte de sante</div>
          <div style="font-size:19px;font-weight:700;margin-top:6px;"><?= e($patient['prenom'] . ' ' . $patient['nom']) ?></div>
          <div style="font-size:12px;opacity:.9;"><?= e($patient['numero_patient'] ?? '') ?></div>
          <div style="display:flex;gap:18px;flex-wrap:wrap;margin-top:14px;">
            <div>
              <div style="font-size:10px;letter-spacing:.06em;text-transform:uppercase;opacity:.8;">Groupe sanguin</div>
              <div style="font-size:16px;font-weight:700;"><?= e($groupeSanguinLisible) ?></div>
            </div>
            <?php if ($peutVoirAllergies): // allergies masquees pour qui n'a pas l'acces medical (ex. secretaire) ?>
            <div style="min-width:0;">
              <div style="font-size:10px;letter-spacing:.06em;text-transform:uppercase;opacity:.8;">Allergies</div>
              <div style="font-size:13px;font-weight:600;max-width:220px;"><?= $allergiesTexte !== '' ? e($allergiesTexte) : 'Aucune connue' ?></div>
            </div>
            <?php endif; ?>
          </div>
        </div>
        <div style="text-align:center;flex-shrink:0;">
          <?php if (!empty($jetonQr)): ?>
            <div id="qr-carte-patient" data-qr="<?= e((string) $jetonQr) ?>"
                 style="background:#fff;border-radius:10px;padding:8px;width:104px;height:104px;display:flex;align-items:center;justify-content:center;">
              <span style="color:#0F172A;font-size:9px;font-family:monospace;word-break:break-all;">QR</span>
            </div>
          <?php endif; ?>
          <?php if ($statutCarte !== null): ?>
            <span class="sges-badge <?= $statutCarte === 'active' ? 'sges-badge-success' : 'sges-badge-warning' ?>" style="margin-top:8px;display:inline-block;"><?= e(ucfirst($cartePrincipale['statut'])) ?></span>
          <?php endif; ?>
        </div>
      </div>
      <?php if ($cartePrincipale !== null): ?>
        <div style="display:flex;justify-content:space-between;align-items:flex-end;margin-top:16px;padding-top:12px;border-top:1px solid rgba(255,255,255,.25);gap:12px;flex-wrap:wrap;">
          <div>
            <div style="font-size:10px;letter-spacing:.06em;text-transform:uppercase;opacity:.8;">Numero de carte</div>
            <div style="font-size:16px;font-weight:700;font-variant-numeric:tabular-nums;letter-spacing:.05em;"><?= e($cartePrincipale['numero_carte'] ?? 'N/A') ?></div>
          </div>
          <div style="text-align:right;">
            <div style="font-size:10px;opacity:.8;">Emise le <?= e(date('d/m/Y', strtotime($cartePrincipale['date_emission']))) ?></div>
            <div style="font-size:10px;opacity:.8;">Version <?= e((string) $cartePrincipale['version']) ?></div>
          </div>
        </div>
      <?php else: ?>
        <div style="margin-top:12px;padding-top:10px;border-top:1px solid rgba(255,255,255,.25);font-size:11px;opacity:.85;">Aucune carte physique active : les informations de securite restent disponibles ci-dessus.</div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.js"></script>
<script>
  // Rendu du QR de la carte patient (encode le jeton de la carte, ou le numero patient a defaut).
  (function () {
    var boite = document.getElementById('qr-carte-patient');
    if (!boite || typeof qrcode !== 'function') { return; }
    try {
      var qr = qrcode(0, 'M');
      qr.addData(boite.getAttribute('data-qr') || '');
      qr.make();
      boite.innerHTML = qr.createSvgTag({ cellSize: 3, margin: 0, scalable: true });
      var svg = boite.querySelector('svg');
      if (svg) { svg.setAttribute('width', '88'); svg.setAttribute('height', '88'); }
    } catch (e) { /* on garde le libelle de repli */ }
  })();
</script>
<?php endif; ?>

<?php if ($peutVoirContacts): // contacts d'urgence : cote a cote avec la carte patient ?>
<div class="sges-card h-100 mb-0">
  <div class="sges-card-header d-flex align-items-center gap-2"><?= sges_icone('utilisateur', 18) ?> Contacts d'urgence</div>
  <div class="sges-card-body">
    <?php if ($contactsUrgence === []): ?>
      <div class="text-secondary">Aucun contact d'urgence enregistre.</div>
    <?php else: ?>
      <div class="row g-3">
        <?php foreach ($contactsUrgence as $contact): ?>
          <div class="col-12">
            <div class="sges-cellule-personne">
              <span class="sges-avatar-table"><?= e(strtoupper(mb_substr((string) $contact['prenom'], 0, 1) . mb_substr((string) $contact['nom'], 0, 1))) ?></span>
              <div class="min-w-0">
                <div class="nom"><?= e($contact['prenom'] . ' ' . $contact['nom']) ?> <span class="text-secondary text-small">(<?= e(ucfirst((string) $contact['lien_parente'])) ?>)</span></div>
                <div class="secondaire"><?= e($contact['telephone_principal']) ?><?= !empty($contact['telephone_secondaire']) ? ' / ' . e($contact['telephone_secondaire']) : '' ?></div>
                <?php if (!empty($contact['email'])): ?><div class="secondaire"><?= e($contact['email']) ?></div><?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>
</div><?php // fin .sges-cartes-cote (carte patient + contacts d'urgence cote a cote) ?>
<?php endif; ?>

<?php if ($peutVoirTraitements ?? false): // traitements en cours : juste apres la carte patient, avant les antecedents ?>
<div class="sges-card mb-4">
  <div class="sges-card-header d-flex align-items-center gap-2">
    <?= sges_icone('coeur-pouls', 18) ?> Traitements en cours
    <a href="<?= e(url('/patients/' . $patient['id'] . '/traitements')) ?>" class="sges-lien ms-auto text-small">Tout voir</a>
  </div>
  <div class="sges-card-body">
    <?php if (($traitementsEnCours ?? []) === []): ?>
      <p class="text-secondary mb-0">Aucun traitement en cours.</p>
    <?php else: ?>
      <div class="table-responsive">
        <table class="sges-table" data-no-filtre>
          <thead><tr><th>Traitement</th><th>Depuis</th><th>Jusqu'au</th><th>Prescripteur</th><th>Statut</th></tr></thead>
          <tbody>
            <?php foreach ($traitementsEnCours as $t): ?>
              <?php $aRenouveler = ($t['statut'] ?? '') === 'a_renouveler'; ?>
              <tr>
                <td><strong><?= e($t['libelle'] ?? '—') ?></strong></td>
                <td><?= !empty($t['date_debut']) ? e(date('d/m/Y', strtotime((string) $t['date_debut']))) : '—' ?></td>
                <td><?= !empty($t['date_fin_prevue']) ? e(date('d/m/Y', strtotime((string) $t['date_fin_prevue']))) : '—' ?></td>
                <td><?= e(trim('Dr ' . ($t['medecin_prenom'] ?? '') . ' ' . ($t['medecin_nom'] ?? ''))) ?></td>
                <td><span class="sges-badge <?= $aRenouveler ? 'sges-badge-warning' : 'sges-badge-success' ?>"><?= $aRenouveler ? 'À renouveler' : 'En cours' ?></span></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<?php if ($peutVoirAntecedents ?? false): // antecedents medicaux : affiches apres la carte patient et les contacts ?>
<div class="sges-card mb-4">
  <div class="sges-card-header d-flex align-items-center gap-2">
    <?= sges_icone('coeur-pouls', 18) ?> Antecedents medicaux
    <a href="<?= e(url('/patients/' . $patient['id'] . '/antecedents')) ?>" class="sges-lien ms-auto text-small">Tout voir</a>
  </div>
  <div class="sges-card-body">
    <?php if (($antecedents ?? []) === []): ?>
      <div class="text-secondary">Aucun antecedent medical enregistre.</div>
    <?php else: ?>
      <div class="d-flex flex-column gap-2">
        <?php foreach ($antecedents as $antecedent): ?>
          <div class="d-flex align-items-start gap-2 flex-wrap">
            <span class="sges-badge <?= e($graviteAntecedent[$antecedent['gravite']] ?? 'sges-badge-neutral') ?>"><?= e(ucfirst((string) $antecedent['gravite'])) ?></span>
            <span style="font-weight:600;"><?= e($antecedent['libelle']) ?></span>
            <span class="text-secondary text-small"><?= e($categoriesAntecedent[$antecedent['categorie']] ?? $antecedent['categorie']) ?></span>
            <?php if (!empty($antecedent['statut']) && in_array($antecedent['statut'], ['critique', 'sous_surveillance'], true)): ?>
              <span class="sges-badge sges-badge-warning"><?= e(str_replace('_', ' ', ucfirst((string) $antecedent['statut']))) ?></span>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<div class="sges-card mb-4">
  <div class="sges-card-header">Informations administratives</div>
  <div class="sges-card-body">
    <div class="sges-fiche">
      <div>
        <div class="libelle">Telephone</div>
        <div class="valeur <?= empty($patient['telephone']) ? 'vide' : '' ?>"><?= e($patient['telephone'] ?? 'Non renseigne') ?></div>
      </div>
      <div>
        <div class="libelle">Email</div>
        <div class="valeur <?= empty($patient['email']) ? 'vide' : '' ?>"><?= e($patient['email'] ?? 'Non renseigne') ?></div>
      </div>
      <div>
        <div class="libelle">Adresse</div>
        <div class="valeur <?= empty($patient['adresse']) ? 'vide' : '' ?>"><?= e($patient['adresse'] ?? 'Non renseignee') ?></div>
      </div>
      <div>
        <div class="libelle">Dossier cree le</div>
        <div class="valeur"><?= e(date('d/m/Y', strtotime($patient['created_at']))) ?></div>
      </div>
    </div>
  </div>
</div>

<?php if ($sectionsVisibles !== []): ?>
  <h3 class="h4 mb-3"><?= $estSecretaire ? 'Dossier administratif' : 'Dossier medical' ?></h3>
  <div class="sges-tuiles">
    <?php foreach ($sectionsVisibles as [, $libelleSection, $cheminSection, $iconeSection]): ?>
      <a href="<?= e(url('/patients/' . $patient['id'] . $cheminSection)) ?>" class="sges-tuile">
        <span class="icone"><?= sges_icone($iconeSection, 17) ?></span>
        <?= e($libelleSection) ?>
        <span class="chevron"><?= sges_icone('chevron-droite', 16) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/../components/confirmation-modal.php'; ?>
