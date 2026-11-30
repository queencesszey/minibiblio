# MiniBiblio

Application Symfony 7.4 de gestion de livres, accessible :
- en **MVC** : pages web générées avec Twig (`/livres`, `/categories`) ;
- en **API REST** : routes `/api/livres` qui renvoient du JSON.

## Prérequis

- PHP 8.2 ou plus récent
- Composer
- MySQL ou MariaDB (par exemple via MAMP, XAMPP ou WAMP)
- Symfony CLI (recommandé)

## Installation

```bash
# 1. Cloner le projet
git clone https://github.com/queencesszey/minibiblio.git minibiblio
cd minibiblio

# 2. Installer les dépendances
composer install

# 3. Configurer la base de données dans un fichier .env.local, par exemple :
#    DATABASE_URL="mysql://root:root@127.0.0.1:8889/minibiblio?serverVersion=8.0.32&charset=utf8mb4"

# 4. Créer la base et les tables
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
```

## Lancement

```bash
symfony serve -d
# ou sans Symfony CLI : php -S 127.0.0.1:8000 -t public
```

Ouvrir http://127.0.0.1:8000 puis créer au moins une catégorie (`/categories/nouvelle`)
avant d'ajouter des livres.

## Pages web (MVC)

| URL | Rôle |
|---|---|
| `/livres` | Liste des livres (filtre `?categorie={id}`) |
| `/livres/nouveau` | Créer un livre |
| `/livres/{id}` | Détail d'un livre |
| `/livres/{id}/modifier` | Modifier un livre |
| `/livres/{id}/supprimer` | Supprimer un livre (POST + jeton CSRF) |
| `/categories` | Liste des catégories |
| `/categories/nouvelle` | Créer une catégorie |

Validation (commune au formulaire et à l'API) : `titre` et `auteur` obligatoires,
`annee` comprise entre 1450 et l'année en cours, `categorie` obligatoire.

## API REST

| Méthode | Route | Rôle | Réponses |
|---|---|---|---|
| GET | `/api/livres` | Liste des livres (filtre `?categorie={id}`) | 200 |
| GET | `/api/livres/{id}` | Détail d'un livre | 200, 404 |
| POST | `/api/livres` | Créer un livre | 201, 400 |
| PUT | `/api/livres/{id}` | Modifier un livre | 200, 400, 404 |
| DELETE | `/api/livres/{id}` | Supprimer un livre | 204, 404 |

### Exemple : créer un livre

Requête :

```http
POST /api/livres
Content-Type: application/json

{
  "titre": "Le Petit Prince",
  "auteur": "Antoine de Saint-Exupéry",
  "annee": 1943,
  "resume": "Un aviateur rencontre un petit prince.",
  "categorieId": 1
}
```

Réponse `201 Created` :

```json
{
  "id": 1,
  "titre": "Le Petit Prince",
  "auteur": "Antoine de Saint-Exupéry",
  "annee": 1943,
  "resume": "Un aviateur rencontre un petit prince.",
  "categorie": { "id": 1, "nom": "Roman" }
}
```

### Exemple : données invalides

Réponse `400 Bad Request` :

```json
{
  "erreurs": {
    "annee": "L'année doit être comprise entre 1450 et 2026.",
    "titre": "Le titre est obligatoire.",
    "auteur": "L'auteur est obligatoire."
  }
}
```

### Exemple : livre inexistant

`GET /api/livres/99999` → `404 Not Found` : `{ "erreur": "Livre introuvable." }`

## Tester l'API

Le fichier `requests.http` teste toutes les routes, avec les cas de succès et d'erreur.
Il s'ouvre dans PhpStorm, ou dans VS Code avec l'extension REST Client.

## Choix techniques

- Contrôleurs écrits à la main (sans API Platform, EasyAdmin ni make:crud).
- Relation ManyToOne : un livre a une catégorie, une catégorie a plusieurs livres.
- Références circulaires évitées : l'API construit le JSON à la main (`livreEnTableau()`).
- Validation écrite une seule fois dans l'entité `Livre` (`#[Assert]` + `#[Assert\Callback]`
  pour l'année maximale), utilisée par le formulaire et par l'API.
- Bonus : filtre par catégorie sur les pages et dans l'API.
- 
