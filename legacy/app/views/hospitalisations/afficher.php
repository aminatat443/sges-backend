<?php
$enCours = $hospitalisation['statut'] === 'en_cours';
$initialesPatient = strtoupper(mb_substr($hospitalisation['patient_prenom'], 0, 1) . mb_substr($hospitalisation['patient_nom'], 0, 1));
?>
<a href="<?= e(url('/hospitalisations')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Hospitalisations</a>

<div class="sges-page-entete">
  <div class="sges-entete-fiche">
    <span class="sges-avatar-grand"><?= e($initialesPatient) ?></span>
    <div class="min-w-0">
      <div class="d-flex align-items-center gap-2 flex-wrap">
        <h1><?= e($hospitalisation['patient_prenom'] . ' ' . $hospitalisation['patient_nom']) ?></h1>
        <span class="sges-badge <?= $enCours ? 'sges-badge-info' : 'sges-badge-neutral' ?>"><?= $enCours ? 'Hospitalise' : 'Sorti' ?></span>
      </div>
      <div class="meta">
        <span><?= e($hospitalisation['numero_patient'] ?? '-') ?></span>
        <span class="point" aria-hidden="true"></span>
        <span><?= e($hospitalisation['service_nom']) ?></span>
        <span class="point" aria-hidden="true"></span>
        <span><?= e($hospitalisation['chambre_nom'] . ' - ' . $hospitalisation['lit_numero']) ?></span>
      </div>
    </div>
  </div>
  <div class="actions">
    <a href="<?= e(url('/patients/' . $hospitalisation['patient_id'])) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('utilisateur', 16) ?>Dossier patient</a>
    <?php if ($peutPrescrireTraitement ?? false): ?>
      <a href="<?= e(url('/patients/' . $hospitalisation['patient_id'] . '/traitements/creer')) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('coeur-pouls', 16) ?>Prescrire un traitement</a>
    <?php endif; ?>
    <?php if (!$enCours): // hospitalisation terminee : bon de sortie telechargeable / imprimable ?>
      <a href="<?= e(url('/hospitalisations/' . $hospitalisation['id'] . '/bon-sortie')) ?>" class="sges-btn sges-btn-secondary" target="_blank"><?= sges_icone('telecharger', 16) ?>Bon de sortie (PDF)</a>
    <?php endif; ?>
    <?php if ($peutSortir): ?>
      <button type="button" class="sges-btn sges-btn-primary" data-bs-toggle="modal" data-bs-target="#modal-confirmation"
              data-action="<?= e(url('/hospitalisations/' . $hospitalisation['id'] . '/sortir')) ?>"
              data-message="Prononcer la sortie de <?= e($hospitalisation['patient_prenom'] . ' ' . $hospitalisation['patient_nom']) ?> ? La date de sortie sera horodatee et le lit <?= e($hospitalisation['lit_numero']) ?> sera libere (mettez la chambre en nettoyage si besoin).">
        <?= sges_icone('coche', 16) ?>Prononcer la sortie
      </button>
    <?php endif; ?>
  </div>
</div>

<div class="sges-card mb-4">
  <div class="sges-card-header">Sejour</div>
  <div class="sges-card-body">
    <div class="sges-fiche mb-4">
      <div>
        <div class="libelle">Service</div>
        <div class="valeur"><?= e($hospitalisation['service_nom']) ?></div>
      </div>
      <div>
        <div class="libelle">Chambre / Lit</div>
        <div class="valeur"><?= e($hospitalisation['chambre_nom'] . ' - ' . $hospitalisation['lit_numero']) ?><?= $hospitalisation['etage'] !== null ? e(' (' . $hospitalisation['etage'] . ')') : '' ?></div>
      </div>
      <div>
        <div class="libelle">Medecin responsable</div>
        <div class="valeur">Dr <?= e($hospitalisation['medecin_prenom'] . ' ' . $hospitalisation['medecin_nom']) ?></div>
      </div>
      <div>
        <div class="libelle">Admission</div>
        <div class="valeur"><?= e(date('d/m/Y H:i', strtotime($hospitalisation['date_admission']))) ?></div>
      </div>
      <div>
        <div class="libelle">Sortie prevue</div>
        <div class="valeur <?= $hospitalisation['date_sortie_prevue'] === null ? 'vide' : '' ?>">
          <?= $hospitalisation['date_sortie_prevue'] !== null ? e(date('d/m/Y', strtotime($hospitalisation['date_sortie_prevue']))) : 'Non renseignee' ?>
        </div>
      </div>
      <div>
        <div class="libelle">Sortie effective</div>
        <div class="valeur <?= $hospitalisation['date_sortie'] === null ? 'vide' : '' ?>">
          <?= $hospitalisation['date_sortie'] !== null ? e(date('d/m/Y H:i', strtotime($hospitalisation['date_sortie']))) : ($enCours ? 'En cours' : '-') ?>
        </div>
      </div>
    </div>

    <div class="sges-fiche" style="grid-template-columns: 1fr;">
      <div>
        <div class="libelle">Motif d'admission</div>
        <div class="valeur"><?= nl2br(e($hospitalisation['motif'])) ?></div>
      </div>
    </div>
  </div>
</div>

<?php if ($peutTransferer): ?>
  <div class="sges-card">
    <div class="sges-card-header">Transferer vers un autre lit</div>
    <div class="sges-card-body">
      <form method="post" action="<?= e(url('/hospitalisations/' . $hospitalisation['id'] . '/transferer')) ?>" class="sges-filtres-corps p-0">
        <?= csrf_field() ?>
        <div class="champ champ-large">
          <label class="sges-label" for="transfert-lit">Lit de destination (l'ancien lit sera libéré)</label>
          <select class="sges-select" id="transfert-lit" name="lit_id" required>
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
        <div class="boutons">
          <button type="submit" class="sges-btn sges-btn-secondary"><?= sges_icone('transfert', 16) ?>Transferer</button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<?php include __DIR__ . '/../components/confirmation-modal.php'; ?>
