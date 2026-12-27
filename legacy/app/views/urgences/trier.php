<a href="<?= e(url('/urgences/' . $passage['id'])) ?>" class="sges-lien-retour"><?= sges_icone('retour', 15) ?>Passage aux urgences</a>

<div class="sges-page-entete">
  <div class="sges-entete-titre">
    <span class="sges-entete-icone rouge"><?= sges_icone('alerte', 24) ?></span>
    <div>
      <h1><?= e($titre) ?></h1>
      <p class="sous-titre">Arrive a <?= e(date('H:i', strtotime($passage['heure_arrivee']))) ?> - <?= e($passage['motif']) ?></p>
    </div>
  </div>
</div>

<form method="post" action="<?= e(url('/urgences/' . $passage['id'] . '/trier')) ?>" class="form-sges">
  <?= csrf_field() ?>

  <div class="sges-card mb-4">
    <div class="sges-card-header">Niveau de priorite medicale *</div>
    <div class="sges-card-body">
      <div class="sges-choix-triage">
        <?php foreach ($niveaux as $valeur => [$libelle, $classe]): ?>
          <label>
            <input type="radio" name="niveau_triage" value="<?= e($valeur) ?>"
                   <?= ($donnees['niveau_triage'] ?? '') === $valeur ? 'checked' : '' ?> required>
            <span class="sges-badge <?= e($classe) ?>"><?= e($libelle) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
      <?php if (isset($erreurs['niveau_triage'])): ?><div class="invalid-feedback d-block mt-2"><?= e($erreurs['niveau_triage']) ?></div><?php endif; ?>
    </div>
  </div>

  <div class="sges-card">
    <div class="sges-card-header">Observations et installation</div>
    <div class="sges-card-body">
      <div class="row g-3">
        <div class="col-12">
          <label class="sges-label" for="observations_triage">Observations de triage</label>
          <textarea class="sges-input" id="observations_triage" name="observations_triage" rows="2"
                    placeholder="Constantes, etat general, douleurs..."><?= e($donnees['observations_triage'] ?? '') ?></textarea>
        </div>
        <div class="col-12 col-md-6">
          <label class="sges-label" for="lit_id">Lit de salle d'urgence (optionnel)</label>
          <select class="sges-select <?= isset($erreurs['lit_id']) ? 'is-invalid' : '' ?>" id="lit_id" name="lit_id">
            <option value="">Aucun pour le moment</option>
            <?php foreach ($litsUrgence as $lit): ?>
              <option value="<?= e((string) $lit['id']) ?>" <?= (string) ($donnees['lit_id'] ?? '') === (string) $lit['id'] ? 'selected' : '' ?>>
                <?= e($lit['chambre_nom'] . ' - ' . $lit['numero']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <?php if (isset($erreurs['lit_id'])): ?><div class="invalid-feedback"><?= e($erreurs['lit_id']) ?></div><?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <div class="sges-form-pied">
    <a href="<?= e(url('/urgences/' . $passage['id'])) ?>" class="sges-btn sges-btn-secondary">Annuler</a>
    <button type="submit" class="sges-btn sges-btn-primary"><?= sges_icone('coche', 16) ?>Valider le triage</button>
  </div>
</form>
