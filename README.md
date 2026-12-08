
# Knowledge Learning

## 1. Présentation du projet

Knowledge Learning est une plateforme de formation en ligne développée dans le cadre du projet final de la formation de développeur web du Centre Européen de Formation (CEF).

L'application permet aux utilisateurs de consulter un catalogue de formations, d'acheter des cursus ou des leçons, de suivre des cours en ligne, de valider leurs acquis et d'obtenir des certificats.

Une interface d'administration permet également de gérer les formations, les utilisateurs et de consulter les achats effectués.

## 2. Technologies utilisées

- PHP 8.2
- Symfony 7.4
- MariaDB 10.4
- Doctrine ORM
- Doctrine Migrations
- Doctrine Fixtures
- Twig
- HTML5
- CSS3
- JavaScript
- Symfony AssetMapper
- Symfony Security
- Symfony Mailer
- Mailtrap Sandbox
- Stripe Sandbox
- Stripe CLI
- Dompdf
- Composer
- Git et GitHub
- PHPUnit

## 3. Environnement de développement

Le projet a été développé sous Windows 10 avec les outils suivants :

- Visual Studio Code
- XAMPP
- phpMyAdmin
- Symfony CLI
- Composer
- Git
- Stripe CLI

## 4. Prérequis

Avant d'installer le projet, disposer des éléments suivants :

- PHP 8.2 ou supérieur compatible avec le projet
- Composer
- Symfony CLI
- Git
- XAMPP ou un serveur MariaDB compatible
- phpMyAdmin ou un outil équivalent
- Un compte gratuit Mailtrap
- Un environnement Stripe Sandbox
- Stripe CLI
- Une connexion Internet

Les outils officiels sont disponibles aux adresses suivantes :

- PHP : https://www.php.net/
- Composer : https://getcomposer.org/
- Symfony CLI : https://symfony.com/download
- Git : https://git-scm.com/
- XAMPP : https://www.apachefriends.org/
- Mailtrap : https://mailtrap.io/
- Stripe CLI : https://docs.stripe.com/stripe-cli

## 5. Installation du projet

### 5.1. Récupération du code source

Cloner le dépôt GitHub :

```bash
git clone https://github.com/mialyrabarison/knowledge-learning.git
```

Accéder au dossier du projet :

```bash
cd knowledge-learning
```

### 5.2. Installation des dépendances

Exécuter la commande suivante :

```bash
composer install
```

Installer les dépendances JavaScript gérées par AssetMapper :

```bash
php bin/console importmap:install
```

## 6. Configuration de la base de données

### 6.1. Démarrage de MariaDB

Ouvrir XAMPP Control Panel et démarrer Apache et MySQL.

Accéder à phpMyAdmin :

http://localhost/phpmyadmin

### 6.2. Création de la base de données

Créer une base de données nommée :

```text
knowledge_learning
```

Créer ou utiliser un utilisateur MariaDB disposant des droits nécessaires sur cette base de données.

### 6.3. Importation de la base de données

Le fichier `knowledge_learning.sql` est fourni séparément au correcteur.

Dans phpMyAdmin :

1. Sélectionner la base de données knowledge_learning.
2. Cliquer sur Importer.
3. Sélectionner le fichier knowledge_learning.sql.
4. Exécuter l'importation.

Ce fichier contient la structure de la base de données, le catalogue des formations et les données de démonstration, dont le compte administrateur destiné au correcteur.

Il n'est donc pas nécessaire de recréer les tables ou de charger les Fixtures après l'importation.

Attention : ne pas exécuter la commande doctrine:fixtures:load sur la base de données importée, car elle pourrait supprimer les données existantes.

## 7. Configuration des variables d'environnement

Créer un fichier `.env.local` à la racine du projet, au même niveau que le fichier `.env`.

Ajouter les paramètres suivants en remplaçant les valeurs d'exemple par les identifiants correspondant à l'environnement local :

```dotenv
APP_ENV=dev
APP_SECRET=VOTRE_SECRET_APPLICATION

DATABASE_URL="mysql://UTILISATEUR:MOT_DE_PASSE@127.0.0.1:3306/knowledge_learning?serverVersion=10.4.32-MariaDB&charset=utf8mb4"

MAILER_DSN=smtp://USERNAME:PASSWORD@sandbox.smtp.mailtrap.io:2525

STRIPE_PUBLIC_KEY=VOTRE_CLE_PUBLIQUE_TEST
STRIPE_SECRET_KEY=VOTRE_CLE_SECRETE_TEST
STRIPE_WEBHOOK_SECRET=VOTRE_CLE_WEBHOOK
```

Adapter la version de MariaDB et le port si nécessaire.

Les caractères spéciaux présents dans les identifiants de connexion doivent être encodés dans les URL de configuration.

Le fichier `.env.local` contient des informations confidentielles et ne doit pas être publié sur GitHub.

### 7.1. Configuration de Mailtrap

