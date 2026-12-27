<?php
// Mode par defaut : identite inconnue (urgence vitale). Le checkbox bascule vers la recherche d'un
// patient connu. On se met en mode "connu" si l'infirmier a lance une recherche.
$dateNaissance = $dateNaissance ?? '';
$identiteConnue = $recherche !== '' || $dateNaissance !== '' || $patients !== [];
?>
<a href="<?= e(url('/urgences')) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Urgences</a>

<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone rouge"><?= sges_icone('coeur-pouls', 24) ?></span>
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Par defaut, l'arrivee se fait a identite inconnue (motif + priorite). Cochez la case si l'identite du patient est connue.</p>
    </div>
  </div>
</div>

<?php if (isset($erreurs['patient']) || isset($erreurs['capacite'])): ?>
  <div class="sges-alert sges-alert-danger d-flex gap-2 mb-4" style="max-width: 860px;">
    <span class="flex-shrink-0"><?= sges_icone('alerte', 18) ?></span>
    <div><?= e($erreurs['capacite'] ?? $erreurs['patient']) ?></div>
  </div>
<?php endif; ?>

<div class="sges-card mb-4 form-sges" style="max-width:860px;">
  <div class="sges-card-body">
    <label class="sges-choix-service" style="cursor:pointer;">
      <input type="checkbox" id="identite-connue" <?= $identiteConnue ? 'checked' : '' ?>
             onchange="document.getElementById('bloc-inconnu').style.display=this.checked?'none':'';document.getElementById('bloc-connu').style.display=this.checked?'':'none';">
      <span>L'identite du patient est connue</span>
    </label>
  </div>
</div>

<!-- Identite INCONNUE : motif + priorite seulement -->
<div id="bloc-inconnu" style="<?= $identiteConnue ? 'display:none;' : '' ?>">
  <div class="sges-card mb-4 form-sges" style="border-left:4px solid var(--sges-danger);max-width:860px;">
    <div class="sges-card-header">Patient inconnu &mdash; urgence vitale</div>
    <div class="sges-card-body">
      <p class="text-secondary mb-3">Patient inconscient ou identite inconnue : enregistrez immediatement l'arrivee avec le motif et la priorite. Un dossier provisoire est cree ; l'identite sera renseignee ensuite (edition de la fiche patient).</p>
      <form method="post" action="<?= e(url('/urgences/arrivee-inconnu')) ?>" class="row g-3">
        <?= csrf_field() ?>
        <div class="col-12 col-md-6">
          <label class="sges-label" for="motif-inconnu">Motif *</label>
          <input type="text" class="sges-input <?= isset($erreurs['motif']) ? 'is-invalid' : '' ?>" id="motif-inconnu" name="motif" value="<?= e($donnees['motif'] ?? '') ?>" placeholder="Detresse respiratoire, polytraumatisme...">
          <?php if (isset($erreurs['motif'])): ?><div class="invalid-feedback d-block"><?= e($erreurs['motif']) ?></div><?php endif; ?>
        </div>
        <div class="col-12 col-md-3">
          <label class="sges-label" for="niveau-inconnu">Priorite *</label>
          <select class="sges-select <?= isset($erreurs['niveau_triage']) ? 'is-invalid' : '' ?>" id="niveau-inconnu" name="niveau_triage" required>
            <option value="">Selectionner...</option>
            <?php foreach (($niveaux ?? []) as $val => $libelle): ?>
              <option value="<?= e($val) ?>" <?= ($donnees['niveau_triage'] ?? '') === $val ? 'selected' : '' ?>><?= e($libelle[0]) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['niveau_triage'])): ?><div class="invalid-feedback d-block"><?= e($erreurs['niveau_triage']) ?></div><?php endif; ?>
        </div>
        <div class="col-12 col-md-3">
          <label class="sges-label" for="medecin-inconnu">Affecter a un medecin</label>
          <select class="sges-select <?= isset($erreurs['medecin']) ? 'is-invalid' : '' ?>" id="medecin-inconnu" name="medecin_id">
            <option value="">Non affecte</option>
            <?php foreach (($medecinsDisponibles ?? []) as $m): ?>
              <option value="<?= e((string) $m['id']) ?>" <?= (string) ($donnees['medecin_id'] ?? '') === (string) $m['id'] ? 'selected' : '' ?>>Dr <?= e($m['prenom'] . ' ' . $m['nom']) ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['medecin'])): ?><div class="invalid-feedback d-block"><?= e($erreurs['medecin']) ?></div><?php endif; ?>
        </div>
        <div class="col-12">
          <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('coeur-pouls', 16) ?>Enregistrer l'arrivee (identite inconnue)</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Identite CONNUE : recherche du patient -->
