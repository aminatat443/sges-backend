<?php $logoUrl = asset('images/logo.svg'); ?>
<div class="portail-auth-wrap">
  <div class="portail-auth">
    <div class="portail-auth-entete">
      <img src="<?= e($logoUrl) ?>" alt="CHU Novacare">
      <h1>Connexion</h1>
      <p>Accédez à votre espace CHU Novacare</p>
    </div>

    <?php if (!empty($messageSucces)): ?>
      <div class="portail-alert portail-alert-succes"><?= e($messageSucces) ?></div>
    <?php endif; ?>
    <?php if (!empty($erreur)): ?>
      <div class="portail-alert portail-alert-danger"><?= e($erreur) ?></div>
    <?php endif; ?>

    <!-- Connexion Google : reservee aux patients (simulee pour l'instant) -->
    <form method="post" action="<?= e(url('/connexion/google')) ?>" class="m-0">
      <?= csrf_field() ?>
      <button type="submit" class="portail-google">
        <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true"><path fill="#EA4335" d="M24 9.5c3.5 0 6.6 1.2 9 3.6l6.7-6.7C35.6 2.6 30.2 0 24 0 14.6 0 6.5 5.4 2.6 13.2l7.8 6.1C12.2 13.6 17.6 9.5 24 9.5z"/><path fill="#4285F4" d="M46.1 24.6c0-1.6-.1-3.1-.4-4.6H24v9.1h12.4c-.5 2.9-2.1 5.4-4.6 7.1l7.1 5.5c4.2-3.9 6.6-9.6 6.6-16.5z"/><path fill="#FBBC05" d="M10.4 28.3c-.5-1.4-.7-2.9-.7-4.3s.3-2.9.7-4.3l-7.8-6.1C1 16.7 0 20.2 0 24s1 7.3 2.6 10.4l7.8-6.1z"/><path fill="#34A853" d="M24 48c6.2 0 11.4-2 15.2-5.5l-7.1-5.5c-2 1.4-4.6 2.2-8.1 2.2-6.4 0-11.8-4.1-13.6-9.8l-7.8 6.1C6.5 42.6 14.6 48 24 48z"/></svg>
        Continuer avec Google
      </button>
    </form>
    <div class="portail-sep">ou avec votre e-mail</div>

    <form method="post" action="<?= e(url('/connexion')) ?>">
      <?= csrf_field() ?>
      <div class="portail-champ">
        <label for="email">Adresse e-mail</label>
        <input type="email" id="email" name="email" autocomplete="username" required autofocus placeholder="vous@exemple.sn">
      </div>
      <div class="portail-champ">
        <label for="mot_de_passe">Mot de passe</label>
        <input type="password" id="mot_de_passe" name="mot_de_passe" autocomplete="current-password" required placeholder="••••••••">
      </div>
      <label style="display:flex;align-items:center;gap:8px;font-size:13.5px;color:var(--sges-text-secondary,#475569);margin-bottom:16px;cursor:pointer;">
        <input type="checkbox" name="se_souvenir" value="1"> Se souvenir de moi
      </label>
      <button type="submit" class="portail-btn portail-btn-primaire portail-btn-bloc portail-btn-lg">Se connecter</button>
    </form>

    <div class="portail-auth-pied">
      Pas encore de compte ? <a href="<?= e(url('/inscription')) ?>">Créer un compte</a>
    </div>
  </div>
</div>
