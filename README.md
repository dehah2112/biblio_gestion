# Bibliothèque ISET Sfax — Gestion de bibliothèque et des emprunts

Mini-projet du module **Atelier Framework Web Avancé** (MP DSIR – GLNT, ISET Sfax, 2026/2027).
Application web **Symfony 7.4 LTS** permettant de gérer le catalogue d'une bibliothèque, les réservations
et les emprunts de livres, avec un **agent IA de suivi des emprunts et de relance**.

Réalisé par : **Dehah M'Seissa** — Encadrant : **M. Faiez Charfi**

---

## Fonctionnalités

### Agent bibliothèque (`ROLE_AGENT`)
- Tableau de bord (livres, réservations en attente, emprunts en cours, retards, utilisateurs)
- Gestion (CRUD) des **catégories, éditeurs, auteurs et livres**, avec contraintes de validation
- Consultation des **réservations en attente** et **enregistrement de l'emprunt**
  (un livre non réservé ne peut pas être emprunté)
- **Enregistrement du retour** d'un livre
- Consultation des **emprunts et retours**, et de la **liste des livres non retournés**
- Consultation de la **liste des utilisateurs**
- **Agent IA de relance** : détection des emprunts en retard, rédaction d'e-mails personnalisés,
  **envoi uniquement après validation humaine**

### Étudiant (`ROLE_ETUDIANT`)
- Inscription et connexion
- Consultation du catalogue et **recherche par catégorie / auteur / éditeur**
- **Réservation d'un livre** (annulée automatiquement si le livre n'est pas emprunté sous 24 h)
- Suivi de ses réservations et alerte en cas de retard

---

## Technologies

| Élément | Version / outil |
|---|---|
| PHP | 8.3 (minimum requis par `symfony/ai-bundle`) |
| Framework | Symfony 7.4 LTS (`--webapp`) |
| Base de données | MariaDB 10.4 (XAMPP) via Doctrine ORM |
| Interface | Twig + Bootstrap 5.3 + Bootstrap Icons |
| IA | `symfony/ai-bundle`, `symfony/ai-agent`, `symfony/ai-gemini-platform` (0.15) |
| Modèle IA | Google Gemini `gemini-3.5-flash-lite` (offre gratuite) |
| E-mails | Symfony Mailer (capturés par le profiler en développement) |

---

## Installation

### 1. Prérequis
- PHP **8.3** avec les extensions `intl`, `pdo_mysql`, `mbstring`, `openssl`, `curl`, `zip`, `sodium`
- Composer, Symfony CLI, MySQL / MariaDB (XAMPP)
- Dans `php.ini`, renseigner `curl.cainfo` et `openssl.cafile` (fichier `cacert.pem`) pour les appels HTTPS à l'API IA

### 2. Récupérer le projet et installer les dépendances
```bash
git clone <url-du-depot> biblio_gestion
cd biblio_gestion
composer install
```

### 3. Configurer l'environnement local
Créer un fichier **`.env.local`** (jamais versionné) :
```env
DATABASE_URL="mysql://root:@127.0.0.1:3306/biblio_db?serverVersion=10.4.32-MariaDB&charset=utf8mb4"
GEMINI_API_KEY=votre_cle_api_gemini
```
La clé Gemini gratuite se crée sur https://aistudio.google.com (menu *Clés API*).

### 4. Créer la base de données
```bash
symfony console doctrine:database:create
symfony console doctrine:migrations:migrate
```

### 5. Lancer l'application
```bash
symfony serve -d
```
Ouvrir http://127.0.0.1:8000

### 6. Créer un compte agent
S'inscrire sur `/register` (le compte est créé avec `ROLE_ETUDIANT`), puis :
```bash
symfony console dbal:run-sql "UPDATE user SET roles = JSON_ARRAY('ROLE_AGENT') WHERE email = 'agent@iset.tn'"
```

---

## Architecture

```
src/
├── Ai/Tool/EmpruntsEnRetard.php     # Tool #[AsTool] utilisé par l'agent IA
├── Controller/
│   ├── HomeController.php            # Tableaux de bord agent / étudiant
│   ├── EtudiantController.php        # Catalogue, recherche, réservation
│   ├── AgentController.php           # Réservations, emprunts, retours, utilisateurs
│   ├── RelanceController.php         # Relances IA avec validation humaine
│   ├── LivreController.php, AuteurController.php, EditeurController.php, CategorieController.php (CRUD)
│   ├── RegistrationController.php, SecurityController.php
├── Entity/   Livre, Auteur, Editeur, Categorie, User, Reservation, Emprunt
├── Form/     Formulaires CRUD, inscription, recherche
├── Repository/  Requêtes QueryBuilder / DQL (recherche, retards, disponibilités)
└── Service/
    ├── ReservationService.php        # Règles de réservation, disponibilité, expiration 24 h
    ├── EmpruntService.php            # Emprunt (depuis une réservation) et retour
    └── RelanceService.php            # Appel de l'agent IA et envoi des e-mails validés
```

### Règles de gestion
- **Disponibilité** = nombre d'exemplaires − emprunts en cours − réservations actives
- Une réservation `EN_ATTENTE` passe à `ANNULEE` après **24 h** (contrôle effectué à chaque consultation)
- Un emprunt est **toujours créé à partir d'une réservation** (relation OneToOne obligatoire)
- Durée d'un emprunt : **14 jours** ; au-delà, l'emprunt est **en retard**

### Agent IA de suivi des emprunts et de relance
1. L'agent bibliothèque clique sur *Générer les relances avec l'IA*.
2. L'agent `relance` (Gemini) appelle le tool **`emprunts_en_retard`**, qui lit les retards en base.
3. L'IA rédige un sujet et un message personnalisés pour chaque lecteur.
4. L'agent bibliothèque **relit, modifie et coche** les e-mails à envoyer.
5. Seuls les e-mails validés sont envoyés. **Le destinataire est toujours lu en base, jamais fourni par l'IA.**

Test en ligne de commande :
```bash
symfony console ai:agent:call relance
```

---

## Sécurité
- Accès par rôle (`access_control`) : `/agent/*` réservé à `ROLE_AGENT`, `/etudiant/*` à `ROLE_ETUDIANT`
- Jetons **CSRF** sur toutes les actions de modification (réservation, emprunt, retour, suppression, envoi)
- Mots de passe hachés, clés et identifiants uniquement dans `.env.local`
- Suppression d'un éditeur ou d'une catégorie bloquée s'il reste des livres rattachés

## Limites et perspectives
- `symfony/ai-bundle` est **expérimental** (pas de garantie de rétrocompatibilité)
- Offre gratuite Gemini : quotas limités, et les contenus envoyés peuvent servir à améliorer les produits Google
  (utiliser uniquement des données de test)
- Perspectives : envoi réel des e-mails via un serveur SMTP, tâche planifiée (Symfony Scheduler) pour
  l'expiration et les relances, pagination du catalogue, tests automatisés
