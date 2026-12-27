// Garde la page de vente et ses fichiers pour vendre sans Internet. Aucune autre page n'est gardée.
const CACHE = 'mouhasib-v1';

self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (e) => e.waitUntil(self.clients.claim()));

self.addEventListener('fetch', (e) => {
  const r = e.request;
  const url = new URL(r.url);
  if (url.origin !== location.origin) return;
  if (r.method === 'POST' && url.pathname.endsWith('/logout')) {
    e.waitUntil(caches.delete(CACHE)); // le prochain utilisateur ne voit rien
    return;
  }
  if (r.method !== 'GET') return;

  const caisse = new URL('caisse', self.registration.scope).href;
  const fichier = /\.(css|js|jpe?g|png|svg|woff2?)$/.test(url.pathname);
  if (!fichier && r.mode !== 'navigate' && r.url !== caisse) return;

  e.respondWith((async () => {
    try {
      const reponse = await fetch(r);
      if (reponse.ok && !reponse.redirected && (fichier || r.url === caisse)) {
        const copie = reponse.clone();
        e.waitUntil(caches.open(CACHE).then((c) => c.put(r.url, copie)));
      }
      return reponse;
    } catch (erreur) {
      const garde = await caches.match(r.url);
      if (garde) return garde;
      if (r.mode === 'navigate' && await caches.match(caisse)) return Response.redirect(caisse);
      throw erreur;
    }
  })());
});
