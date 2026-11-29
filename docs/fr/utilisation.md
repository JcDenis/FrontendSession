# FrontendSession : guide d'utilisation

FrontendSession permet à vos visiteurs de s'inscrire, de se connecter et de gérer leur compte directement sur le blog, sans passer par l'administration.

## Table des matières

1. [Réglages du blog](#réglages-du-blog)
2. [La page « Mon compte »](#la-page--mon-compte-)
3. [Inscription d'un visiteur](#inscription-dun-visiteur)
4. [Valider les inscriptions](#valider-les-inscriptions)
5. [Connexion, profil et mot de passe](#connexion-profil-et-mot-de-passe)
6. [Valider les changements de profil](#valider-les-changements-de-profil)
7. [Mot de passe oublié](#mot-de-passe-oublié)
8. [Le widget](#le-widget)
9. [Limiter les commentaires](#limiter-les-commentaires)
10. [Bon à savoir](#bon-à-savoir)

## Réglages du blog

Allez dans **Paramètres du blog**, puis ouvrez « Paramètres des plugins pour ce blog ». Au départ, seule la case de validation des changements de profil est cochée dans le bloc « Frontend sessions ».

![Réglages vides](img/reglages-blog-vide.png)

Cochez ce dont vous avez besoin :

* **Autoriser les sessions publiques** : active la page de connexion.
* **Autoriser le formulaire public d'inscription** : les visiteurs peuvent créer un compte.
* **Valider les changements de profil faits sur le blog** (coché par défaut) : un super administrateur valide chaque changement de pseudonyme, de prénom ou de nom avant qu'il soit appliqué.
* **Autoriser la récupération publique de mot de passe** : les visiteurs peuvent demander un nouveau mot de passe.

Renseignez ensuite les adresses mail :

* **Email des superviseurs des inscriptions** : les adresses (séparées par des virgules) qui reçoivent un mail à chaque nouvelle inscription et à chaque demande de changement de profil.
* **Email sans-réponse des inscriptions** : l'expéditeur des mails envoyés aux visiteurs.

Vous pouvez aussi indiquer le lien de la page « Conditions Générales d'Utilisation ». Si vous le remplissez, les visiteurs doivent cocher une case pour s'inscrire. Laissez vide sinon.

Les deux zones de texte permettent de personnaliser le message affiché sur la page quand le visiteur est connecté ou déconnecté. La case « Désactiver la feuille de style additionnelle » retire le style fourni par le plugin.

![Réglages remplis](img/reglages-blog.png)

## La page « Mon compte »

Elle se trouve à l'adresse `/session` de votre blog. Pour un visiteur déconnecté, elle propose trois formulaires : se connecter, s'inscrire et récupérer son mot de passe. Seuls les formulaires autorisés dans les réglages sont affichés.

![Page déconnecté](img/page-deconnecte.png)

Vous pouvez ajouter un lien vers cette page dans le menu du blog avec le plugin « Menu simple » : choisissez le type « Page de connexion publique ».

## Inscription d'un visiteur

Le visiteur remplit le formulaire : identifiant (3 caractères minimum, lettres et chiffres), pseudonyme, prénom, nom, email (deux fois) et mot de passe (6 caractères minimum, deux fois). Il doit cocher les conditions d'utilisation si vous en avez indiqué.

![Inscription remplie](img/inscription-remplie.png)

Après l'envoi, un message le prévient qu'un administrateur validera sa demande.

![Inscription envoyée](img/inscription-envoyee.png)

Le visiteur reçoit un mail de confirmation et les superviseurs reçoivent un mail avec un lien vers la liste des inscriptions en attente. Tant que le compte n'est pas validé, la connexion est refusée.

![Compte en attente](img/compte-en-attente.png)

## Valider les inscriptions

Dans l'administration, ouvrez **Système → Utilisateurs** et filtrez sur l'état « Inscription en attente ». Un compteur d'inscriptions en attente est aussi affiché sur le tableau de bord.

![Utilisateurs en attente](img/utilisateurs-en-attente.png)

Cochez l'utilisateur, choisissez l'action **Activé·e** puis validez. L'utilisateur reçoit un mail d'activation avec le lien de la page de connexion. L'action **Inscription en attente** fait l'inverse : elle remet un compte en attente.

Un utilisateur ne peut se connecter que s'il a la permission « FrontendSession » sur le blog. Les comptes créés par l'inscription l'ont automatiquement.

## Connexion, profil et mot de passe

Une fois connecté, le visiteur voit son pseudonyme, un formulaire « Profil » et un formulaire de changement de mot de passe.

![Page connecté](img/page-connecte.png)

Il saisit son mot de passe actuel, puis le nouveau deux fois. Un message confirme le changement.

![Mot de passe changé](img/mot-de-passe-change.png)

Dans le formulaire « Profil », il modifie son pseudonyme, son prénom et son nom, puis enregistre. Le pseudonyme est facultatif (3 caractères minimum, lettres, chiffres, point, tiret et souligné, sans espace) ; le prénom et le nom sont obligatoires. Son identifiant et son email ne se changent pas ici.

Si la validation des changements de profil est activée, son profil ne change pas tout de suite : la page affiche les valeurs demandées et indique qu'elles attendent la validation d'un administrateur. Il ne peut pas envoyer d'autre demande avant la décision.

![Profil en attente](img/profil-en-attente.png)

Les administrateurs du blog ne voient ni le formulaire « Profil » ni celui du mot de passe : ils modifient leur compte depuis l'administration.

## Valider les changements de profil

Les superviseurs des inscriptions reçoivent un mail à chaque demande, avec un lien vers la page **Système → Frontend sessions**, réservée aux super administrateurs. Un compteur de changements de profil en attente est aussi affiché sur le tableau de bord.

La page liste les demandes : identifiant, profil actuel, profil demandé (les valeurs modifiées sont en gras) et date.

![Changements de profil](img/changements-profil.png)

Cochez les demandes, choisissez **Valider le changement de profil** ou **Refuser le changement de profil**, puis validez. L'utilisateur reçoit un mail qui lui annonce la décision.

## Mot de passe oublié

Le visiteur saisit son identifiant et son email dans le formulaire « Mot de passe oublié ». Il reçoit un mail avec un lien.

![Récupération envoyée](img/recuperation-envoyee.png)

En cliquant sur ce lien, un nouveau mot de passe lui est envoyé par mail.

![Récupération confirmée](img/recuperation-confirmee.png)

À sa première connexion avec ce mot de passe, il doit en choisir un nouveau, dans les 10 minutes : passé ce délai, il doit se reconnecter.

![Changement obligatoire](img/changement-obligatoire.png)

Les administrateurs du blog ne peuvent pas utiliser ce formulaire : ils doivent changer leur mot de passe depuis l'administration.

## Le widget

Dans **Widgets**, ajoutez le widget « Session publique » à la zone de votre choix. Il propose :

* le titre (« Mon compte » par défaut) ;
* le contenu : formulaire et menu, formulaire seul ou menu seul ;
* les options habituelles des widgets (pages concernées, classe CSS…).

![Réglages du widget](img/widget-reglages.png)

Sur le blog, il affiche un formulaire de connexion réduit pour un visiteur déconnecté.

![Widget public](img/widget-public-deconnecte.png)

## Limiter les commentaires

Cochez **Limiter les nouveaux commentaires aux utilisateurs enregistrés** dans les réglages du blog. Les visiteurs non connectés ne voient alors plus le formulaire de commentaire. Tous les thèmes ne sont pas forcément compatibles avec cette option : vérifiez le résultat avec le vôtre.

## Bon à savoir

* Quand les commentaires sont réservés aux utilisateurs enregistrés, un visiteur non connecté voit, à la place du formulaire, « La création de commentaire est limitée aux utilisateurs enregistrés. » avec un lien **Se connecter**.
* Les messages par défaut affichés aux visiteurs connectés et non connectés sont traduits dans la langue du blog. Si vous les modifiez dans les réglages, votre texte est affiché tel quel.
