class AutoLecteurVocal {
  constructor() {
    this.synth = window.speechSynthesis;
    this.estActif = true;
    this.audioDebloque = false;
    this.timerSecoursAndroid = null;
    this.dernierTexteLu = '';

    this.creerBoutonControle();
    this.configurerDebloquageMobile();
    this.surveillerChangementsDePage();
  }

  // 1. Débloque automatiquement le son dès le 1er toucher sur téléphone/PC
  configurerDebloquageMobile() {
    const debloquer = () => {
      if (this.audioDebloque) return;
      this.audioDebloque = true;

      // Lance un son silencieux pour autoriser l'audio sur toutes les pages suivantes
      const amorce = new SpeechSynthesisUtterance('');
      this.synth.speak(amorce);

      // Lit immédiatement la page actuelle si du texte est déjà affiché
      this.dernierTexteLu = '';
      this.analyserEtLirePage();

      window.removeEventListener('click', debloquer);
      window.removeEventListener('touchstart', debloquer);
    };

    window.addEventListener('click', debloquer);
    window.addEventListener('touchstart', debloquer);
  }

  // 2. Surveille automatiquement chaque ouverture de page ou contenu chargé via fetch
  surveillerChangementsDePage() {
    let delai;
    const observateur = new MutationObserver(() => {
      clearTimeout(delai);
      // Attend 300 ms que la page finisse de s'afficher avant de lancer la voix
      delai = setTimeout(() => this.analyserEtLirePage(), 300);
    });

    observateur.observe(document.body, { childList: true, subtree: true });

    // Coupe immédiatement la voix quand l'utilisateur revient en arrière
    window.addEventListener('popstate', () => this.arreter());
    window.addEventListener('beforeunload', () => this.arreter());

    // Premier lancement
    setTimeout(() => this.analyserEtLirePage(), 300);
  }

  // 3. Repère le texte écrit sur la page et prépare chaque mot
  analyserEtLirePage() {
    if (!this.estActif || !this.audioDebloque) return;

    const zone = document.querySelector('main, [data-lire]') || document.body;
    const texteBrut = zone.innerText.trim();

    // Ne relit pas si le texte de la page n'a pas changé
    if (!texteBrut || texteBrut === this.dernierTexteLu) return;
    this.dernierTexteLu = texteBrut;

    // Découpe chaque mot dans un <span> pour pouvoir le surligner en direct
    const elementsTexte = zone.querySelectorAll('h1, h2, h3, p, li, [data-lire]');
    const cibleElements = elementsTexte.length > 0 ? elementsTexte : [zone];

    cibleElements.forEach((el) => {
      if (el.dataset.motsPrepares === 'oui') return;
      const mots = el.innerText.trim().split(/\s+/);
      el.innerHTML = mots.map((mot) => `<span class="mot-vocal">${mot}</span>`).join(' ');
      el.dataset.motsPrepares = 'oui';
    });

    const listeMotsSpans = Array.from(zone.querySelectorAll('.mot-vocal'));
    this.lireMotPourMot(texteBrut, listeMotsSpans);
  }

  // 4. Lance la voix française intégrée et surligne chaque mot prononcé
  lireMotPourMot(texte, spans) {
    this.arreter();

    const messageVocal = new SpeechSynthesisUtterance(texte);
    messageVocal.lang = 'fr-FR';
    messageVocal.rate = 1.0; // Vitesse normale (0.8 = plus lent, 1.2 = plus rapide)

    let indexMot = 0;
    let suiviNatifDetecte = false;

    const surlignerMot = (index) => {
      spans.forEach((s) => (s.style.backgroundColor = 'transparent'));
      if (spans[index]) {
        spans[index].style.backgroundColor = '#fde047'; // Surlignage jaune doux
        spans[index].style.borderRadius = '4px';
      }
    };

    // Suivi exact mot par mot (PC, Mac, iPhone, certains Android)
    messageVocal.onboundary = (event) => {
      if (event.name === 'word') {
        suiviNatifDetecte = true;
        clearInterval(this.timerSecoursAndroid);
        surlignerMot(indexMot);
        indexMot++;
      }
    };

    // Secours automatique pour les téléphones Android dont la voix ne signale pas chaque mot
    messageVocal.onstart = () => {
      const msParMot = 380; // Rythme moyen en français
      this.timerSecoursAndroid = setInterval(() => {
        if (!suiviNatifDetecte && indexMot < spans.length) {
          surlignerMot(indexMot);
          indexMot++;
        }
      }, msParMot);
    };

    messageVocal.onend = () => {
      clearInterval(this.timerSecoursAndroid);
      spans.forEach((s) => (s.style.backgroundColor = 'transparent'));
    };

    this.synth.speak(messageVocal);
  }

  arreter() {
    clearInterval(this.timerSecoursAndroid);
    if (this.synth) this.synth.cancel();
  }

  // 5. Ajoute un petit bouton flottant en bas à droite pour couper/relire
  creerBoutonControle() {
    const bouton = document.createElement('button');
    bouton.innerText = '🔊 Voix activée';
    Object.assign(bouton.style, {
      position: 'fixed',
      bottom: '16px',
      right: '16px',
      zIndex: '9999',
      padding: '10px 14px',
      borderRadius: '24px',
      border: 'none',
      backgroundColor: '#1e293b',
      color: '#ffffff',
      fontSize: '14px',
      cursor: 'pointer',
      boxShadow: '0 4px 10px rgba(0,0,0,0.2)'
    });

    bouton.onclick = () => {
      this.estActif = !this.estActif;
      if (this.estActif) {
        bouton.innerText = '🔊 Voix activée';
        this.dernierTexteLu = '';
        this.analyserEtLirePage();
      } else {
        bouton.innerText = '🔇 Voix coupée';
        this.arreter();
      }
    };

    document.body.appendChild(bouton);
  }
}

// Démarre automatiquement dès que l'application est chargée
window.addEventListener('DOMContentLoaded', () => {
  window.lecteurVocalApp = new AutoLecteurVocal();
});