<div id="bloc-connu" style="<?= $identiteConnue ? '' : 'display:none;' ?>">
  <form method="get" action="<?= e(url('/urgences/arrivee')) ?>" class="sges-card sges-filtres form-sges" role="search">
    <div class="sges-filtres-corps">
      <div class="champ champ-large">
        <label class="sges-label" for="filtre-q">Rechercher le patient</label>
        <input type="search" class="sges-input" id="filtre-q" name="q" value="<?= e($recherche) ?>"
               placeholder="Nom, prenom, numero patient...">
      </div>
      <div class="champ">
        <label class="sges-label" for="filtre-ddn">Date de naissance</label>
        <input type="date" class="sges-input" id="filtre-ddn" name="date_naissance" value="<?= e($dateNaissance) ?>" max="<?= e(date('Y-m-d')) ?>">
      </div>
      <div class="boutons">
        <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('recherche', 16) ?>Rechercher</button>
      </div>
    </div>
  </form>

  <?php if ($recherche !== '' && $patients === []): ?>
    <div class="sges-card form-sges">
      <div class="sges-vide">
        <?= sges_icone('utilisateur-plus', 36) ?>
        <h4 class="mt-2 mb-1" style="font-size:17px;">Aucun patient trouve</h4>
        <p class="mb-3">Le patient doit exister dans le SGES : creez son dossier puis revenez enregistrer l'arrivee.</p>
        <a href="<?= e(url('/patients/creer')) ?>" class="sges-btn sges-btn-secondary"><?= sges_icone('plus', 16) ?>Creer le dossier patient</a>
      </div>
    </div>
  <?php elseif ($patients !== []): ?>
    <form method="post" action="<?= e(url('/urgences')) ?>" class="form-sges">
      <?= csrf_field() ?>
      <input type="hidden" name="q" value="<?= e($recherche) ?>">
      <div class="sges-card mb-4">
        <div class="sges-card-header">Patient</div>
        <div class="sges-card-body">
          <div class="sges-choix-triage">
            <?php foreach ($patients as $index => $patient): ?>
              <label>
                <input type="radio" name="patient_id" value="<?= e((string) $patient['id']) ?>"
                       <?= (string) ($donnees['patient_id'] ?? ($index === 0 ? $patient['id'] : '')) === (string) $patient['id'] ? 'checked' : '' ?> required>
                <span class="sges-avatar-table"><?= e(strtoupper(mb_substr($patient['prenom'], 0, 1) . mb_substr($patient['nom'], 0, 1))) ?></span>
                <span>
                  <?= e($patient['prenom'] . ' ' . $patient['nom']) ?>
                  <span class="text-secondary text-small d-block" style="font-weight:400;">
                    <?= e($patient['numero_patient'] ?? '-') ?> - ne(e) le <?= e(date('d/m/Y', strtotime($patient['date_naissance']))) ?>
                  </span>
                </span>
              </label>
            <?php endforeach; ?>
          </div>
        </div>
      </div>

      <div class="sges-card">
        <div class="sges-card-header">Motif, priorite et affectation</div>
        <div class="sges-card-body">
          <div class="row g-3">
            <div class="col-12">
              <label class="sges-label" for="motif">Motif *</label>
              <textarea class="sges-input <?= isset($erreurs['motif']) ? 'is-invalid' : '' ?>" id="motif" name="motif" rows="2"
                        placeholder="Douleur thoracique, traumatisme, fievre elevee..." required><?= e($donnees['motif'] ?? '') ?></textarea>
              <?php if (isset($erreurs['motif'])): ?><div class="invalid-feedback d-block"><?= e($erreurs['motif']) ?></div><?php endif; ?>
            </div>
            <div class="col-12 col-md-6">
              <label class="sges-label" for="niveau-connu">Niveau de priorite *</label>
              <select class="sges-select <?= isset($erreurs['niveau_triage']) ? 'is-invalid' : '' ?>" id="niveau-connu" name="niveau_triage" required>
                <option value="">Selectionner...</option>
                <?php foreach (($niveaux ?? []) as $val => $libelle): ?>
                  <option value="<?= e($val) ?>" <?= ($donnees['niveau_triage'] ?? '') === $val ? 'selected' : '' ?>><?= e($libelle[0]) ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (isset($erreurs['niveau_triage'])): ?><div class="invalid-feedback d-block"><?= e($erreurs['niveau_triage']) ?></div><?php endif; ?>
            </div>
            <div class="col-12 col-md-6">
              <label class="sges-label" for="medecin-connu">Affecter a un medecin</label>
              <select class="sges-select <?= isset($erreurs['medecin']) ? 'is-invalid' : '' ?>" id="medecin-connu" name="medecin_id">
                <option value="">Non affecte (a affecter plus tard)</option>
                <?php foreach (($medecinsDisponibles ?? []) as $m): ?>
                  <option value="<?= e((string) $m['id']) ?>" <?= (string) ($donnees['medecin_id'] ?? '') === (string) $m['id'] ? 'selected' : '' ?>>Dr <?= e($m['prenom'] . ' ' . $m['nom']) ?></option>
                <?php endforeach; ?>
              </select>
              <?php if (isset($erreurs['medecin'])): ?><div class="invalid-feedback d-block"><?= e($erreurs['medecin']) ?></div><?php endif; ?>
            </div>
          </div>
        </div>
      </div>

      <div class="sges-form-pied">
        <a href="<?= e(url('/urgences')) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
        <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('coeur-pouls', 16) ?>Enregistrer l'arrivee</button>
      </div>
    </form>
  <?php endif; ?>
</div>
