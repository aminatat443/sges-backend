<?php
[$libelleStatut, $classeStatut] = $statuts[$passage['statut']];
$initialesPatient = strtoupper(mb_substr($passage['patient_prenom'], 0, 1) . mb_substr($passage['patient_nom'], 0, 1));
$agePatient = (new DateTime($passage['date_naissance']))->diff(new DateTime())->y;
$chronologie = array_filter([
    ['Arrivee', $passage['heure_arrivee']],
    ['Triage' . ($passage['triage_par'] !== null ? ' par ' . $passage['triage_prenom'] . ' ' . $passage['triage_nom'] : ''), $passage['heure_triage']],
    ['Prise en charge' . ($passage['medecin_id'] !== null ? ' par Dr ' . $passage['medecin_prenom'] . ' ' . $passage['medecin_nom'] : ''), $passage['heure_prise_en_charge']],
    [$passage['statut'] === 'hospitalise' ? 'Hospitalisation' : 'Sortie', $passage['heure_sortie']],
], static fn (array $etape): bool => $etape[1] !== null);
?>
<a href="<?= e(url('/urgences')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Urgences</a>

<div class="sges-page-entete">
  <div class="sges-entete-fiche">
    <span class="sges-avatar-grand"><?= e($initialesPatient) ?></span>
    <div class="min-w-0">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <h1><?= e($passage['patient_prenom'] . ' ' . $passage['patient_nom']) ?></h1>
        <span class="sges-badge <?= e($classeStatut) ?>"><?= e($libelleStatut) ?></span>
        <?php if ($passage['niveau_triage'] !== null): ?>
          <?php [$libelleNiveau, $classeNiveau] = $niveaux[$passage['niveau_triage']]; ?>
          <span class="sges-badge <?= e($classeNiveau) ?>"><?= e($libelleNiveau) ?></span>
        <?php endif; ?>
      </div>
      <div class="meta">
        <span><?= e($passage['numero_patient'] ?? '-') ?></span>
        <span class="point" aria-hidden="true"></span>
        <span><?= e((string) $agePatient) ?> ans</span>
        <span class="point" aria-hidden="true"></span>
        <span>Arrive a <?= e(date('H:i', strtotime($passage['heure_arrivee']))) ?></span>
        <?php if ($passage['lit_id'] !== null): ?>
          <span class="point" aria-hidden="true"></span>
          <span><?= e($passage['chambre_nom'] . ' - ' . $passage['lit_numero']) ?></span>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="actions">
    <a href="<?= e(url('/patients/' . $passage['patient_id'])) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('utilisateur', 16) ?>Dossier patient</a>
    <?php if ($peutTrier): ?>
      <a href="<?= e(url('/urgences/' . $passage['id'] . '/trier')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('alerte', 16) ?>Trier</a>
    <?php endif; ?>
    <?php if ($peutPrendreEnCharge): ?>
      <form method="post" action="<?= e(url('/urgences/' . $passage['id'] . '/prendre-en-charge')) ?>" class="m-0">
        <?= csrf_field() ?>
        <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('stethoscope', 16) ?>Prendre en charge</button>
      </form>
    <?php endif; ?>
    <?php if ($peutSortir): ?>
      <button type="button" class="sges-btn sges-btn-secondary" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
              data-action="<?= e(url('/urgences/' . $passage['id'] . '/sortir')) ?>"
              data-message="Prononcer la sortie de <?= e($passage['patient_prenom'] . ' ' . $passage['patient_nom']) ?> des urgences ? L'heure de sortie sera horodatee<?= $passage['lit_id'] !== null ? ' et le lit passera en nettoyage' : '' ?>.">
        <?= sges_icone('coche', 16) ?>Prononcer la sortie
      </button>
    <?php endif; ?>
  </div>
</div>

<?php if (($affectationResultat ?? null) === 'ok'): ?>
  <div class="sges-alert sges-alert-success mb-3">Patiente affectee au medecin : il est alerte immediatement sur son dashboard.</div>
