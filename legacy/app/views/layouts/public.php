<?php
$logoUrl = asset('images/logo.svg');
patient_connecte(); // resynchronise le nom en session depuis le dossier (evite un ancien nom affiche)
$messageErreurConnexion = trim((string) ($_SESSION['auth_erreur_connexion'] ?? ''));
unset($_SESSION['auth_erreur_connexion']);
$estPatient = !empty($_SESSION['patient_id']);
$nomPatient = trim((string) ($_SESSION['patient_nom_complet'] ?? ''));
$initialesPatient = strtoupper(mb_substr($nomPatient, 0, 1) . mb_substr((string) (explode(' ', $nomPatient . ' ')[1] ?? ''), 0, 1));
if ($initialesPatient === '') { $initialesPatient = 'P'; }
?><!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($titre ?? 'CHU Novacare') ?></title>
  <meta name="description" content="CHU Novacare : prise de rendez-vous en ligne, tickets de consultation, services et tarifs.">
  <link rel="icon" href="<?= e(asset('images/icon-192.png')) ?>" type="image/png" sizes="192x192">
  <script>
    (function () { try { if (localStorage.getItem('sges-theme') === 'dark') { document.documentElement.setAttribute('data-theme', 'dark'); } } catch (e) {} })();
  </script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
  <link href="<?= e(asset('css/variables.css')) ?>" rel="stylesheet">
  <link href="<?= e(asset('css/app.css')) ?>" rel="stylesheet">
  <link href="<?= e(asset('css/portail.css')) ?>" rel="stylesheet">
