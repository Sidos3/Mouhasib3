// Point de vente. Les prix affichés sont indicatifs : le serveur recalcule tout.
(() => {
  const { articles, panier: ancien, textes } = window.caisse;
  const $ = (id) => document.getElementById(id);
  const parId = new Map(articles.map((a) => [a.id, a]));
  const panier = new Map();
  let categorie = null;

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
  $('vente').onsubmit = () => { $('valider').disabled = true; };
  window.addEventListener('pageshow', dessinerEtat);

  for (const l of ancien) if (parId.has(+l.article_id)) panier.set(+l.article_id, parseFloat(l.quantity) || 1);
  dessinerCategories();
  dessinerArticles();
  dessinerPanier();
})();
