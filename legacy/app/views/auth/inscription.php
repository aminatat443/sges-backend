<?php
$logoUrl = asset('images/logo.svg');
$v = static fn (string $cle): string => e((string) ($donnees[$cle] ?? ''));
$err = static fn (string $cle): string => isset($erreurs[$cle]) ? '<div class="invalide">' . e($erreurs[$cle]) . '</div>' : '';
?>
<div class="portail-auth-wrap">
  <div class="portail-auth" style="max-width:520px;">
    <div class="portail-auth-entete">
      <img src="<?= e($logoUrl) ?>" alt="CHU Novacare">
      <h1>Créer un compte</h1>
      <p>Prenez rendez-vous et suivez vos soins en ligne au CHU Novacare</p>
    </div>

    <form method="post" action="<?= e(url('/connexion/google')) ?>" class="m-0">
      <?= csrf_field() ?>
      <button type="submit" class="portail-google">
        <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9 3.6l6.7-6.7C35.6 2.6 30.2 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.8 6.1C12.2 13.6 17.6 9.5 24 9.5z"/><path fill="#4285F4" d="M46.1 24.6c0-1.6-.1-3.1-.4-4.6H24v9.1h12.4c-.5 2.9-2.1 5.4-4.6 7.1l7.1 5.5c4.2-3.9 6.6-9.6 6.6-16.5z"/><path fill="#FBBC05" d="M10.4 28.3c-.5-1.4-.7-2.9-.7-4.3s.3-2.9.7-4.3l-7.8-6.1C1 16.7 0 20.2 0 24s1 7.3 2.6 10.4l7.8-6.1z"/><path fill="#34A853" d="M24 48c6.2 0 11.4-2 15.2-5.5l-7.1-5.5c-2 1.4-4.6 2.2-8.1 2.2-6.4 0-11.8-4.1-13.6-9.8l-7.8 6.1C6.5 42.6 14.6 48 24 48z"/></svg>
        S'inscrire avec Google
      </button>
    </form>
    <div class="portail-sep">ou avec votre e-mail</div>

    <form method="post" action="<?= e(url('/inscription')) ?>">
      <?= csrf_field() ?>
      <div class="portail-champs-2">
        <div class="portail-champ">
          <label for="prenom">Prénom</label>
          <input type="text" id="prenom" name="prenom" value="<?= $v('prenom') ?>" required>
          <?= $err('prenom') ?>
        </div>
        <div class="portail-champ">
          <label for="nom">Nom</label>
          <input type="text" id="nom" name="nom" value="<?= $v('nom') ?>" required>
          <?= $err('nom') ?>
        </div>
      </div>
      <div class="portail-champ">
        <label for="email">Adresse e-mail</label>
        <input type="email" id="email" name="email" value="<?= $v('email') ?>" required placeholder="vous@exemple.sn">
        <?= $err('email') ?>
      </div>
      <div class="portail-champs-2">
        <div class="portail-champ">
          <label for="date_naissance">Date de naissance</label>
          <input type="date" id="date_naissance" name="date_naissance" value="<?= $v('date_naissance') ?>" max="<?= e(date('Y-m-d')) ?>" required>
          <?= $err('date_naissance') ?>
        </div>
        <div class="portail-champ">
          <label for="sexe">Sexe</label>
          <select id="sexe" name="sexe" required>
            <option value="">—</option>
            <option value="M" <?= ($donnees['sexe'] ?? '') === 'M' ? 'selected' : '' ?>>Masculin</option>
            <option value="F" <?= ($donnees['sexe'] ?? '') === 'F' ? 'selected' : '' ?>>Féminin</option>
          </select>
          <?= $err('sexe') ?>
        </div>
      </div>
      <div class="portail-champ">
        <label for="telephone">Téléphone (facultatif)</label>
        <input type="tel" id="telephone" name="telephone" value="<?= $v('telephone') ?>" placeholder="+221 77 000 00 00">
      </div>
      <div class="portail-champs-2">
        <div class="portail-champ">
          <label for="mot_de_passe">Mot de passe</label>
          <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="new-password" required placeholder="8 caractères min.">
          <?= $err('mot_de_passe') ?>
        </div>
        <div class="portail-champ">
          <label for="mot_de_passe_confirmation">Confirmer</label>
          <input type="password" id="mot_de_passe_confirmation" name="mot_de_passe_confirmation" autocomplete="new-password" required>
          <?= $err('mot_de_passe_confirmation') ?>
        </div>
      </div>
      <button type="submit" class="portail-btn portail-btn-primaire portail-btn-bloc portail-btn-lg" style="margin-top:6px;">Créer mon compte</button>
    </form>

    <div class="portail-auth-pied">
      Vous avez déjà un compte ? <a href="<?= e(url('/connexion')) ?>">Se connecter</a>
    </div>
  </div>
</div>