</head>
<body>
  <div class="portail">
    <header class="portail-nav" id="portail-nav">
      <div class="portail-conteneur portail-nav-inner">
        <a href="<?= e(url('/')) ?>" class="portail-marque" aria-label="Accueil CHU Novacare">
          <img src="<?= e($logoUrl) ?>" alt="CHU Novacare" style="height:64px;">
        </a>
        <nav class="portail-nav-liens" aria-label="Navigation principale">
          <a href="<?= e(url('/')) ?>">Accueil</a>
          <a href="<?= e(url('/')) ?>#services">Services</a>
          <a href="<?= e(url('/')) ?>#acces">Accès</a>
          <a href="<?= e(url('/')) ?>#contact">Contact</a>
        </nav>

        <div class="portail-nav-actions">
          <a href="tel:1515" class="portail-nav-urgence" aria-label="Urgences 24 heures sur 24, SAMU 1515">
            <span class="pastille" aria-hidden="true"></span>
            <span class="long">Urgences 24h/24 · </span><strong>SAMU 1515</strong>
          </a>
          <button type="button" class="portail-nav-icone" id="btn-recherche" aria-label="Rechercher"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg></button>
          <!-- Champ de recherche : s'ouvre juste apres l'icone loupe -->
          <div class="portail-nav-recherche" id="portail-nav-recherche" role="search">
            <div class="champ">
              <input type="search" id="portail-recherche" placeholder="Rechercher un service…" aria-label="Rechercher un service" autocomplete="off">
            </div>
            <button type="button" class="portail-nav-icone" id="btn-recherche-fermer" aria-label="Fermer la recherche"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
          </div>
          <button type="button" class="portail-nav-icone" id="btn-theme" aria-label="Basculer le mode sombre" title="Mode clair / sombre">
            <svg class="ico-lune" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
            <svg class="ico-soleil" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
          </button>
          <span class="portail-nav-sep"></span>
          <?php if ($estPatient): ?>
            <div class="portail-profil" id="portail-profil">
              <button type="button" class="portail-profil-bouton" id="portail-profil-bouton" aria-haspopup="true" aria-expanded="false">
                <span class="portail-avatar"><?= e($initialesPatient) ?></span>
                <span><?= e($nomPatient !== '' ? explode(' ', $nomPatient)[0] : 'Mon compte') ?></span>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
              </button>
              <div class="portail-profil-menu" role="menu">
                <div class="entete">
                  <div class="n"><?= e($nomPatient !== '' ? $nomPatient : 'Mon compte') ?></div>
                  <div class="e">Patient CHU Novacare</div>
                </div>
                <a href="<?= e(url('/espace')) ?>" role="menuitem"><?= sges_icone('graphique', 17) ?> Mon espace</a>
                <a href="<?= e(url('/espace/profil')) ?>" role="menuitem"><?= sges_icone('utilisateur', 17) ?> Mon profil</a>
                <div class="sep"></div>
                <form method="post" action="<?= e(url('/deconnexion')) ?>" class="m-0">
                  <?= csrf_field() ?>
                  <button type="submit" class="rouge" role="menuitem"><?= sges_icone('retour', 17) ?> Déconnexion</button>
                </form>
              </div>
            </div>
          <?php else: ?>
            <button type="button" class="portail-btn portail-btn-contour portail-btn-pill" data-ouvrir-connexion><?= sges_icone('utilisateur', 16) ?>Se connecter</button>
          <?php endif; ?>
        </div>
      </div>
    </header>

    <?= $content ?>

    <footer class="portail-footer" id="contact">
      <div class="portail-conteneur">
        <div class="portail-footer-grid">
          <div>
            <img src="<?= e($logoUrl) ?>" alt="CHU Novacare" style="height:64px;background:#fff;border-radius:12px;padding:8px;margin-bottom:12px;">
            <p style="font-size:14px;line-height:1.6;color:#94A3B8;max-width:320px;">
              Établissement public d'excellence : soins, enseignement et recherche.
              Avenue Cheikh Anta Diop, BP 5035 Dakar, Sénégal.
            </p>
          </div>
          <div>
            <h4>Contact</h4>
            <ul>
              <li>Standard : +221 33 869 18 18</li>
              <li>Psychiatrie : +221 33 869 18 43</li>
              <li>Urgences : 24h/24 · SAMU 1515</li>
            </ul>
          </div>
          <div>
            <h4>Accès rapide</h4>
            <ul>
              <?php if ($estPatient): ?>
                <li><a href="<?= e(url('/espace/rendez-vous/nouveau')) ?>">Prendre un rendez-vous</a></li>
                <li><a href="<?= e(url('/espace')) ?>">Mon espace</a></li>
                <li><a href="<?= e(url('/espace/examens')) ?>">Mes résultats d'examens</a></li>
              <?php else: ?>
                <li><a href="#" data-ouvrir-inscription>Créer un compte</a></li>
                <li><a href="#" data-ouvrir-connexion>Prendre un rendez-vous</a></li>
                <li><a href="#" data-ouvrir-connexion>Espace personnel</a></li>
              <?php endif; ?>
              <li><a href="<?= e(url('/connexion')) ?>">Accès personnel de santé</a></li>
            </ul>
          </div>
        </div>
        <div class="portail-footer-bas">
          <span>© <?= date('Y') ?> CHU Novacare.</span>
          <span>Propulsé par SGES</span>
        </div>
      </div>
    </footer>
  </div>

  <?php if (!$estPatient): ?>
  <!-- Modale d'authentification flottante (connexion + inscription) -->
  <div class="portail-modal" id="portail-modal-auth" aria-hidden="true">
    <div class="portail-modal-fond" data-fermer-modal></div>
    <div class="portail-modal-carte" role="dialog" aria-modal="true" aria-label="Connexion">
      <button type="button" class="portail-modal-fermer" data-fermer-modal aria-label="Fermer">&times;</button>

      <!-- Vue CONNEXION -->
      <div class="portail-vue-auth actif" id="vue-connexion">
        <div class="portail-auth">
          <div class="portail-auth-entete">
            <img src="<?= e($logoUrl) ?>" alt="CHU Novacare" style="height:56px;">
            <h1>Connexion</h1>
            <p>Accédez à votre espace CHU Novacare</p>
          </div>
          <div class="portail-alert portail-alert-danger" id="modal-erreur-connexion" style="<?= $messageErreurConnexion !== '' ? '' : 'display:none;' ?>"><?= e($messageErreurConnexion !== '' ? $messageErreurConnexion : 'Identifiant ou mot de passe incorrect.') ?></div>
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
              <label for="m-email">Adresse e-mail</label>
              <input type="text" id="m-email" name="email" autocomplete="username" required placeholder="vous@exemple.sn">
            </div>
            <div class="portail-champ">
              <label for="m-mdp">Mot de passe</label>
              <input type="password" id="m-mdp" name="mot_de_passe" autocomplete="current-password" required placeholder="••••••••">
            </div>
            <button type="submit" class="portail-btn portail-btn-primaire portail-btn-bloc portail-btn-lg">Se connecter</button>
          </form>
          <div class="portail-auth-pied">
            Vous n'avez pas de compte ? <a href="#" data-vue="inscription">S'inscrire</a>
          </div>
        </div>
      </div>

      <!-- Vue INSCRIPTION -->
      <div class="portail-vue-auth" id="vue-inscription">
        <div class="portail-auth">
          <div class="portail-auth-entete">
            <img src="<?= e($logoUrl) ?>" alt="CHU Novacare" style="height:56px;">
            <h1>Créer un compte</h1>
            <p>Prenez rendez-vous et suivez vos soins en ligne</p>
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
              <div class="portail-champ"><label for="i-prenom">Prénom</label><input type="text" id="i-prenom" name="prenom" required></div>
              <div class="portail-champ"><label for="i-nom">Nom</label><input type="text" id="i-nom" name="nom" required></div>
            </div>
            <div class="portail-champ"><label for="i-email">Adresse e-mail</label><input type="email" id="i-email" name="email" required placeholder="vous@exemple.sn"></div>
            <div class="portail-champs-2">
              <div class="portail-champ"><label for="i-ddn">Date de naissance</label><input type="date" id="i-ddn" name="date_naissance" max="<?= e(date('Y-m-d')) ?>" required></div>
              <div class="portail-champ"><label for="i-sexe">Sexe</label><select id="i-sexe" name="sexe" required><option value="">—</option><option value="M">Masculin</option><option value="F">Féminin</option></select></div>
            </div>
            <div class="portail-champ"><label for="i-tel">Téléphone (facultatif)</label><input type="tel" id="i-tel" name="telephone" placeholder="+221 77 000 00 00"></div>
            <div class="portail-champs-2">
              <div class="portail-champ"><label for="i-mdp">Mot de passe</label><input type="password" id="i-mdp" name="mot_de_passe" autocomplete="new-password" required placeholder="8 caractères min."></div>
              <div class="portail-champ"><label for="i-mdp2">Confirmer</label><input type="password" id="i-mdp2" name="mot_de_passe_confirmation" autocomplete="new-password" required></div>
            </div>
            <button type="submit" class="portail-btn portail-btn-primaire portail-btn-bloc portail-btn-lg" style="margin-top:6px;">Créer mon compte</button>
          </form>
          <div class="portail-auth-pied">
            Vous avez déjà un compte ? <a href="#" data-vue="connexion">Se connecter</a>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <button type="button" class="portail-top" id="portail-top" aria-label="Retour en haut">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
  </button>

  <script>
  (function () {
    // ----- Bouton retour en haut -----
    var btnTop = document.getElementById('portail-top');
    if (btnTop) {
      window.addEventListener('scroll', function () { btnTop.classList.toggle('visible', window.scrollY > 420); }, { passive: true });
      btnTop.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: 'smooth' }); });
    }

    // ----- Apparition des sections au defilement -----
    if (!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) && 'IntersectionObserver' in window) {
      var cibles = document.querySelectorAll('.portail-section-titre, .portail-service, .portail-tarif, .portail-etape, .portail-cta, .portail-carte, .portail-hero-contenu, .portail-service-hero-tete');
      if (cibles.length) {
        cibles.forEach(function (el) { el.classList.add('portail-reveal'); });
        var obs = new IntersectionObserver(function (entries) {
          entries.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('visible'); obs.unobserve(e.target); } });
        }, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });
        cibles.forEach(function (el) { obs.observe(el); });
      }
    }

    // ----- Mode sombre -----
    var btnTheme = document.getElementById('btn-theme');
    function majIcones() {
      var sombre = document.documentElement.getAttribute('data-theme') === 'dark';
      var lune = btnTheme && btnTheme.querySelector('.ico-lune');
      var soleil = btnTheme && btnTheme.querySelector('.ico-soleil');
      if (lune) { lune.style.display = sombre ? 'none' : ''; }
      if (soleil) { soleil.style.display = sombre ? '' : 'none'; }
    }
    if (btnTheme) {
      majIcones();
      btnTheme.addEventListener('click', function () {
        var sombre = document.documentElement.getAttribute('data-theme') === 'dark';
        if (sombre) { document.documentElement.removeAttribute('data-theme'); } else { document.documentElement.setAttribute('data-theme', 'dark'); }
        try { localStorage.setItem('sges-theme', sombre ? 'light' : 'dark'); } catch (e) {}
        majIcones();
      });
    }

    // ----- Ombre de la nav au defilement -----
    var nav = document.getElementById('portail-nav');
    if (nav) { window.addEventListener('scroll', function () { nav.classList.toggle('flottante', window.scrollY > 8); }, { passive: true }); }

    // ----- Ouverture / fermeture de la recherche -----
    var navRech = document.getElementById('portail-nav-recherche');
    var btnRech = document.getElementById('btn-recherche');
    var btnRechFermer = document.getElementById('btn-recherche-fermer');
    if (nav && btnRech) {
      btnRech.addEventListener('click', function () { nav.classList.add('recherche-ouverte'); var i = document.getElementById('portail-recherche'); if (i) { i.focus(); } });
    }
    function fermerRecherche() { if (nav) { nav.classList.remove('recherche-ouverte'); } }
    if (btnRechFermer) { btnRechFermer.addEventListener('click', fermerRecherche); }
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { fermerRecherche(); } });

    // ----- Recherche temps reel des services -----
    var recherche = document.getElementById('portail-recherche');
    if (recherche) {
      recherche.addEventListener('input', function () {
        var q = this.value.trim().toLowerCase();
        var services = document.querySelectorAll('.portail-service');
        var section = document.getElementById('services');
        services.forEach(function (c) {
          var t = (c.textContent || '').toLowerCase();
          c.style.display = (q === '' || t.indexOf(q) !== -1) ? '' : 'none';
        });
        if (q !== '' && section && services.length) { section.scrollIntoView({ behavior: 'smooth', block: 'start' }); }
      });
    }

    // ----- Dropdown profil patient -----
    var profil = document.getElementById('portail-profil');
    if (profil) {
      var btn = document.getElementById('portail-profil-bouton');
      btn.addEventListener('click', function (e) { e.stopPropagation(); profil.classList.toggle('ouvert'); btn.setAttribute('aria-expanded', profil.classList.contains('ouvert')); });
      document.addEventListener('click', function () { profil.classList.remove('ouvert'); });
    }

    // ----- Modale d'authentification -----
    var modal = document.getElementById('portail-modal-auth');
    function afficherVue(nom) {
      if (!modal) { return; }
      modal.querySelectorAll('.portail-vue-auth').forEach(function (v) { v.classList.remove('actif'); });
      var cible = document.getElementById('vue-' + nom);
      if (cible) { cible.classList.add('actif'); }
    }
    function ouvrir(nom) {
      if (!modal) { window.location.href = '<?= e(url('/connexion')) ?>'; return; }
      afficherVue(nom || 'connexion');
      modal.classList.add('ouvert');
      document.body.style.overflow = 'hidden';
      var f = modal.querySelector('.portail-vue-auth.actif input'); if (f) { setTimeout(function () { f.focus(); }, 60); }
    }
    function fermer() { if (modal) { modal.classList.remove('ouvert'); document.body.style.overflow = ''; } }

    document.querySelectorAll('[data-ouvrir-connexion]').forEach(function (b) { b.addEventListener('click', function (e) { e.preventDefault(); ouvrir('connexion'); }); });
    document.querySelectorAll('[data-ouvrir-inscription]').forEach(function (b) { b.addEventListener('click', function (e) { e.preventDefault(); ouvrir('inscription'); }); });
    if (modal) {
      modal.querySelectorAll('[data-fermer-modal]').forEach(function (b) { b.addEventListener('click', fermer); });
      modal.querySelectorAll('[data-vue]').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); afficherVue(this.getAttribute('data-vue')); }); });
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { fermer(); } });
      // Reouvre la modale avec une erreur si la connexion a echoue.
      var params = new URLSearchParams(window.location.search);
      if (params.get('auth') === 'echec') {
        var err = document.getElementById('modal-erreur-connexion'); if (err) { err.style.display = ''; }
        ouvrir('connexion');
      } else if (params.get('auth') === 'inscription') {
        ouvrir('inscription');
      } else if (params.get('auth') === 'connexion') {
        ouvrir('connexion');
      }
    }
  })();
  </script>
  <?php require __DIR__ . '/../components/assistant-widget.php'; ?>
  <?php require __DIR__ . '/../components/whatsapp-widget.php'; ?>
  <?php require __DIR__ . '/../components/assistance-hub.php'; ?>
</body>
</html>