Mailtrap Sandbox est utilisé pour tester l'envoi des e-mails de confirmation d'inscription.

Pour configurer la messagerie :

1. Créer un compte gratuit sur https://mailtrap.io/.
2. Accéder à Email Sandbox.
3. Ouvrir ou créer une Sandbox.
4. Accéder à l'onglet Integration.
5. Sélectionner SMTP.
6. Récupérer les paramètres de connexion.
7. Renseigner MAILER_DSN dans le fichier .env.local.

Les e-mails de confirmation générés par l'application seront disponibles dans cette Sandbox.

Documentation officielle :

https://docs.mailtrap.io/email-sandbox/setup/sandbox-smtp-integration

### 7.2. Configuration de Stripe

Stripe est utilisé exclusivement en environnement de test.

Aucune transaction bancaire réelle n'est effectuée.

Pour configurer le paiement :

1. Créer un compte Stripe et un environnement Sandbox.
2. Récupérer les clés API de test de cette Sandbox.
3. Renseigner STRIPE_PUBLIC_KEY et STRIPE_SECRET_KEY dans le fichier .env.local.
4. Installer Stripe CLI.
5. Connecter Stripe CLI au compte Stripe.

```bash
stripe login
```

Sélectionner le même environnement Sandbox que celui utilisé pour les clés API de l'application.

Exécuter ensuite la commande suivante :

```bash
stripe listen --events checkout.session.completed,checkout.session.async_payment_succeeded --forward-to http://127.0.0.1:8000/stripe/webhook
```

Stripe CLI affiche une clé de signature Webhook commençant par `whsec_`.

Copier cette clé dans la variable STRIPE_WEBHOOK_SECRET du fichier .env.local.

Laisser le terminal Stripe CLI actif pendant les tests de paiement.

Documentation officielle :

https://docs.stripe.com/stripe-cli

## 8. Vérification de l'installation

Vérifier la configuration Symfony :

```bash
php bin/console lint:yaml config
php bin/console lint:twig templates
php bin/console lint:container
```

Vérifier la correspondance entre les entités Doctrine et la base de données importée :

```bash
php bin/console doctrine:schema:validate
```

Vérifier l'état des migrations :

```bash
php bin/console doctrine:migrations:status
```

Vider le cache Symfony :

```bash
php bin/console cache:clear
```

## 9. Lancement de l'application

Vérifier que MariaDB est démarré.

Depuis le dossier du projet, exécuter :

```bash
symfony server:start -d
```

Accéder à l'application depuis le navigateur :

http://127.0.0.1:8000

Pour vérifier l'état du serveur :

```bash
symfony server:status
```

Pour arrêter le serveur :

```bash
symfony server:stop
```

## 10. Comptes utilisateurs

### 10.1. Compte administrateur

Un compte administrateur de démonstration a été spécialement créé pour le correcteur.

Ce compte est déjà activé et dispose des droits d'administration.

Les identifiants de connexion sont communiqués séparément dans le document privé destiné au correcteur.

### 10.2. Compte client

Le correcteur peut créer son propre compte client depuis la page S'inscrire.

Après l'inscription :

1. Ouvrir la Sandbox Mailtrap.
2. Consulter l'e-mail de confirmation.
3. Cliquer sur le lien d'activation.
4. Se connecter à Knowledge Learning.

Cette procédure permet de tester l'inscription, l'activation du compte et l'authentification.

## 11. Données de paiement de test

Pour effectuer un achat fictif, utiliser les informations suivantes :

| Information | Valeur |
|---|---|
| Numéro de carte | 4242 4242 4242 4242 |
| Date d'expiration | 12/30 |
| CVC | 123 |
| Titulaire | Nom fictif |

Utiliser exclusivement des cartes bancaires de test fournies par Stripe.

## 12. Fonctionnalités de l'application

### 12.1. Visiteur

- Consulter la page d'accueil.
- Créer un compte.
- Activer son compte par e-mail.
- Se connecter.

### 12.2. Client

- Consulter le catalogue des formations.
- Consulter les détails des cursus et des leçons.
- Ajouter un cursus ou une leçon au panier.
- Effectuer un paiement sécurisé en mode test.
- Accéder aux formations achetées.
- Consulter les supports de cours et les vidéos.
- Valider les leçons.
- Obtenir un certificat après validation de toutes les leçons d'un thème.
- Télécharger ses certificats au format PDF.
- Consulter et modifier son profil.
- Modifier son mot de passe.
- Se déconnecter.

### 12.3. Administrateur

- Consulter le tableau de bord.
- Consulter les statistiques de l'application.
- Ajouter, modifier et supprimer des thèmes.
- Ajouter, modifier et supprimer des cursus.
- Ajouter, modifier et supprimer des leçons.
- Consulter et rechercher les utilisateurs.
- Gérer les rôles des utilisateurs.
- Activer ou désactiver les comptes clients.
- Consulter et filtrer les achats.
- Accéder à l'interface client.