<?php elseif (($affectationResultat ?? null) === 'echec'): ?>
  <div class="sges-alert sges-alert-danger mb-3">Affectation impossible : le medecin est deja avec une patiente en cours, ou aucun medecin n'a ete selectionne.</div>
<?php endif; ?>

<?php if (($_GET['demande'] ?? null) === 'hospitalisation'): ?>
  <div class="sges-alert sges-alert-success mb-3">Transfert en hospitalisation demande : l'infirmier urgentiste en chef est notifie et va realiser le transfert.</div>
<?php endif; ?>

<div class="row g-3">
  <div class="col-12 col-xl-7">
    <?php if ($peutAffecter ?? false): ?>
      <div class="sges-card mb-4">
        <div class="sges-card-header">Affecter a un medecin</div>
        <div class="sges-card-body">
          <?php if (($medecinsDisponibles ?? []) === []): ?>
            <div class="text-secondary">Aucun medecin urgentiste disponible : tous sont deja avec une patiente en cours.</div>
          <?php else: ?>
            <form method="post" action="<?= e(url('/urgences/' . $passage['id'] . '/affecter')) ?>" class="sges-filtres-corps p-0">
              <?= csrf_field() ?>
              <div class="champ champ-large">
                <select class="sges-select" name="medecin_id" required aria-label="Medecin a qui affecter la patiente">
                  <option value="">Selectionner un medecin disponible...</option>
                  <?php foreach ($medecinsDisponibles as $m): ?>
                    <option value="<?= e((string) $m['id']) ?>">Dr <?= e($m['prenom'] . ' ' . $m['nom']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="boutons">
                <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('stethoscope', 16) ?>Affecter</button>
              </div>
            </form>
            <div class="sges-aide">L'affectation declenche une alerte (sonore) sur le dashboard du medecin, jusqu'a la prise en charge. Un medecin deja avec une patiente en cours n'apparait pas.</div>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <div class="sges-card mb-4">
      <div class="sges-card-header">Passage</div>
      <div class="sges-card-body">
        <div class="sges-fiche mb-4">
          <div>
            <div class="libelle">Priorite</div>
            <div class="valeur">
              <?php if ($passage['niveau_triage'] !== null): ?>
                <?php [$libelleNiveau, $classeNiveau] = $niveaux[$passage['niveau_triage']]; ?>
                <span class="sges-badge <?= e($classeNiveau) ?>"><?= e($libelleNiveau) ?></span>
              <?php else: ?>
                <span class="sges-badge sges-badge-neutral">Non trie</span>
              <?php endif; ?>
            </div>
          </div>
          <div>
            <div class="libelle">Medecin affecte</div>
            <div class="valeur <?= $passage['medecin_id'] === null ? 'vide' : '' ?>">
              <?= $passage['medecin_id'] !== null ? 'Dr ' . e($passage['medecin_prenom'] . ' ' . $passage['medecin_nom']) : 'Aucun' ?>
            </div>
          </div>
          <div>
            <div class="libelle">Salle / Lit</div>
            <div class="valeur <?= $passage['lit_id'] === null ? 'vide' : '' ?>">
              <?= $passage['lit_id'] !== null ? e($passage['chambre_nom'] . ' - ' . $passage['lit_numero']) : 'Aucun' ?>
            </div>
          </div>
          <?php if ($passage['hospitalisation_id'] !== null): ?>
            <div>
              <div class="libelle">Hospitalisation</div>
              <div class="valeur"><a href="<?= e(url('/hospitalisations/' . $passage['hospitalisation_id'])) ?>">Hospitalisation #<?= e((string) $passage['hospitalisation_id']) ?></a></div>
            </div>
          <?php endif; ?>
        </div>

        <div class="sges-fiche" style="grid-template-columns: 1fr;">
          <div>
            <div class="libelle">Motif d'arrivee</div>
            <div class="valeur"><?= nl2br(e($passage['motif'])) ?></div>
          </div>
          <?php if (!empty($passage['observations_triage'])): ?>
            <div>
              <div class="libelle">Observations de triage</div>
              <div class="valeur"><?= nl2br(e($passage['observations_triage'])) ?></div>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <?php if ($peutDemanderHospitalisation ?? false): // le medecin demande le transfert ; l'infirmier urgentiste le realise ?>
      <div class="sges-card mb-4">
        <div class="sges-card-header">Orientation</div>
        <div class="sges-card-body">
          <?php if ($hospitalisationDemandee ?? false): ?>
            <div class="sges-alert sges-alert-info d-flex gap-2 m-0">
              <span class="flex-shrink-0"><?= sges_icone('info', 18) ?></span>
              <div>Transfert en hospitalisation <strong>demande</strong>. L'infirmier urgentiste en chef a ete notifie et va choisir un lit pour realiser le transfert.</div>
            </div>
          <?php else: ?>
            <p class="text-secondary mb-3">Si le patient doit etre hospitalise, demandez le transfert : l'infirmier urgentiste en chef sera notifie et realisera l'admission (choix du lit). Pour un retour a domicile, utilisez « Prononcer la sortie ».</p>
            <form method="post" action="<?= e(url('/urgences/' . $passage['id'] . '/demander-hospitalisation')) ?>" class="m-0">
              <?= csrf_field() ?>
              <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('lit', 16) ?>Transferer en hospitalisation</button>
            </form>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($peutSoigner ?? false): // section reservee a l'infirmier urgentiste (le medecin ne la voit pas) ?>
    <div class="sges-card mb-4">
      <div class="sges-card-header">Soins et actes realises</div>
      <div class="sges-card-body">
        <form method="post" action="<?= e(url('/urgences/' . $passage['id'] . '/soins')) ?>">
          <?= csrf_field() ?>
          <label class="sges-label" for="soins_urgence">Soins et actes realises pendant l'urgence (rempli par l'infirmier)</label>
          <textarea class="sges-input" id="soins_urgence" name="soins_urgence" rows="4"
                    placeholder="Ex : oxygenotherapie 3 L/min, perfusion NaCl 0,9%, paracetamol 1g IV, surveillance des constantes /15 min, ECG realise..."><?= e($passage['soins_urgence'] ?? '') ?></textarea>
          <div class="d-flex justify-content-end mt-2">
            <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('coche', 16) ?>Enregistrer les soins</button>
          </div>
        </form>
      </div>
    </div>
    <?php endif; ?>

    <?php if (($peutPrescrireTraitement ?? false) && $passage['statut'] === 'hospitalise'): // la patiente hospitalisee : le medecin prescrit les traitements a faire ?>
    <div class="sges-card mb-4">
      <div class="sges-card-header">Traitements a faire</div>
      <div class="sges-card-body">
        <p class="text-secondary mb-3">La patiente est hospitalisee. Vous pouvez prescrire les traitements et soins a poursuivre.</p>
        <a href="<?= e(url('/patients/' . $passage['patient_id'] . '/traitements/creer')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('coeur-pouls', 16) ?>Prescrire un traitement</a>
        <a href="<?= e(url('/patients/' . $passage['patient_id'] . '/traitements')) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('presse-papiers', 16) ?>Voir les traitements</a>
      </div>
    </div>
    <?php endif; ?>

    <?php if ($peutAttribuerLit && $litsUrgence !== []): ?>
      <div class="sges-card mb-4">
        <div class="sges-card-header"><?= $passage['lit_id'] !== null ? 'Changer de lit' : 'Attribuer un lit de salle d\'urgence' ?></div>
        <div class="sges-card-body">
          <form method="post" action="<?= e(url('/urgences/' . $passage['id'] . '/attribuer-lit')) ?>" class="sges-filtres-corps p-0">
            <?= csrf_field() ?>
            <div class="champ champ-large">
              <select class="sges-select" name="lit_id" required aria-label="Lit de salle d'urgence">
                <option value="">Selectionner un lit libre...</option>
                <?php foreach ($litsUrgence as $lit): ?>
                  <option value="<?= e((string) $lit['id']) ?>"><?= e($lit['chambre_nom'] . ' - ' . $lit['numero']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="boutons">
              <button type="submit" class="sges-btn sges-btn-secondary"><?= sges_icone('lit', 16) ?>Attribuer</button>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($peutHospitaliser): ?>
      <div class="sges-card">
        <div class="sges-card-header">Transferer vers une hospitalisation</div>
        <div class="sges-card-body">
          <?php if ($hospitalisationDemandee ?? false): ?>
            <div class="sges-alert sges-alert-warning d-flex gap-2 mb-3">
              <span class="flex-shrink-0"><?= sges_icone('alerte', 18) ?></span>
              <div>Le medecin a <strong>demande le transfert</strong> de ce patient en hospitalisation. Choisissez un lit disponible ci-dessous pour le realiser.</div>
            </div>
          <?php endif; ?>
          <form method="post" action="<?= e(url('/urgences/' . $passage['id'] . '/hospitaliser')) ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
              <div class="col-12 col-md-7">
                <label class="sges-label" for="hosp-lit">Lit d'hospitalisation *</label>
                <select class="sges-select" id="hosp-lit" name="lit_id" required>
                  <option value="">Selectionner un lit libre...</option>
                  <?php foreach ($litsParService as $nomService => $litsService): ?>
                    <optgroup label="<?= e($nomService) ?>">
                      <?php foreach ($litsService as $lit): ?>
                        <option value="<?= e((string) $lit['id']) ?>"><?= e($lit['chambre_nom'] . ' - ' . $lit['numero']) ?></option>
                      <?php endforeach; ?>
                    </optgroup>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="col-12 col-md-5">
                <label class="sges-label" for="hosp-sortie">Sortie prevue</label>
                <input type="date" class="sges-input" id="hosp-sortie" name="date_sortie_prevue">
              </div>
              <div class="col-12">
                <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('lit', 16) ?>Hospitaliser le patient</button>
                <div class="sges-aide">Cree une admission reelle (le lit d'hospitalisation passe a Occupe) et clot ce passage aux urgences.</div>
              </div>
            </div>
          </form>
        </div>
      </div>
    <?php endif; ?>
    <?php if ($peutBonSortie ?? false): // sortie prononcee : bon de sortie a telecharger / imprimer pour signature du patient ?>
      <div class="sges-card mb-4">
        <div class="sges-card-header">Bon de sortie</div>
        <div class="sges-card-body">
          <p class="text-secondary mb-3">La sortie a ete prononcee. Telechargez ou imprimez le bon de sortie afin de le faire signer au patient.</p>
          <a href="<?= e(url('/urgences/' . $passage['id'] . '/bon-sortie')) ?>" class="sges-btn sges-btn-primary"><?= sges_icone('telecharger', 16) ?>Telecharger le bon de sortie</a>
          <a href="<?= e(url('/urgences/' . $passage['id'] . '/bon-sortie?inline=1')) ?>" target="_blank" rel="noopener" class="sges-btn sges-btn-secondary"><?= sges_icone('imprimer', 16) ?>Imprimer</a>
        </div>
      </div>
    <?php endif; ?>

    <?php // Section Documents : pieces liees a ce passage aux urgences (+ hospitalisation si elle existe)
      $hospLiee = $hospitalisationLiee ?? null;
      $docsLies = $documents ?? [];
      $aDocuments = ($peutBonSortie ?? false) || $hospLiee !== null || $docsLies !== [];
    ?>
    <div class="sges-card mb-4">
      <div class="sges-card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <span>Documents</span>
        <a href="<?= e(url('/patients/' . $passage['patient_id'] . '/documents')) ?>" class="text-small"><?= sges_icone('lien-externe', 14) ?> Dossier documentaire du patient</a>
      </div>
      <div class="sges-card-body">
        <?php if (!$aDocuments): ?>
          <div class="text-secondary">Aucun document lie a ce passage pour le moment.</div>
        <?php else: ?>
          <?php if ($peutBonSortie ?? false): ?>
            <div class="sges-liste-item">
              <span class="sges-stat-icone" style="width:38px;height:38px;"><?= sges_icone('fichier', 17) ?></span>
              <div class="min-w-0">
                <div class="titre">Bon de sortie des urgences</div>
                <div class="description">Document genere &mdash; PDF imprimable pour signature du patient</div>
              </div>
              <div class="d-flex align-items-center gap-2 ms-auto flex-shrink-0">
                <a href="<?= e(url('/urgences/' . $passage['id'] . '/bon-sortie?inline=1')) ?>" target="_blank" rel="noopener" class="sges-btn-icone" title="Ouvrir / imprimer" aria-label="Ouvrir / imprimer"><?= sges_icone('imprimer') ?></a>
                <a href="<?= e(url('/urgences/' . $passage['id'] . '/bon-sortie')) ?>" class="sges-btn-icone primaire" title="Telecharger" aria-label="Telecharger"><?= sges_icone('telecharger') ?></a>
              </div>
            </div>
          <?php endif; ?>
          <?php if ($hospLiee !== null): ?>
            <div class="sges-liste-item">
              <span class="sges-stat-icone" style="width:38px;height:38px;"><?= sges_icone('lit', 17) ?></span>
              <div class="min-w-0">
                <div class="titre">Hospitalisation #<?= e((string) $hospLiee['id']) ?></div>
                <div class="description"><?= e($hospLiee['service_nom'] ?? 'Service') ?><?= !empty($hospLiee['date_admission']) ? ' &mdash; admis le ' . e(date('d/m/Y', strtotime($hospLiee['date_admission']))) : '' ?></div>
              </div>
              <div class="d-flex align-items-center gap-2 ms-auto flex-shrink-0">
                <a href="<?= e(url('/hospitalisations/' . $hospLiee['id'] . '/bon-sortie')) ?>" target="_blank" rel="noopener" class="sges-btn-icone" title="Bon de sortie hospitalisation (PDF)" aria-label="Bon de sortie hospitalisation"><?= sges_icone('fichier') ?></a>
                <a href="<?= e(url('/hospitalisations/' . $hospLiee['id'])) ?>" class="sges-btn-icone primaire" title="Ouvrir l'hospitalisation" aria-label="Ouvrir l'hospitalisation"><?= sges_icone('oeil') ?></a>
              </div>
            </div>
          <?php endif; ?>
          <?php foreach ($docsLies as $doc): ?>
            <div class="sges-liste-item">
              <span class="sges-stat-icone sges-icone-neutre" style="width:38px;height:38px;"><?= sges_icone('fichier', 17) ?></span>
              <div class="min-w-0">
                <div class="titre"><?= e($doc['titre']) ?></div>
                <div class="description"><?= e(ucfirst((string) $doc['categorie'])) ?> &mdash; <?= e($doc['module_origine']) ?><?= !empty($doc['date_document']) ? ' &mdash; ' . e(date('d/m/Y', strtotime($doc['date_document']))) : '' ?></div>
              </div>
              <div class="d-flex align-items-center gap-2 ms-auto flex-shrink-0">
                <?php if (!empty($doc['nom_fichier_stockage'])): ?>
                  <a href="<?= e(url('/patients/' . $passage['patient_id'] . '/documents/' . $doc['id'] . '/telecharger')) ?>" class="sges-btn-icone primaire" title="Telecharger" aria-label="Telecharger"><?= sges_icone('telecharger') ?></a>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-12 col-xl-5">
    <div class="sges-card">
      <div class="sges-card-header">Chronologie du passage</div>
      <div class="sges-card-body">
        <div class="sges-timeline">
          <?php foreach ($chronologie as [$libelleEtape, $horodatage]): ?>
            <div class="sges-timeline-item">
              <span class="sges-badge sges-badge-primary"><?= e(date('H:i', strtotime($horodatage))) ?></span>
              <span><?= e($libelleEtape) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../components/confirmation-modal.php'; ?>
