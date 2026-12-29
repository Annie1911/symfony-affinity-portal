# Affinités — Mini site de rencontres (Symfony)

Application web de rencontres développée avec Symfony et Doctrine.  
Un visiteur choisit un profil de démonstration en session, découvre d'autres profils majeurs filtrables par ville et tranche d'âge, envoie des cœurs, peut **matcher**, **refuser** un cœur reçu ou **bloquer** un profil indésirable, et consulter les **statistiques** illustrées par des graphiques SVG.

---

## 1. Lancer le projet 

### Prérequis
- Docker Desktop installé et démarré.
- Git installé.

### Étape 1 — Cloner le projet

```bash
git clone https://github.com/Annie1911/symfony-affinity-portal.git
cd symfony-affinity-portal
```

### Étape 2 — Démarrer Docker

Depuis la racine du projet :

```bash
docker-compose up -d --build
```

### Étape 3 — Configurer la base de données

Créer le fichier `apptuteur/.env.local` 

Y ajouter :

```dotenv
DATABASE_URL="mysql://user:password@db:3306/symfony_db?serverVersion=8.0&charset=utf8mb4"
```

### Étape 4 — Installer les dépendances Symfony


```bash
docker exec -it symfony_app bash
cd /var/www/apptuteur
composer install
```

### Étape 5 — Initialiser la base de données

Toujours dans le conteneur, exécuter :

```bash
php bin/console doctrine:migrations:migrate
php bin/console doctrine:schema:validate
php bin/console app:charger-profiles
```

### Étape 6 — Accéder à l'application

- Site web : http://localhost:8000
- phpMyAdmin : http://localhost:8081
- Utilisateur : `user`
- Mot de passe : `password`
- Base de données : `symfony_db`

```

> **En cas de base partiellement migrée** : si vous aviez déjà lancé le projet avant l'ajout de la migration `profil`, exécutez `docker-compose down -v` puis relancez les commandes ci-dessus.

Accès :
- **Site web** : `http://localhost:8000`
- **phpMyAdmin** : `http://localhost:8081` (utilisateur `user`, mot de passe `password`, base `symfony_db`)

---

## 2. Comment tester toutes les fonctionnalités (Scénario pas à pas)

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
