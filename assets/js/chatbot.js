/* Parkini TN - assistant (chatbot) : réponses locales, sans API ni serveur. Langues : FR / TN (darija) / EN. */
(function () {
  'use strict';
  var root = document.getElementById('pk-chat');
  if (!root) return;

  var logged = root.getAttribute('data-logged') === '1';
  var isAdmin = root.getAttribute('data-admin') === '1';
  var fab = document.getElementById('pk-chat-fab');
  var panel = document.getElementById('pk-chat-panel');
  var closeBtn = document.getElementById('pk-chat-close');
  var body = document.getElementById('pk-chat-body');
  var chipsBox = document.getElementById('pk-chat-chips');
  var form = document.getElementById('pk-chat-form');
  var input = document.getElementById('pk-chat-input');
  var langBtns = root.querySelectorAll('.pk-chat-lang button');
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  var lang = 'fr';
  try { var saved = sessionStorage.getItem('pk_chat_lang'); if (saved === 'fr' || saved === 'tn' || saved === 'en') lang = saved; } catch (e) {}

  /* ---------- Textes de l'interface ---------- */
  var UI = {
    fr: { fab: 'Aide', ph: 'Pose ta question…', fallback: "Je n'ai pas bien compris 🤔. Essaie avec d'autres mots, ou choisis un sujet ci-dessous.", loginHint: 'Il faut être connecté pour cette étape.' },
    tn: { fab: '3awni', ph: 'Es2el hna…', fallback: 'Ma fhemtech mlih 🤔. A3ml el so2el b kelmet o5ra, wala ikhtar mawdhou3 mel louta.', loginHint: 'Lazem tkoun connecté bech t3adi hedhi.' },
    en: { fab: 'Help', ph: 'Ask your question…', fallback: "I didn't quite get that 🤔. Try other words, or pick a topic below.", loginHint: 'You need to be logged in for this step.' }
  };

  var LINKS = {
    register: { href: 'index.php?action=register', fr: "Créer un compte", tn: 'A3mel compte', en: 'Sign up' },
    login: { href: 'index.php?action=login', fr: 'Se connecter', tn: 'Dkhoul (Log in)', en: 'Log in' },
    forgot: { href: 'index.php?action=forgot_password', fr: 'Mot de passe oublié', tn: 'Nsit el mot de passe', en: 'Forgot password' },
    profile: { href: 'index.php?action=profile', fr: 'Mon profil', tn: 'Profil mte3i', en: 'My profile' },
    parkings: { href: 'index.php?action=parkings_front', fr: 'Voir les parkings', tn: 'Chouf el parkings', en: 'See parkings' },
    reserve: { href: 'index.php?action=reservation_new', fr: 'Réserver une place', tn: 'Reserve place', en: 'Book a spot' },
    myres: { href: 'index.php?action=my_reservations', fr: 'Mes réservations', tn: 'Reservations mte3i', en: 'My reservations' },
    admin: { href: 'index.php?action=admin', fr: 'Admin panel', tn: 'Admin panel', en: 'Admin panel' },
    space: { href: 'index.php?action=dashboard', fr: 'Mon espace', tn: 'Espace mte3i', en: 'My space' }
  };

  /* ---------- Base de connaissances ----------
     kw  : mots-clés (FR / darija en lettres latines / EN), sans accents
     a   : réponse par langue ; links : boutons ; login : nécessite une connexion */
  var KB = [
    { id: 'hello',
      kw: ['salut', 'bonjour', 'bonsoir', 'hello', 'hi', 'hey', 'salam', 'aslema', '3aslema', 'ahla', 'marhba', 'cc', 'coucou', 'sbe7 el 5ir', 'sba7 el 5ir'],
      a: {
        fr: "Bonjour ! 👋 Je suis l'assistant Parkini. Je t'explique comment utiliser le site : inscription, réservation, paiement, annulation… Choisis un sujet ou pose ta question.",
        tn: "Aslema ! 👋 Ena l'assistant mte3 Parkini. Nfasserlek kifech testa3mel el site: inscription, réservation, paiement, annulation... Ikhtar mawdhou3 wala es2el.",
        en: "Hello! 👋 I'm the Parkini assistant. I can explain how to use the site: sign-up, booking, payment, cancellation… Pick a topic or ask a question."
      } },
    { id: 'overview', label: { fr: 'Comment ça marche ?', tn: 'Kifech nesta3mel el site ?', en: 'How does it work?' },
      kw: ['kifech nesta3mel', 'kifeh nesta3mel', 'nesta3ml', 'nesta3mel', 'nista3mel', 'ista3mel', 'ista3ml', 'kifeh', 'kifech', 'comment utiliser', 'comment ca marche', 'comment ca fonctionne', 'utiliser', 'utilise', 'how to use', 'how does', 'how do i', 'how it works', 'fonctionne', 'mode d emploi', 'guide', 'tutoriel', 'explique', 'expliquer', 'fasserli', 'fassarli', 'fasser', '3awni', '3awen', 'aide', 'aidez', 'help', 'ya3ni', 'c quoi', "c'est quoi", 'what is', 'parkini', 'site'],
      a: {
        fr: "Parkini TN, c'est 5 étapes :\n1) Crée un compte (Sign up) puis connecte-toi.\n2) Va sur « Parkings » : Tunis, Ben Arous ou Ariana.\n3) « Réserver une place » : choisis le parking, la date et l'heure, puis clique une place libre sur le plan.\n4) Paie en ligne par carte (simulation de démonstration) ou en espèces.\n5) Récupère ton reçu avec QR code. Dans « Mes réservations », tu vois l'itinéraire vers ta place, tu peux annuler ou laisser un avis.",
        tn: "El site fih 5 khatawet:\n1) A3mel compte (Sign up) w dkhel (Log in).\n2) Mel page « Parkings » ikhtar el ville: Tunis, Ben Arous wala Ariana.\n3) « Réserver une place »: ikhtar el parking, el date w el wa9t, w 3ala el plan 5tar place libre.\n4) Idfa3 online bel carte (démo, mouch flous 7a9i9iya) wala cash.\n5) Tal9a el reçu m3a QR code. Fi « Mes réservations » tchouf el itinéraire lel place, tnajem tannuler wala t7ot avis.",
        en: "Parkini TN works in 5 steps:\n1) Sign up, then log in.\n2) Open “Parkings”: Tunis, Ben Arous or Ariana.\n3) “Book a spot”: pick the parking, date and time, then click a free spot on the map.\n4) Pay online by card (demo simulation) or in cash.\n5) Get your receipt with a QR code. In “My reservations” you can see the route to your spot, cancel, or leave a review."
      }, links: ['parkings', 'reserve'] },
    { id: 'register', label: { fr: "S'inscrire", tn: 'Kifech na3mel compte', en: 'Sign up' },
      kw: ['inscription', 'inscrire', 'inscris', 'sign up', 'signup', 'register', 'create account', 'creer un compte', 'creer compte', 'nouveau compte', 'na3mel compte', 'na3mel account', 'nasna3 compte', 'nsajel', 'tasjil', 'compte'],
      a: {
        fr: "Pour t'inscrire : clique sur « Sign up » et remplis le formulaire : username (3 à 50 caractères : lettres, chiffres, _ ou -), email, mot de passe (8 caractères minimum), nom, prénom et téléphone. Ensuite connecte-toi avec ton email et ton mot de passe.",
        tn: "Bech tsajel: dhghat 3la « Sign up » w a3mer el formulaire: username (men 3 lel 50 7arf: 7rouf, arqem, _ wala -), email, mot de passe (8 7rouf 3al a9al), nom, prénom w téléphone. Ba3d dkhel bel email w el mot de passe.",
        en: "To sign up: click “Sign up” and fill in the form: username (3–50 characters: letters, digits, _ or -), email, password (at least 8 characters), last name, first name and phone. Then log in with your email and password."
      }, links: ['register', 'login'] },
    { id: 'login', label: { fr: 'Se connecter', tn: 'Kifech nedkhol', en: 'Log in' },
      kw: ['connexion', 'se connecter', 'connecter', 'login', 'log in', 'sign in', 'signin', 'dkhoul', 'dkhol', 'ndakhel', 'nodkhol', 'nedkhol', 'identifiant', 'deconnexion', 'logout', 'log out', 'ne9der nodkhol'],
      a: {
        fr: "Clique sur « Log in », saisis ton email et ton mot de passe. Pour te déconnecter, utilise « Log out » dans le menu. Si tu n'as pas de compte, inscris-toi d'abord ; si tu as oublié ton mot de passe, utilise le lien « Mot de passe oublié ».",
        tn: "Dhghat 3la « Log in », ekteb el email w el mot de passe. Bech te5rej: « Log out » fel menu. Ken ma3andekch compte, a3mel inscription louwel; ken nsit el mot de passe, esta3mel « Mot de passe oublié ».",
        en: "Click “Log in” and enter your email and password. Use “Log out” in the menu to sign out. No account yet? Sign up first; forgot your password? Use the “Forgot password” link."
      }, links: ['login', 'forgot'] },
    { id: 'forgot', label: { fr: 'Mot de passe oublié', tn: 'Nsit el mot de passe', en: 'Forgot password' },
      kw: ['mot de passe oublie', 'oublie', 'oublier', 'forgot', 'forget', 'reset', 'reinitialiser', 'reinitialisation', 'nsit', 'nssit', 'nsitou', 'mdp oublie', 'perdu mot de passe', 'password lost'],
      a: {
        fr: "Sur la page de connexion, clique « Mot de passe oublié », saisis ton email : un lien de réinitialisation est généré. Il est valable 1 heure, à usage unique, et on ne peut en demander qu'un par minute. (En mode démo local, le lien s'affiche directement sur la page.)",
        tn: "Fi page el login dhghat 3la « Mot de passe oublié » w ekteb el email: yetsna3lek lien bech tbaddel el mot de passe. El lien yekhdem sa3a wa7da w mara wa7da bark, w tnajem ttleb wa7ed fi d9i9a. (Fel démo locale el lien yodhher direct fel page.)",
        en: "On the login page click “Forgot password” and enter your email: a reset link is generated. It is valid for 1 hour, works once, and you can request only one per minute. (In local demo mode the link is shown directly on the page.)"
      }, links: ['forgot'] },
    { id: 'profile', label: { fr: 'Mon profil', tn: 'Profil mte3i', en: 'My profile' },
      kw: ['profil', 'profile', 'avatar', 'photo', 'image de profil', 'changer mot de passe', 'change password', 'modifier mon', 'modifier email', 'ta3di', 'nbaddel', 'nbadel', 'badel', 'tswira', 'username', 'mon compte', 'my account'],
      a: {
        fr: "Dans « My profile » tu peux : modifier ton username, email, nom, prénom et téléphone ; changer ta photo de profil (5 Mo max) ; et changer ton mot de passe (le mot de passe actuel est demandé).",
        tn: "Fi « My profile » tnajem: tbaddel el username, email, nom, prénom w téléphone; tbaddel el tswira (max 5 Mo); w tbaddel el mot de passe (yitleb menek el mot de passe el 9dim).",
        en: "In “My profile” you can edit your username, email, name and phone; change your profile picture (5 MB max); and change your password (the current password is required)."
      }, links: ['profile'], login: true },
    { id: 'parkings', label: { fr: 'Les parkings', tn: 'El parkings', en: 'Parkings' },
      kw: ['parking', 'parkings', 'ville', 'villes', 'tunis', 'ariana', 'ben arous', 'benarous', 'win', 'wein', 'wayn', 'liste', 'lawej', 'nlawej', 'trouver', 'find', 'where', 'disponible', 'dispo', 'places libres', 'free spot', 'ouvert', 'complet', 'full'],
      a: {
        fr: "La page « Parkings » liste les parkings avec leur tarif, leurs places disponibles, leur statut (ouvert / complet) et leur note moyenne. Il y a trois plans graphiques : Parking Tunis (36 places), Parking Ben Arous (32 places) et Parking Ariana (39 places).",
        tn: "Page « Parkings » twarri el parkings m3a el tarif, el places disponibles, el statut (ouvert / complet) w el note moyenne. Aandek 3 plans: Parking Tunis (36 place), Parking Ben Arous (32 place) w Parking Ariana (39 place).",
        en: "The “Parkings” page lists every parking with its rate, available spots, status (open / full) and average rating. There are three graphical maps: Parking Tunis (36 spots), Parking Ben Arous (32 spots) and Parking Ariana (39 spots)."
      }, links: ['parkings', 'reserve'], login: true },
    { id: 'reserve', label: { fr: 'Réserver une place', tn: 'Kifech nreserve', en: 'Book a spot' },
      kw: ['reserver', 'reservation', 'reserve', 'book', 'booking', 'nreserve', 'n7ajez', '7ajez', '7ajz', 'resa', 'reservi', 'nechri place', 'place', 'date', 'heure', 'duree', 'horaire', 'creneau'],
      a: {
        fr: "Pour réserver : menu « Parkings » ou « Réserver une place » → choisis le parking → indique début et fin (durée de 1 h à 24 h, pas de date passée) → le plan s'affiche : clique une place libre (ou laisse vide : la première place libre est attribuée automatiquement) → choisis le mode de paiement → « Confirmer la réservation ».",
        tn: "Bech treserve: menu « Parkings » wala « Réserver une place » → ikhtar el parking → 7ot el début w el fin (men sa3a l 24 sa3a, ma tnajemch tkhtar wa9t fet) → yodhher el plan: dhghat 3la place libre (wala khalliha fargha w yatik awel place libre automatique) → ikhtar tari9et el paiement → « Confirmer la réservation ».",
        en: "To book: “Parkings” or “Book a spot” → choose the parking → set start and end (1 h to 24 h, no past dates) → the map appears: click a free spot (or leave it empty and the first free one is assigned automatically) → choose the payment mode → “Confirm reservation”."
      }, links: ['reserve'], login: true },
    { id: 'plan', label: { fr: 'Couleurs du plan', tn: 'El alwen fel plan', en: 'Map colours' },
      kw: ['couleur', 'couleurs', 'rouge', 'bleu', 'vert', 'plan', 'colour', 'color', 'red', 'blue', 'green', 'alwen', 'lawn', '7amra', '7mer', 'zar9a', 'azra9', 'carte du parking', 'sélection', 'selection', 'choisir place', 'num de place', 'numero de place'],
      a: {
        fr: "Sur le plan : place normale = libre, tu peux la choisir ; place rouge = déjà réservée ; place bleue = en cours d'utilisation. Rouge et bleue ne sont pas sélectionnables. Le plan se met à jour tout seul toutes les 15 secondes. Après avoir cliqué une place, un chemin animé part de l'ENTRÉE jusqu'à elle.",
        tn: "Fel plan: place 3adia = libre, tnajem tkhtarha; place 7amra = mreservya; place zar9a = fi isti3mel. El 7amra w el zar9a ma tetkhtarech. El plan yetbaddel wa7dou kol 15 thaniya. Wa9t tdhghat 3la place, yodhher tari9 m7arrek men el ENTRÉE lel place.",
        en: "On the map: a normal spot is free and can be picked; a red spot is already booked; a blue spot is currently in use. Red and blue can't be selected. The map refreshes itself every 15 seconds. After you click a spot, an animated path leads from the ENTRANCE to it."
      }, links: ['reserve'], login: true },
    { id: 'price', label: { fr: 'Prix et remise', tn: '9addeh el prix', en: 'Price & discount' },
      kw: ['prix', 'tarif', 'montant', 'combien', 'cout', 'price', 'cost', 'how much', 'fee', '9adeh', '9adch', 'kadeh', 'kadch', 'ch7al', 'chhal', 'flous', 'thaman', 'tmen', 'remise', 'fidelite', 'discount', 'reduction', 'promo', 'dt', 'tnd', 'dinar'],
      a: {
        fr: "Le montant est calculé automatiquement par le serveur : tarif horaire du parking × durée, et toute heure entamée est due. Tu obtiens une remise fidélité de 10 % à partir de 3 réservations terminées. Les tarifs sont en dinars (TND) ; tu les vois sur la page « Parkings ».",
        tn: "El montant yetsab wa7dou: tarif el sa3a mte3 el parking × el modda, w kol sa3a bdhit ta5edha kemla. Ba3d 3 réservations terminées yetla3lek remise 10 %. El prix bel dinar (TND) w tchoufou fi page « Parkings ».",
        en: "The amount is computed automatically by the server: the parking's hourly rate × duration, and any started hour is charged in full. You get a 10 % loyalty discount after 3 completed reservations. Prices are in dinars (TND) and shown on the “Parkings” page."
      }, links: ['parkings'] },
    { id: 'payment', label: { fr: 'Paiement', tn: 'Kifech nkhalles', en: 'Payment' },
      kw: ['paiement', 'payer', 'payment', 'pay', 'carte', 'card', 'especes', 'cash', 'visa', 'mastercard', 'nkhalles', 'nkhallas', 'nodfa3', 'khalas', '5alas', 'online', 'en ligne', 'cb', 'pay now', 'bank', 'banque', 'virtuel', 'virtual', 'demo'],
      a: {
        fr: "Deux modes :\n• Paiement en ligne : la place est retenue 15 minutes, tu es redirigé vers la facture puis le formulaire (nom, numéro de carte, MM/YY, CVV, « Pay Now »). C'est une simulation de démonstration : aucun débit réel. Sans paiement dans les 15 min, la réservation est annulée automatiquement.\n• Espèces : la réservation reste « en attente » et tu paies sur place.",
        tn: "Aandek zouz tourouq:\n• Online: el place tebka mawjouda 15 d9i9a, ya3mellek redirection lel facture w ba3d el formulaire (el esm, numéro carte, MM/YY, CVV, « Pay Now »). Hedhi simulation démo: ma yetkhasmech flous 7a9i9iya. Ken ma khallastech fi 15 d9i9a, el réservation tetlghe wa7dha.\n• Cash: el réservation tebka « en attente » w tkhalles fel parking.",
        en: "Two modes:\n• Online payment: the spot is held for 15 minutes, you're taken to the invoice and then the form (name, card number, MM/YY, CVV, “Pay Now”). It's a demo simulation: nothing is really charged. If you don't pay within 15 min the booking is cancelled automatically.\n• Cash: the booking stays “pending” and you pay on site."
      }, login: true },
    { id: 'testcard', label: { fr: 'Cartes de test', tn: 'Cartes test', en: 'Test cards' },
      kw: ['carte de test', 'carte test', 'test card', 'cartes test', '4242', '5555', 'numero de carte', 'card number', 'cvv', 'expiration', 'expiry', 'luhn', 'quelle carte', 'which card', 'ay carte'],
      a: {
        fr: "Cartes de démonstration (date d'expiration dans le futur) :\n• Visa : 4242 4242 4242 4242, CVV 123\n• Mastercard : 5555 5555 5555 4444, CVV 123\n• American Express : 3782 822463 10005, CVV 1234\nElles servent uniquement pour la démo : ne saisis jamais ta vraie carte.",
        tn: "Cartes démo (el expiration lazem fil mosta9bel):\n• Visa: 4242 4242 4242 4242, CVV 123\n• Mastercard: 5555 5555 5555 4444, CVV 123\n• American Express: 3782 822463 10005, CVV 1234\nBark lel démo: ma t7otch carte mte3ek el 7a9i9iya.",
        en: "Demo cards (expiry date in the future):\n• Visa: 4242 4242 4242 4242, CVV 123\n• Mastercard: 5555 5555 5555 4444, CVV 123\n• American Express: 3782 822463 10005, CVV 1234\nThey are for the demo only: never enter your real card."
      }, login: true },
    { id: 'receipt', label: { fr: 'Reçu et QR code', tn: 'Reçu w QR code', en: 'Receipt & QR' },
      kw: ['recu', 'receipt', 'qr', 'qr code', 'ticket', 'facture', 'invoice', 'scanner', 'scan', 'justificatif', 'reference', 'pkr'],
      a: {
        fr: "La facture (avant paiement) montre client, référence (PKR-000042), parking, place, date, durée et montant. Après un paiement réussi, tu obtiens le reçu avec un QR code : il contient le reçu en texte (client, parking, place, montant, référence de transaction, type de carte + 4 derniers chiffres), donc un téléphone le lit sans internet. Retrouve-le dans « Mes réservations » → « Reçu / QR ».",
        tn: "El facture (9bal el khlas) twarri el client, el référence (PKR-000042), el parking, el place, el date, el modda w el montant. Ba3d el khlas yatik el reçu m3a QR code: fih el reçu ktiba (client, parking, place, montant, référence transaction, type carte + a5er 4 arqem), donc telifoun yo9rah men ghir internet. Tal9ah fi « Mes réservations » → « Reçu / QR ».",
        en: "The invoice (before payment) shows the customer, reference (PKR-000042), parking, spot, date, duration and amount. After a successful payment you get the receipt with a QR code: it contains the receipt as text (customer, parking, spot, amount, transaction reference, card type + last 4 digits), so a phone can read it without internet. Find it in “My reservations” → “Receipt / QR”."
      }, links: ['myres'], login: true },
    { id: 'cancel', label: { fr: 'Annuler / remboursement', tn: 'Kifech nannuler', en: 'Cancel / refund' },
      kw: ['annuler', 'annulation', 'annule', 'cancel', 'rembours', 'refund', 'nannuler', 'nannule', 'nel8i', 'nelghi', 'elghi', 'lghi', 'l8i', 'tarajja3', 'trajja3', 'flous raj3in', 'remboursement'],
      a: {
        fr: "Annulation depuis « Mes réservations » (une confirmation s'affiche) :\n• Plus de 24 h avant le début : remboursement total\n• Entre 2 h et 24 h avant : remboursement de 50 %\n• Moins de 2 h avant : annulation impossible côté client.\nLa place redevient libre immédiatement.",
        tn: "El annulation tetsna3 men « Mes réservations » (tetla3 confirmation):\n• Akther men 24 sa3a 9bal el début: remboursement kemel\n• Binet 2 sa3at w 24 sa3a: remboursement 50 %\n• A9al men 2 sa3at: ma tnajemch tannuler.\nEl place terja3 libre fil 7in.",
        en: "Cancel from “My reservations” (a confirmation window appears):\n• More than 24 h before the start: full refund\n• Between 2 h and 24 h before: 50 % refund\n• Less than 2 h before: not possible for the customer.\nThe spot becomes free again immediately."
      }, links: ['myres'], login: true },
    { id: 'myres', label: { fr: 'Mes réservations', tn: 'Reservations mte3i', en: 'My reservations' },
      kw: ['mes reservations', 'my reservations', 'historique', 'history', 'itineraire', 'itinerary', 'guidage', 'route', 'chemin', 'direction', 'tari9', 'tri9', 'statut', 'status', 'en attente', 'pending', 'terminee', 'reservations mte3i'],
      a: {
        fr: "La page « Mes réservations » liste ton historique avec le statut (Active / Terminée / Annulée) et le paiement (En attente / Payé / Remboursé). Boutons : Reçu / QR, Facture / Payer, Itinéraire (chemin animé vers ta place), Annuler, et Avis après une réservation terminée. Les réservations dont la date de fin est passée passent en « Terminée » automatiquement.",
        tn: "Page « Mes réservations » twarri el historique m3a el statut (Active / Terminée / Annulée) w el paiement (En attente / Payé / Remboursé). El boutons: Reçu / QR, Facture / Payer, Itinéraire (tari9 m7arrek lel place), Annuler, w Avis ba3d réservation terminée. Ki yfout wa9t el fin, el réservation twalli « Terminée » wa7dha.",
        en: "“My reservations” lists your history with the status (Active / Completed / Cancelled) and payment (Pending / Paid / Refunded). Buttons: Receipt / QR, Invoice / Pay, Route (animated path to your spot), Cancel, and Review after a completed booking. Reservations whose end date has passed become “Completed” automatically."
      }, links: ['myres'], login: true },
    { id: 'review', label: { fr: 'Laisser un avis', tn: 'Avis / note', en: 'Leave a review' },
      kw: ['avis', 'note', 'notes', 'review', 'rating', 'rate', 'commentaire', 'comment', 'etoile', 'stars', 'star', '9iyem', 'ta9yim', 'ra2y', 'ray'],
      a: {
        fr: "Après une réservation terminée, va dans « Mes réservations » et laisse une note de 1 à 5 avec un commentaire. Un seul avis par réservation. La note moyenne est affichée sur chaque parking.",
        tn: "Ba3d réservation terminée, imchi l « Mes réservations » w 7ot note men 1 l 5 m3a commentaire. Avis wa7ed fi kol réservation. El note moyenne todhher 3la kol parking.",
        en: "After a completed booking, go to “My reservations” and leave a 1–5 rating with a comment. One review per reservation. The average rating is shown on each parking."
      }, links: ['myres'], login: true },
    { id: 'admin', label: { fr: 'Espace admin', tn: 'Espace admin', en: 'Admin area' },
      kw: ['admin', 'administrateur', 'backoffice', 'back office', 'back-office', 'dashboard', 'tableau de bord', 'gestion', 'gerer', 'statistique', 'statistiques', 'graphique', 'transactions', 'transaction', 'users', 'utilisateurs'],
      a: {
        fr: isAdmin
          ? "Dans l'Admin panel tu peux : gérer les utilisateurs, les parkings et les réservations (ajout dans une fenêtre modale, modification, suppression avec confirmation), et voir le dashboard : graphiques circulaires (utilisateurs, parkings, réservations, paiements) et la liste des transactions « VIRTUAL PAYMENT » (SUCCESS / FAILED). Règles : un parking ne peut pas être supprimé s'il a des réservations actives."
          : "Le backoffice est réservé aux administrateurs : gestion des utilisateurs, parkings, réservations, et un dashboard avec statistiques et transactions. Les utilisateurs normaux utilisent « Mon espace ».",
        tn: isAdmin
          ? "Fel Admin panel tnajem: tdir gestion lel utilisateurs, parkings w réservations (ajout fi fenêtre modale, modification, suppression m3a confirmation), w tchouf el dashboard: graphiques circulaires (utilisateurs, parkings, réservations, paiements) w el transactions « VIRTUAL PAYMENT » (SUCCESS / FAILED). Parking ma yetfaskhech ken 3andou réservations actives."
          : "El backoffice lel admins bark: gestion utilisateurs, parkings, réservations w dashboard m3a statistiques w transactions. El users el 3adiyin yesta3mlou « Mon espace ».",
        en: isAdmin
          ? "In the Admin panel you can manage users, parkings and reservations (add in a modal window, edit, delete with confirmation) and see the dashboard: pie charts (users, parkings, reservations, payments) and the “VIRTUAL PAYMENT” transactions list (SUCCESS / FAILED). A parking can't be deleted while it has active reservations."
          : "The backoffice is reserved for administrators: user, parking and reservation management plus a dashboard with statistics and transactions. Regular users use “My space”."
      }, links: isAdmin ? ['admin'] : (logged ? ['space'] : []) },
    { id: 'security', label: { fr: 'Sécurité', tn: 'Amen', en: 'Security' },
      kw: ['securite', 'secure', 'securise', 'donnees', 'privacy', 'prive', 'safe', 'safety', 'hash', 'amen', 'aman', 'm2amen', 'protege', 'data', 'confidentialite'],
      a: {
        fr: "Les mots de passe sont hachés, les formulaires protégés par jeton CSRF et les sessions sécurisées. Pour le paiement, le numéro complet de la carte et le CVV ne sont jamais enregistrés : seuls le type de carte et les 4 derniers chiffres sont conservés.",
        tn: "El mots de passe ma7chiyin (hash), el formulaires m7miyin bel jeton CSRF w el sessions amnin. Fel paiement, numéro carte el kamel w el CVV ma yetsajlouch abadan: ken type el carte w a5er 4 arqem.",
        en: "Passwords are hashed, forms are protected by a CSRF token and sessions are secured. For payments, the full card number and the CVV are never stored: only the card type and the last 4 digits are kept."
      } },
    { id: 'problem', label: { fr: "J'ai un problème", tn: 'Aandi mochkla', en: 'I have a problem' },
      kw: ['probleme', 'problem', 'bug', 'erreur', 'error', 'mochkla', 'moshkla', 'mouchkla', 'ma yemchich', 'ma yekhdemch', 'marche pas', 'ne marche pas', 'not working', 'doesnt work', "doesn't work", 'bloque', 'stuck', 'impossible', 'support', 'contact', 'contacter', 'ne9es'],
      a: {
        fr: "Voici quelques pistes : 1) lis le message d'erreur affiché sous le champ concerné ; 2) recharge la page (F5) ; 3) vérifie que tu es connecté ; 4) vérifie les dates (pas dans le passé, durée de 1 h à 24 h) et que le parking est ouvert et non complet ; 5) pour le paiement, utilise une carte de test valide. Si ça persiste, contacte un administrateur.",
        tn: "Jarreb el 7ouloul hedhom: 1) a9ra el message d'erreur li yodhher ta7t el champ; 2) a3mel recharge lel page (F5); 3) etakked eli enta connecté; 4) etakked mel dates (mouch fi el madhi, modda men sa3a l 24 sa3a) w el parking ouvert w mouch complet; 5) fel paiement esta3mel carte test s7i7a. Ken tebka el mochkla, a3mel contact m3a admin.",
        en: "Some things to try: 1) read the error message under the field; 2) reload the page (F5); 3) make sure you're logged in; 4) check the dates (not in the past, 1–24 h) and that the parking is open and not full; 5) for payment, use a valid test card. If it persists, contact an administrator."
      } },
    { id: 'thanks',
      kw: ['merci', 'thanks', 'thank you', 'thx', 'yaatik', '3aychek', 'aychek', 'barakallah', 'saha', 'ys7a7', 'bye', 'au revoir', 'bsa7a', 'ma3a salema', 'a bientot'],
      a: {
        fr: "Avec plaisir ! 😊 Bon stationnement sur Parkini TN.",
        tn: "Bil hanna ! 😊 Bsa7a w parking mrigel m3a Parkini TN.",
        en: "You're welcome! 😊 Happy parking with Parkini TN."
      } }
  ];

  var CHIP_IDS = ['overview', 'register', 'reserve', 'plan', 'price', 'payment', 'cancel', 'receipt', 'myres', 'problem'];

  /* ---------- Recherche de la réponse ---------- */
  function norm(s) {
    s = String(s).toLowerCase();
    try { s = s.normalize('NFD').replace(/[\u0300-\u036f]/g, ''); } catch (e) {}
    s = s.replace(/[’`´]/g, "'").replace(/[^a-z0-9' ]+/g, ' ').replace(/\s+/g, ' ').trim();
    return ' ' + s + ' ';
  }
  function findEntry(text) {
    var h = norm(text), best = null, bestScore = 0;
    for (var i = 0; i < KB.length; i++) {
      var score = 0;
      for (var j = 0; j < KB[i].kw.length; j++) {
        var k = norm(KB[i].kw[j]).trim();
        if (!k) continue;
        var hit = k.length <= 3 ? h.indexOf(' ' + k + ' ') !== -1 : h.indexOf(k) !== -1;
        if (hit) score += k.length;
      }
      if (score > bestScore) { bestScore = score; best = KB[i]; }
    }
    return best;
  }
  function byId(id) { for (var i = 0; i < KB.length; i++) if (KB[i].id === id) return KB[i]; return null; }

  /* ---------- Affichage ---------- */
  function scrollDown() { body.scrollTop = body.scrollHeight; }
  function addMsg(text, who) {
    var d = document.createElement('div');
    d.className = 'pk-msg ' + who;
    d.textContent = text;
    body.appendChild(d); scrollDown();
    return d;
  }
  function addLinks(ids) {
    if (!ids || !ids.length) return;
    var box = document.createElement('div');
    box.className = 'pk-links';
    ids.forEach(function (id) {
      var L = LINKS[id]; if (!L) return;
      var a = document.createElement('a');
      a.href = L.href; a.textContent = L[lang];
      box.appendChild(a);
    });
    if (box.childNodes.length) { body.appendChild(box); scrollDown(); }
  }
  function renderEntry(entry) {
    addMsg(entry.a[lang], 'bot');
    var ids = (entry.links || []).slice();
    if (entry.login && !logged) {
      addMsg(UI[lang].loginHint, 'bot');
      ids = ['login', 'register'];
    }
    addLinks(ids);
  }
  function reply(entry) {
    var t = document.createElement('div');
    t.className = 'pk-typing';
    t.innerHTML = '<i></i><i></i><i></i>';
    body.appendChild(t); scrollDown();
    window.setTimeout(function () {
      if (t.parentNode) t.parentNode.removeChild(t);
      if (entry) renderEntry(entry); else addMsg(UI[lang].fallback, 'bot');
    }, reduce ? 0 : 450);
  }
  function renderChips() {
    chipsBox.textContent = '';
    CHIP_IDS.forEach(function (id) {
      var e = byId(id); if (!e) return;
      var b = document.createElement('button');
      b.type = 'button'; b.textContent = e.label[lang];
      b.addEventListener('click', function () { addMsg(e.label[lang], 'me'); reply(e); });
      chipsBox.appendChild(b);
    });
  }
  function applyLang() {
    input.placeholder = UI[lang].ph;
    var lbl = root.querySelector('.pk-chat-fab-label'); if (lbl) lbl.textContent = UI[lang].fab;
    for (var i = 0; i < langBtns.length; i++) langBtns[i].classList.toggle('on', langBtns[i].getAttribute('data-lang') === lang);
    renderChips();
  }

  /* ---------- Événements ---------- */
  function openPanel() {
    root.classList.add('open'); panel.hidden = false;
    fab.setAttribute('aria-expanded', 'true');
    if (!body.childNodes.length) { renderEntry(byId('hello')); }
    window.setTimeout(function () { input.focus(); }, 50);
  }
  function closePanel() {
    root.classList.remove('open'); panel.hidden = true;
    fab.setAttribute('aria-expanded', 'false'); fab.focus();
  }
  fab.addEventListener('click', openPanel);
  closeBtn.addEventListener('click', closePanel);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !panel.hidden) closePanel(); });

  for (var i = 0; i < langBtns.length; i++) {
    langBtns[i].addEventListener('click', function () {
      lang = this.getAttribute('data-lang');
      try { sessionStorage.setItem('pk_chat_lang', lang); } catch (e) {}
      applyLang();
    });
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var text = input.value.trim();
    if (!text) return;
    input.value = '';
    addMsg(text, 'me');
    reply(findEntry(text));
  });

  applyLang();
})();
