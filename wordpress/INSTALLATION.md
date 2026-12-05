# thinkGo sur WordPress

Le site est livré sous forme d’un **thème WordPress** (`thinkgo.zip`). À l’activation, le thème crée automatiquement les 21 pages (7 pages × FR/EN/DE) avec le contenu actuel, et règle l’accueil. Le rendu est identique au site statique (vérifié page par page, ordinateur et mobile).

## Mise à jour du thème

Apparence → Thèmes → Ajouter → Téléverser → choisir le nouveau `thinkgo.zip` → **Remplacer l’actuel par la version téléversée**. Ouvrir ensuite n’importe quelle page de l’admin : la mise à jour du contenu se fait seule (un encadré « Continuer » s’affiche si elle n’est pas terminée).

## Installation (5 minutes)

1. WordPress → **Apparence → Thèmes → Ajouter → Téléverser un thème** → choisir `thinkgo.zip` → **Installer**.
   - Si le fichier est refusé car trop lourd (~33 Mo, à cause de la vidéo) : demander à l’hébergeur d’augmenter la limite de téléversement, ou décompresser le zip et copier le dossier `thinkgo` dans `wp-content/themes/` par FTP / gestionnaire de fichiers.
2. Cliquer sur **Activer**. Les pages sont créées automatiquement.
   - Si une page existait déjà à la même adresse (ex. « contact »), elle est conservée en **brouillon** sous le nom `contact-ancien`.
   - Si le message « les pages du site n’ont pas encore été créées » apparaît, cliquer sur **Créer les pages**.
3. Vérifier **Réglages → Permaliens** : « Titre de la publication » (réglé automatiquement s’il n’y avait rien).

## Adresses

| Langue | Accueil | Autres pages |
|---|---|---|
| Français | `/` (page « Accueil ») | `/acquisition/`, `/cession/`, `/revue/`, `/a-propos/`, `/contact/`, `/confidentialite/` |
| English | `/en/` (page « English ») | `/en/acquisition/` … (pages enfants de « English ») |
| Deutsch | `/de/` (page « Deutsch ») | `/de/acquisition/` … (pages enfants de « Deutsch ») |

Ne pas changer les **slugs** de ces pages ni leur parent : le menu, le sélecteur de langue et le pied de page s’appuient dessus.

## Modifier le contenu

**Pages → (choisir la page) → Modifier.** Les titres, paragraphes et listes sont des blocs normaux : cliquer et taper. Les éléments plus techniques (vidéo, images, boutons avec icône, frise, carrousel) sont des blocs « HTML personnalisé » : on peut y changer le texte entre les balises, sans toucher au reste.

Chaque langue a ses propres pages : une modification en français doit être reportée dans les pages EN et DE si nécessaire.

## Ajouter un numéro de la Revue M&A

Chaque numéro est un **article** WordPress :

1. **Articles → Ajouter un article**.
2. **Titre** : `Revue M&A thinkGo N°6` (le numéro après « N° » sert d’ancre et s’affiche dans les cartes ; en anglais `thinkGo M&A Review No. 6`, en allemand `thinkGo M&A-Revue Nr. 6`).
3. **Contenu** : un titre de niveau 3 par pays (« Suisse », « Italie »…), puis une liste à puces ; le nom du deal en **gras**.
4. Panneau de droite → **Catégories** : cocher **Revue M&A (FR)** (ou EN / DE pour les autres langues). Sans cette catégorie, l’article n’apparaît pas.
5. **Extrait** (panneau de droite) : la phrase de résumé affichée sous le titre (« Suisse, Italie… À la une : … »).
6. **Image mise en avant** (facultatif) : sinon une des images de la revue est utilisée automatiquement.
7. **Date** : la date de publication est celle affichée (« 9 décembre 2026 »).
8. **Publier**, puis **WP Rocket → Vider le cache**.

Le numéro apparaît en haut de la page Revue M&A et dans les 3 cartes de l’accueil (les 3 plus récents).

## Ce qui se modifie dans les fichiers du thème

Menu, pied de page, titres SEO/descriptions et vidéo d’accueil sont dans le thème (`partials/` et `assets/`). Pour les changer, régénérer le thème :

```
python3 wordpress/build_wp.py . /tmp/wpout   # crée /tmp/wpout/thinkgo
```

(Le thème est généré à partir des pages HTML du site ; `wordpress/theme_src/` contient les fichiers PHP.)

## Ajouter un utilisateur pour les modifications

**Utilisateurs → Ajouter** → rôle **Éditeur** (modifie les pages, sans toucher aux réglages ni aux thèmes).
