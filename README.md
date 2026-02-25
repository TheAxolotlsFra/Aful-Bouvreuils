# Bouvreuils.fr — Site refait à neuf

Redesign complet du site AFUL Les Bouvreuils (Mennecy, Essonne).

---

## 📁 Structure des fichiers

```
bouvreuils-site/
│
├── index.html              ← Page d'accueil
│
├── css/
│   └── style.css           ← Feuille de styles principale (toutes les pages)
│
├── js/
│   └── main.js             ← Scripts JavaScript (navigation, animations, formulaires…)
│
├── includes/
│   └── components.html     ← Référence des composants réutilisables (header, footer, sidebar)
│
└── pages/
    ├── bureau.html         ← Bureau & contact
    ├── ag.html             ← Assemblées Générales (convocations, CR, statuts)
    ├── article-ag-2026.html ← Détail article : Convocations AG février 2026
    ├── plans.html          ← Plans du quartier (masse + voies)
    ├── travaux.html        ← Travaux, autorisations, couleurs
    ├── nature.html         ← Nature, faune & flore
    ├── mieux-vivre.html    ← Mieux vivre, vie de quartier
    ├── historique.html     ← Historique Levitt & AFUL
    ├── annonces.html       ← Petites annonces résidents
    └── deposer-annonce.html ← Formulaire dépôt d'annonce
```

---

## 🎨 Design

- **Palette** : vert forêt (`#2d4a2d`), or (`#c9a84c`), sauge (`#8faa6f`), crème (`#faf8f3`)
- **Typographies** : Playfair Display (titres) + DM Sans (texte courant) — via Google Fonts
- **Philosophie** : naturel, organique, raffiné — cohérent avec l'identité verte du quartier

---

## 🔧 Technologies

- **HTML5** sémantique, sans framework
- **CSS3** pur avec variables CSS (`--forest`, `--gold`…), Grid, Flexbox
- **JavaScript** vanilla (ES6+), aucune dépendance externe
- Responsive mobile-first
- Accessible (roles ARIA, labels, navigation clavier)

---

## 🚀 Mise en ligne

1. Déposez l'ensemble du dossier sur votre hébergeur (FTP, SSH…)
2. Assurez-vous que `index.html` est à la racine
3. Les chemins relatifs (`../css/style.css`) fonctionnent tel quel
4. Pour intégrer dans Joomla : utiliser les composants de `includes/components.html`

---

## 📝 Pages incluses

| Page | Fichier | Description |
|------|---------|-------------|
| Accueil | `index.html` | Hero, actualités, sidebar, cartes info |
| Bureau | `pages/bureau.html` | Équipe, formulaire de contact |
| Assemblées Générales | `pages/ag.html` | Convocations, comptes-rendus, statuts |
| Article AG 2026 | `pages/article-ag-2026.html` | Détail article avec sidebar |
| Plans | `pages/plans.html` | Grille plans de masse + par voie, recherche |
| Travaux | `pages/travaux.html` | 3 étapes, tableau couleurs autorisées |
| Nature | `pages/nature.html` | Grille d'articles nature avec photos |
| Mieux vivre | `pages/mieux-vivre.html` | Articles + sidebar |
| Historique | `pages/historique.html` | Timeline chronologique Levitt |
| Annonces | `pages/annonces.html` | Grille avec filtres par catégorie |
| Déposer annonce | `pages/deposer-annonce.html` | Formulaire complet avec validation |

---

## ✏️ Personnalisation

- **Logo / couleurs** : modifiez les variables dans `:root {}` de `css/style.css`
- **Navigation** : éditez le bloc `<header class="site-header">` dans chaque page
- **Contenu** : remplacez les textes de démonstration par le vrai contenu
- **Images hero** : remplacez les URLs Unsplash par vos propres photos du quartier
- **Formulaires** : connectez les `action=""` à votre backend ou service (Formspree, etc.)

---

*© 2026 — Design réalisé par Claude (Anthropic) pour l'AFUL Les Bouvreuils*
