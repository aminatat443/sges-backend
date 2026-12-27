<?php
// Widget de chat de l'assistant CHU Novacare. A inclure avant </body> sur les pages publiques et l'espace.
// Autonome (styles + script inline) et branche sur POST /assistant/demander.
// Le bouton rond est masque : la fenetre est ouverte par le hub d'assistance (assistance-hub.php).
$suggestionsInitiales = \App\Services\AssistantService::suggestionsParDefaut();
?>
<div class="assistant" id="assistant" data-url="<?= e(url('/assistant/demander')) ?>" data-csrf="<?= e(csrf_token()) ?>">
  <button type="button" class="assistant-bulle" id="assistant-ouvrir" aria-label="Ouvrir l'assistant" aria-expanded="false">
    <svg class="ico-chat" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><path d="M8 9h8M8 13h5"/></svg>
    <svg class="ico-fermer" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
  </button>

  <div class="assistant-fenetre" role="dialog" aria-label="Assistant CHU Novacare" aria-modal="false">
    <div class="assistant-tete">
      <span class="assistant-avatar"><?= sges_icone('coeur-pouls', 18) ?></span>
      <div class="assistant-tete-txt">
        <strong>Assistant CHU Novacare</strong>
        <small>Réponses immédiates à vos questions</small>
      </div>
      <button type="button" class="assistant-fermer" id="assistant-fermer" aria-label="Fermer"><?= sges_icone('croix', 18) ?></button>
    </div>

    <div class="assistant-corps" id="assistant-corps" aria-live="polite"></div>

    <form class="assistant-saisie" id="assistant-form" autocomplete="off">
      <input type="text" id="assistant-input" name="question" placeholder="Écrivez votre question…" aria-label="Votre question" maxlength="500">
      <button type="submit" class="assistant-envoyer" aria-label="Envoyer"><?= sges_icone('envoyer', 18) ?></button>
    </form>
  </div>
</div>

<script>
(function () {
  var racine = document.getElementById('assistant');
  if (!racine) { return; }
  var url = racine.getAttribute('data-url');
  var csrf = racine.getAttribute('data-csrf');
  var boutonOuvrir = document.getElementById('assistant-ouvrir');
  var boutonFermer = document.getElementById('assistant-fermer');
  var corps = document.getElementById('assistant-corps');
  var form = document.getElementById('assistant-form');
  var input = document.getElementById('assistant-input');
  var tete = racine.querySelector('.assistant-tete');
  var saisie = racine.querySelector('.assistant-saisie');
  var initialise = false;
  var suggestionsCourantes = null;

  var suggestionsInitiales = <?= json_encode(array_values($suggestionsInitiales), JSON_UNESCAPED_UNICODE) ?>;

  // En-tete et saisie sont clouees en absolu ; on cale la zone messages entre les deux d'apres
  // leurs hauteurs reelles. Garantit que la saisie n'est jamais recouverte, quel que soit le contenu.
  function ajusterCorps() {
    if (tete) { corps.style.top = tete.offsetHeight + 'px'; }
    if (saisie) { corps.style.bottom = saisie.offsetHeight + 'px'; }
  }

  function basculer(ouvrir) {
    racine.classList.toggle('ouvert', ouvrir);
    boutonOuvrir.setAttribute('aria-expanded', ouvrir ? 'true' : 'false');
    if (ouvrir) {
      var wa = document.getElementById('wa'); if (wa) { wa.classList.remove('ouvert'); }
      if (!initialise) {
        initialise = true;
        ajouterMessage('assistant', "Bonjour ! Je suis l'assistant du CHU Novacare. Posez votre question, ou choisissez un sujet ci-dessous.", []);
        afficherSuggestions(suggestionsInitiales);
      }
      requestAnimationFrame(ajusterCorps);
      setTimeout(function () { input.focus(); }, 120);
    }
  }

  window.addEventListener('resize', ajusterCorps);

  function defiler() { corps.scrollTop = corps.scrollHeight; }

  function ajouterMessage(auteur, texte, liens) {
    var ligne = document.createElement('div');
    ligne.className = 'assistant-msg ' + auteur;
    var bulle = document.createElement('div');
    bulle.className = 'assistant-bulle-msg';
    bulle.textContent = texte;
    ligne.appendChild(bulle);
    if (liens && liens.length) {
      var boite = document.createElement('div');
      boite.className = 'assistant-liens';
      liens.forEach(function (l) {
        var a = document.createElement('a');
        a.href = l.url;
        a.textContent = l.libelle;
        a.className = 'assistant-lien';
        boite.appendChild(a);
      });
      ligne.appendChild(boite);
    }
    corps.appendChild(ligne);
    defiler();
  }

  // Les suggestions sont affichees EN LIGNE, a la suite du dernier message (une seule serie a la fois).
  function retirerSuggestions() {
    if (suggestionsCourantes && suggestionsCourantes.parentNode) {
      suggestionsCourantes.parentNode.removeChild(suggestionsCourantes);
    }
    suggestionsCourantes = null;
  }

  function afficherSuggestions(liste) {
    retirerSuggestions();
    if (!liste || !liste.length) { return; }
    var boite = document.createElement('div');
    boite.className = 'assistant-suggestions';
    liste.forEach(function (s) {
      var puce = document.createElement('button');
      puce.type = 'button';
      puce.className = 'assistant-chip';
      puce.textContent = s;
      puce.addEventListener('click', function () { envoyer(s); });
      boite.appendChild(puce);
    });
    corps.appendChild(boite);
    suggestionsCourantes = boite;
    defiler();
  }

  function indicateur(actif) {
    var existant = document.getElementById('assistant-typing');
    if (actif && !existant) {
      var d = document.createElement('div');
      d.id = 'assistant-typing';
      d.className = 'assistant-msg assistant';
      d.innerHTML = '<div class="assistant-bulle-msg assistant-typing"><span></span><span></span><span></span></div>';
      corps.appendChild(d);
      defiler();
    } else if (!actif && existant) {
      existant.remove();
    }
  }

  function envoyer(texte) {
    texte = (texte || '').trim();
    if (texte === '') { return; }
    retirerSuggestions();
    ajouterMessage('utilisateur', texte, []);
    input.value = '';
    indicateur(true);

    var corpsReq = 'question=' + encodeURIComponent(texte) + '&_csrf=' + encodeURIComponent(csrf);
    fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: corpsReq
    }).then(function (r) { return r.json(); }).then(function (data) {
      indicateur(false);
      ajouterMessage('assistant', data.reponse || "Désolé, une erreur est survenue.", data.liens || []);
      afficherSuggestions(data.suggestions || []);
    }).catch(function () {
      indicateur(false);
      ajouterMessage('assistant', "Désolé, je n'ai pas pu répondre. Réessayez dans un instant.", []);
      afficherSuggestions(suggestionsInitiales);
    });
  }

  boutonOuvrir.addEventListener('click', function () { basculer(!racine.classList.contains('ouvert')); });
  boutonFermer.addEventListener('click', function () { basculer(false); });
  form.addEventListener('submit', function (e) { e.preventDefault(); envoyer(input.value); });
})();
</script>
