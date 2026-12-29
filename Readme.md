# Affinités — Mini site de rencontres (Symfony)

Application web de rencontres développée avec Symfony et Doctrine.  
Un visiteur choisit un profil de démonstration en session, découvre d'autres profils majeurs filtrables par ville et tranche d'âge, envoie des cœurs, peut **matcher**, **refuser** un cœur reçu ou **bloquer** un profil indésirable, et consulter les **statistiques** illustrées par des graphiques SVG.

---

## 1. Comment fonctionne le site ?

1. **Choix du profil courant (`/demo/connexion`)** : sans authentification , vous sélectionnez un profil actif (ex. `Lune29` ou `Pixel35`). 
2. **Explorer & Découvrir (`/profils` et `/profils/decouvrir`)** :
   - `/profils` liste tous les profils actifs (avec recherche par ville/pseudo et création de profil).
   - `/profils/decouvrir` affiche uniquement les profils que vous n'avez **pas encore aimés** et qui ne sont **ni bloqués par vous, ni bloqueurs**, avec filtres par ville et âge min/max (18–99 ans).
3. **Envoyer un cœur, Matcher, Refuser, Bloquer** :
   - **♥ Envoyer un cœur** (`POST /profils/{id}/coeur`) : enregistre un `Coeur` unique (`emetteur` → `destinataire`). Si l'autre profil vous a déjà envoyé un cœur, c'est un **Match** !
   - **♥ Matcher** : sur la page **Mes cœurs** (`/mes-coeurs`, section *Cœurs reçus*) ou sur la fiche d'un profil qui vous a envoyé un cœur, un bouton permet de renvoyer un cœur en un clic pour créer le match.
   - **✕ Refuser** (`POST /coeurs/{id}/refuser`) : supprime un cœur reçu sans bloquer l'émetteur.
   - **Retirer mon cœur** (`POST /coeurs/{id}/retirer`) : annule un cœur envoyé (et supprime le match associé).
   - **⊘ Bloquer / Débloquer** (`POST /profils/{id}/bloquer`, `POST /profils/{id}/debloquer`) : enregistre un `Blocage`, supprime les cœurs dans les deux sens et masque mutuellement les deux profils dans *Découvrir*.
4. **Statistiques (`/statistiques`)** : affiche les compteurs globaux (profils actifs, cœurs, matchs), deux graphiques SVG responsifs (répartition par ville + historique des 7 derniers jours) et les tableaux détaillés.

---

## 2. Lancer le projet 

> **Important (performance sous Windows)** : `Dockerfile` active **PHP OPcache** + `realpath_cache`, et `docker-compose.yml` place `var/cache` et `var/log` dans un volume Docker Linux natif (`symfony_var`) pour éviter la latence de lecture/écriture NTFS. Reconstruisez l'image au premier lancement après mise à jour :

```bash
cd Pj_Affinity
docker-compose up -d --build
docker exec -it symfony_app bash
cd /var/www/apptuteur
php bin/console doctrine:migrations:migrate 
php bin/console doctrine:schema:validate
php bin/console app:charger-profiles
exit
```

> **En cas de base partiellement migrée** : si vous aviez déjà lancé le projet avant l'ajout de la migration `profil`, exécutez `docker-compose down -v` puis relancez les commandes ci-dessus.

Accès :
- **Site web** : `http://localhost:8000`
- **phpMyAdmin** : `http://localhost:8081` (utilisateur `user`, mot de passe `password`, base `symfony_db`)

---

## 3. Comment tester toutes les fonctionnalités (Scénario pas à pas)

1. Ouvrez `http://localhost:8000` : vérifiez la page d'accueil, le widget interactif *Lune29 ♥ Pixel35* et le menu responsive.
2. Cliquez sur **Choisir un profil** (`/demo/connexion`) et sélectionnez **Lune29**. Vérifiez que `Lune29` apparaît dans la barre de navigation.
3. Allez dans **Découvrir** (`/profils/decouvrir`) :
   - Testez sans filtre (`Lune29` ne doit pas apparaître).
   - Testez `Ville = Brest`, puis `Âge min = 25` et `Âge max = 30`.
   - Testez `Âge min = 30` et `Âge max = 25` → un message d'erreur s'affiche sans résultat.
   - Envoyez un cœur à **Pixel35** : il disparaît de *Découvrir*.
4. Allez sur la fiche de **Lune29** via `/profils` ou tentez un envoi à soi-même → refusé.
5. Cliquez sur **Changer** dans le menu, puis choisissez **Pixel35** :
   - Ouvrez **Mes cœurs** (`/mes-coeurs`) : vous voyez **Lune29** dans *Cœurs reçus* avec les boutons **♥ Matcher**, **✕ Refuser** et **⊘ Bloquer**.
   - Cliquez sur **♥ Matcher** → message « C'est un match avec Lune29 ! » et le profil passe dans *Mes matchs*.
6. Testez **Retirer mon cœur** : le match disparaît chez les deux profils.
7. Testez **Refuser** sur un autre cœur reçu : le cœur disparaît.
8. Testez **Bloquer** sur un profil : il disparaît de *Découvrir*, les cœurs entre vous sont supprimés, et vous pouvez le débloquer depuis le bas de *Mes cœurs* ou depuis sa fiche.
9. Ouvrez **Statistiques** (`/statistiques`) : vérifiez les 3 KPI, les 2 graphiques SVG et les tableaux par rapport à phpMyAdmin.

---