# Resto'N

## Authors :

HO Damien
MOUSSAOUI Wassime  
VIGNE Lucas  

## Configuration :

Vous venez de cloner le dépôt du projet Resto'N.  
Démarrons désormais sa configuration.
Tout d'abord, lancez la commande ```composer install```. Cette dernière vous permettra d'installer composer et l'ensemble
des modules nécéssaires pour utiliser le projet, tel que les modules de Symfony et de Doctrine.
Pour générer la base de donnée avec les données fictive de développement, vous pouvez utiliser la commande ```composer db```.

À partir de ce point, vous avez déjà un projet fonctionnel pour développer dessus. Voyons donc certaines des
commandes principales :


Pour lancer le serveur de développement de Symfony, vous pouvez utiliser la commande ```composer start```.  
Pour effectuer une migration après avoir réalisé des changements impliquant cette dernière, vous pouvez utiliser la 
commande ```(php) bin/console make:migration```. Le 'php' devant la commande n'est pas forcément nécéssaire selon la
configuration de votre invite de commande, par exemple sur un environnement de développement php linux configuré pour.
Ensuite pour appliquer la migration, faites simplement ```bin/console doctrine:migrations:migrate --no-interaction```.
Ensuite, vous pouvez facilement régénérer la base de donnée, qui sera structurellement à jour.

## Scripts :

```start``` : Run the Symfony test web server.  
```test:phpcs``` : Run the PHP CS Fixer verification command.  
```fix:phpcs``` : Run the PHP CS Fixer fix command.  
```test:twigcs``` : Run the Twig CS Fixer verification command.  
```fix:twigcs``` : Run the Twig CS Fixer fix command.  
```test``` : Run the PHP CS Fixer and Twig CS Fixer verification command.  
```fix``` : Run the PHP CS Fixer and Twig CS Fixer fix command.  
```test:codeception``` : Clean the output and generated code of Codeception, destroy and created the database for the test and run Test by Codeception.  
```db``` : Build the database.  

## Présentation du projet :

Bienvenue sur le projet Resto'N. Ce dernier sert principalement à permettre au client de trouver des restaurants et
pouvoir y commander, sur place ou par livraison, ainsi que d'y réserver une table. L'application Resto'N offre également
une interface de gestion avec plusieurs outils, tel que la gestion des commandes et livraison, ainsi qu'une gestion du stock
dynamique lié aux commandes. La plupart des fonctionnalités nécéssitent d'être connecté sur l'application avec votre compte
Resto'N.

À votre disposition, vous avez des fichiers de création de données fictive, créer lors de l'exécution de ```composer db```,
ainsi que des utilisateurs pré-défini, comme l'utilisateur admin, dont l'email pour la connexion est admin@example.com
et le mot de passe 'test'. Par ailleurs, tous les comptes fictifs créés dans les données fictives (qui utilisent faker),
utilisent le mot de passe 'test'.

Petite précision, les cartes interactives des restaurants générés automatiquement ne s'affichent par, car les addresses
étant fictive, elles ne sont pas trouvées par le service de cartographie.

### Récapitualif des fonctionnalités :

Pour les visiteurs (sans connexion) :

- Consulter la liste des restaurants.
- Consulter les informations générales des restaurants (adresse, logo, description) ainsi que leur carte.
- Voir l'emplacement du restaurant (grâce à une carte interactive disponible sur la page de chaque restaurant) (si la carte n'apparaît pas, l'adresse renseignée n'est probablement pas valide, veuillez contacter le restaurant.)

Pour les clients (connexion obligatoire) :

- Réserver une table dans un restaurant.
- Rechercher un restaurant par nom (grâce à la barre de recherche de la barre de navigation).
- Commander sur place ou avec livraison dans un restaurant.
- Consulter ses réservations et ses commandes.
- Consulter l'historique de ses réservations et de ses commandes.
- Modifier son profil.
- Supprimer son compte ou se déconnecter.
- Noter les restaurants et laisser un avis.
- Consulter les avis du restaurant, ainsi que sa note moyenne et le nombre d'avis.
- Créer un restaurant sur notre application.
- Consulter le détail d'un plat (description, photo, prix).
- Utiliser le chatbot Resto'N (fonctionnalités résumées ci-dessous).
- Voir sur son profil la liste des restaurants avec lesquels l'utilisateur travaille.

Pour les serveurs (connexion en tant que serveur du restaurant obligatoire) :

- Consulter et supprimer les commandes du restaurant.
- Consulter et supprimer les réservations du restaurant.

Pour les propriétaires :

- Créer, modifier et supprimer les plats pour leur restaurant.
- Modifier et supprimer leur restaurant.
- Gérer leurs stocks
- Ajouter les ingrédients lors de la création / modification d'un plat. Attention : Désormais, les ingrédients devront
être en stock pour permettre la commande du plat, et chaque commande fera diminuer le stock des ingrédients. Attention
également, supprimer une commande n'incrémente pas le stock, si vous décidez d'annuler une commande qui n'a pas été
préparée, vous devrez vous-même remettre à jour votre stock.

### Fonctionnalité / Assistance fournie par le chatbot :
- Consulter les horaires d'un restaurant
- Donner les restaurants d'une ville demandée
- Voir tous les restaurants
- Consulter son profil
- Donner les plats d'un restaurant ainsi que la description, catégorie ou prix d'un plat du restaurant
- Réserver une table
- Commander
- Voir la carte d'un restaurant
- Consulter ses commandes
- Consulter ses réservations
- S'inscrire
- Se connecter
- Se déconnecter
- Modifier son profil
- Supprimer son compte
- Créer un restaurant
- Mettre à jour ou modifier son restaurant
- Supprimer son restaurant
- Gérer son restaurant
- Créer un plat
- Modifier un plat
- Supprimer un plat