## 13. Structure du projet

```text
knowledge-learning/
├── assets/
├── config/
├── migrations/
├── public/
├── src/
│   ├── Controller/
│   ├── DataFixtures/
│   ├── Entity/
│   ├── Form/
│   ├── Repository/
│   ├── Security/
│   └── Service/
├── templates/
├── tests/
├── translations/
├── .env
├── .gitignore
├── composer.json
├── composer.lock
└── README.md
```

- assets : ressources CSS et JavaScript.
- config : configuration de Symfony et de ses composants.
- migrations : historique des modifications de la base de données.
- public : point d'entrée de l'application et ressources publiques.
- Controller : traitement des requêtes et gestion des pages.
- DataFixtures : données initiales de démonstration.
- Entity : entités représentant les données métier.
- Form : formulaires Symfony.
- Repository : accès aux données.
- Security : vérification et sécurité des utilisateurs.
- Service : logique métier de l'application.
- templates : interfaces réalisées avec Twig.
- tests : environnement destiné aux tests automatisés.
- translations : fichiers de traduction.

## 14. Modèle de données

L'application repose sur sept entités métier principales :

| Entité | Description |
|---|---|
| User | Gestion des comptes utilisateurs |
| Theme | Gestion des thèmes de formation |
| Cursus | Gestion des cursus |
| Lesson | Gestion des leçons |
| Purchase | Enregistrement des achats |
| LessonValidation | Enregistrement des validations des leçons |
| Certification | Gestion des certifications |

Un thème contient plusieurs cursus et un cursus contient plusieurs leçons.

Un achat concerne soit un cursus, soit une leçon.

L'achat d'un cursus permet d'accéder à l'ensemble des leçons de ce cursus.

Un certificat est délivré lorsque toutes les leçons d'un même thème ont été validées par l'utilisateur.

## 15. Organisation de la logique métier

Les principaux services de l'application sont :

- CartService : gestion du panier.
- FormationAccessService : contrôle des droits d'accès aux formations.
- PurchaseService : traitement et enregistrement des achats.
- LessonValidationService : gestion de la validation des leçons.
- CertificationService : vérification des conditions d'obtention des certificats.
- CertificatePdfService : génération des certificats PDF.

Cette organisation permet de séparer la logique métier du traitement des requêtes effectué par les contrôleurs.

## 16. Sécurité

L'application intègre notamment les mécanismes suivants :

- Hachage des mots de passe.
- Confirmation des inscriptions par e-mail.
- Protection des formulaires sensibles par jetons CSRF.
- Contrôle des rôles et des droits d'accès.
- Vérification de l'activation des comptes.
- Contrôle des droits d'accès aux formations achetées.
- Protection de l'accès aux certificats individuels.
- Vérification de la signature des Webhooks Stripe.
- Protection contre les enregistrements multiples d'un même achat.
- Conservation des informations confidentielles dans les variables d'environnement locales.

Les fichiers contenant des identifiants confidentiels ne sont pas publiés sur le dépôt GitHub.

## 17. Vérifications fonctionnelles

Les principales fonctionnalités ont fait l'objet de vérifications manuelles pendant le développement :

- Inscription d'un utilisateur.
- Activation du compte par e-mail.
- Connexion et déconnexion.
- Contrôle des droits d'accès.
- Gestion du catalogue des formations.
- Gestion du panier.
- Achat d'un cursus.
- Achat d'une leçon.
- Accès aux formations achetées.
- Validation des leçons.
- Obtention d'un certificat.
- Téléchargement d'un certificat PDF.
- Gestion des utilisateurs.
- Consultation des achats.
- Consultation du tableau de bord administrateur.

Les vérifications techniques comprennent également la validation des fichiers YAML, des templates Twig, du conteneur Symfony et du schéma Doctrine.

## 18. Tests automatisés

PHPUnit est installé dans le projet.

L'environnement de tests a été préparé, mais la suite de tests automatisés n'est pas finalisée.

Les vérifications fonctionnelles présentées dans ce projet ont principalement été réalisées manuellement.

## 19. Documents complémentaires

Les éléments complémentaires du projet sont remis séparément :

- Dossier de présentation du projet.
- Documentation de conception UML.
- Modèle physique de données.
- Documentation du code.
- Guide d'installation destiné au correcteur.
- Fichier SQL de la base de données.
- Identifiants du compte administrateur de démonstration.
- Support de présentation orale.

## 20. Contexte d'utilisation

Knowledge Learning est une application réalisée dans un cadre pédagogique.

Les formations, les contenus de démonstration et les transactions de paiement sont destinés à l'évaluation du projet.

L'application est prévue pour être installée et exécutée dans un environnement local.

Aucun paiement réel ne doit être effectué.

## 21. Auteur

Projet final de la formation de développeur web.

Centre Européen de Formation (CEF).

Projet : Knowledge Learning.

Année : 2026.
