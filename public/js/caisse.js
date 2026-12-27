// Point de vente. Les prix affichés sont indicatifs : le serveur recalcule tout.
(() => {
  const { articles, textes, file: cle, urls } = window.caisse;
  const $ = (id) => document.getElementById(id);
  const parId = new Map(articles.map((a) => [a.id, a]));
  const panier = new Map();
  let categorie = null;

  // ----- Ventes faites sans Internet : gardées sur l'appareil, envoyées au retour du réseau -----
  const lireFile = () => { try { return JSON.parse(localStorage.getItem(cle)) || []; } catch { return []; } };
  const ecrireFile = (f) => localStorage.setItem(cle, JSON.stringify(f));
  const uuid = () => '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, (c) => (c ^ (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (c / 4)))).toString(16));
  const sortirDuStock = (lignes) => lignes.forEach((l) => { const a = parId.get(+l.article_id); if (a && a.stock !== null) a.stock = Math.round((a.stock - l.quantity) * 1000) / 1000; });
  lireFile().forEach((v) => sortirDuStock(v.lignes));

  /** Envoie une vente. Rejette seulement si le serveur est injoignable. */
  async function envoyer(vente, essai = 0) {
    const r = await fetch(urls.vendre, {
      method: 'POST', body: JSON.stringify(vente), signal: AbortSignal.timeout(15000),
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': $('vente')._token.value },
    });
    if (r.status >= 500) throw new Error('serveur');
    if (r.status === 419 && !essai) { // session renouvelée : on reprend un jeton
      const page = new DOMParser().parseFromString(await (await fetch(urls.caisse, { cache: 'no-store' })).text(), 'text/html');
      const jeton = page.querySelector('#vente [name=_token]');
      if (jeton) { $('vente')._token.value = jeton.value; return envoyer(vente, 1); }
    }
    if (r.ok) return { recu: (await r.json()).recu };
    const d = await r.json().catch(() => ({}));
    return { erreur: r.status === 422 ? Object.values(d.errors || {}).flat().join(' ') : textes.reconnecter };
  }

  let envoiEnCours = false;
  async function synchroniser() {
    if (envoiEnCours || !lireFile().length) return afficherFile();
    envoiEnCours = true;
    try {
      for (const v of lireFile()) {
        const { erreur, ...vente } = v;
        const r = await envoyer(vente);
        ecrireFile(r.recu ? lireFile().filter((x) => x.token !== v.token) : lireFile().map((x) => (x.token === v.token ? { ...x, erreur: r.erreur } : x)));
      }
    } catch { /* toujours hors ligne : nouvel essai plus tard */ } finally { envoiEnCours = false; }
    afficherFile();
  }

  function afficherFile() {
    const f = lireFile();
    const erreur = f.find((v) => v.erreur)?.erreur;
    $('hors-ligne').hidden = !f.length;
    $('hors-ligne').textContent = f.length ? `${textes.attente} : ${f.length}. ${erreur || textes.auto}` : '';
  }

  const argent = (c) => (c / 100).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
  const el = (balise, classe, texte) => {
    const e = document.createElement(balise);
    if (classe) e.className = classe;
    if (texte !== undefined) e.textContent = texte;
    return e;
  };
  const normal = (t) => (t || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');

  function ajouter(a) {
    const q = (panier.get(a.id) || 0) + 1;
    if (a.stock !== null && q > a.stock) return;
    panier.set(a.id, q);
    dessinerPanier();
  }

  function dessinerArticles() {
    const q = normal($('recherche').value.trim());
    const liste = articles.filter((a) => (!categorie || a.categorie === categorie) && (!q || normal(a.nom).includes(q) || a.code === $('recherche').value.trim()));
    $('articles').replaceChildren(...(liste.length ? liste.slice(0, 120).map((a) => {
      const b = el('button', 'article-carte');
      b.type = 'button';
      b.append(el('strong', '', a.nom));
      const prix = el('span', '', argent(a.prix));
      prix.dir = 'ltr';
      b.append(prix);
      if (a.stock !== null) b.append(el('small', '', a.stock > 0 ? `${textes.reste} : ${a.stock}` : textes.epuise));
      b.disabled = a.stock !== null && a.stock <= 0;
      b.onclick = () => ajouter(a);
      return b;
    }) : [el('p', 'vide', textes.aucun)]));
  }

  function dessinerCategories() {
    const noms = [...new Set(articles.map((a) => a.categorie).filter(Boolean))];
    if (!noms.length) return;
    $('categories').replaceChildren(...[null, ...noms].map((n) => {
      const b = el('button', 'puce' + (n === categorie ? ' actif' : ''), n ?? textes.tout);
      b.type = 'button';
      b.onclick = () => { categorie = n; dessinerCategories(); dessinerArticles(); };
      return b;
    }));
  }

  const total = () => [...panier].reduce((s, [id, q]) => s + Math.round(parId.get(id).prix * Math.round(q * 1000) / 1000), 0);

  function dessinerEtat() {
    const t = total();
    $('total').textContent = argent(t);
    const saisi = $('recu').value;
    const ecart = saisi === '' ? 0 : Math.round(parseFloat(saisi) * 100) - t;
    $('etat').textContent = !panier.size || !ecart ? '' : `${ecart > 0 ? textes.rendre : textes.dette} : \u2066${argent(Math.abs(ecart))}\u2069`;
    $('etat').classList.toggle('negatif', ecart < 0);
    if (panier.size && ecart < 0) $('client').open = true;
    $('valider').disabled = !panier.size || t <= 0;
  }

  function dessinerPanier() {
    const lignes = [...panier].map(([id, q], i) => {
      const a = parId.get(id);
      const l = el('div', 'ligne');
      l.append(el('span', '', a.nom));
      const n = el('input');
      Object.assign(n, { type: 'number', min: '0.001', step: '0.001', value: q, name: `lignes[${i}][quantity]`, required: true });
      if (a.stock !== null) n.max = a.stock;
      n.setAttribute('aria-label', `${textes.quantite} ${a.nom}`);
      n.oninput = () => { panier.set(id, parseFloat(n.value) || 0); prix.textContent = argent(Math.round(a.prix * (parseFloat(n.value) || 0))); dessinerEtat(); };
      const cache = el('input');
      Object.assign(cache, { type: 'hidden', name: `lignes[${i}][article_id]`, value: id });
      const prix = el('b', '', argent(Math.round(a.prix * q)));
      prix.dir = 'ltr';
      const x = el('button', 'retirer', '×');
      x.type = 'button';
      x.setAttribute('aria-label', `${textes.retirer} ${a.nom}`);
      x.onclick = () => { panier.delete(id); dessinerPanier(); };
      l.append(cache, n, prix, x);
      return l;
    });
    $('lignes').replaceChildren(...(lignes.length ? lignes : [el('p', 'vide petit', textes.vide)]));
    dessinerEtat();
  }

  $('recherche').oninput = dessinerArticles;
  $('recherche').onkeydown = (e) => {
    if (e.key !== 'Enter') return;
    e.preventDefault();
    const code = $('recherche').value.trim();
    const visibles = $('articles').querySelectorAll('.article-carte');
    const trouve = code && articles.find((a) => a.code === code);
    if (trouve) ajouter(trouve);
    else if (visibles.length === 1) visibles[0].click();
    else return;
    $('recherche').value = '';
    dessinerArticles();
  };
  $('recu').oninput = dessinerEtat;
  $('vente').onsubmit = async (e) => {
    e.preventDefault();
    if ($('valider').disabled) return;
    $('valider').disabled = true;
    $('erreur').hidden = true;
    const f = $('vente');
    const vente = {
      token: f.token.value, method: f.method.value, recu: f.recu.value || null, contact_id: f.contact_id.value || null,
      client_nom: f.client_nom.value || null, client_tel: f.client_tel.value || null,
      lignes: [...panier].map(([article_id, quantity]) => ({ article_id, quantity })),
    };
    const manque = vente.recu !== null && Math.round(vente.recu * 100) < total();
    try {
      const r = await envoyer(vente);
      if (r.recu) return location.assign(r.recu);
      signaler(r.erreur);
    } catch {
      if (manque && !vente.contact_id && !vente.client_nom) { signaler(textes.choisir); return; }
      try {
        ecrireFile([...lireFile(), { ...vente, hors_ligne: new Date().toISOString() }]);
      } catch { signaler(textes.plein); return; }
      const rendu = $('etat').textContent;
      sortirDuStock(vente.lignes);
      panier.clear();
      f.reset();
      f.token.value = uuid();
      dessinerArticles();
      dessinerPanier();
      afficherFile();
      $('etat').textContent = [textes.gardee, rendu].filter(Boolean).join(' · ');
    }
  };

  function signaler(message) {
    $('erreur').textContent = message;
    $('erreur').hidden = false;
    dessinerEtat();
  }

  window.addEventListener('online', synchroniser);
  setInterval(synchroniser, 30000);
  if ('serviceWorker' in navigator) navigator.serviceWorker.register(urls.sw).then(() => navigator.serviceWorker.ready).then(() => fetch(urls.caisse)).catch(() => {});
  window.addEventListener('pageshow', dessinerEtat);

  dessinerCategories();
  dessinerArticles();
  dessinerPanier();
  synchroniser();
})();
