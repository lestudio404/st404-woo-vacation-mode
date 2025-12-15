=== ST404 - WooCommerce Vacation Mode ===
Contributors: lestudio404
Tags: woocommerce, vacation, maintenance, checkout, store-api
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.5.0
License: GPL-2.0+
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Bloque temporairement les commandes WooCommerce pendant vos congés ou périodes de maintenance.

== Description ==

ST404 - WooCommerce Vacation Mode vous permet de mettre votre boutique en pause de manière temporaire et sécurisée.

**Fonctionnalités principales :**

* **Blocage complet du checkout** : Aucune commande ne peut être finalisée (checkout classique et checkout en blocs / Store API)
* **Message personnalisé** : Remplace entièrement la page de checkout par votre message personnalisé
* **Alerte sur le panier** : Affiche automatiquement le message sur la page panier
* **Compatible Store API** : Fonctionne avec le checkout classique ET le nouveau checkout en blocs (WooCommerce Blocks)
* **Activation/désactivation simple** : Un simple bouton pour activer ou désactiver le mode vacances
* **Sécurité renforcée** : Blocage à plusieurs niveaux pour éviter toute commande non désirée

**Cas d'usage :**

* Période de congés
* Maintenance programmée
* Rupture de stock temporaire
* Événement spécial nécessitant une pause des ventes

== Installation ==

1. Envoyez le dossier du plugin dans `/wp-content/plugins/`
2. Activez "ST404 - WooCommerce Vacation Mode" dans `Extensions`
3. Allez dans `WooCommerce > Mode vacances` pour configurer le plugin

== Changelog ==

= 1.5.0 =
* Ajout du système de mises à jour automatiques depuis GitHub (PUC)
* Création du readme.txt et documentation intégrée
* Amélioration de l'interface admin avec mode d'emploi

= 1.4.0 =
* Version initiale avec support du checkout classique et Store API
* Blocage complet des commandes
* Message personnalisé sur checkout et panier

== Frequently Asked Questions ==

= Comment activer le mode vacances ? =

Allez dans `WooCommerce > Mode vacances` dans l'admin WordPress, cochez la case "Activer le mode vacances" et enregistrez.

= Les commandes en cours sont-elles affectées ? =

Non, seules les nouvelles commandes sont bloquées. Les commandes déjà passées et les pages de paiement existantes restent accessibles.

= Le mode vacances fonctionne-t-il avec le nouveau checkout en blocs ? =

Oui, le plugin est compatible avec le checkout classique ET le nouveau checkout en blocs (WooCommerce Blocks / Store API).

= Puis-je personnaliser le message affiché ? =

Oui, vous pouvez personnaliser entièrement le message dans les réglages du plugin. Le message s'affiche sur la page de checkout (qui remplace complètement le formulaire) et sur la page panier.

== Screenshots ==

1. Page de réglages du mode vacances
2. Message affiché sur la page de checkout
3. Message affiché sur la page panier

== Upgrade Notice ==

= 1.5.0 =
Mises à jour automatiques depuis GitHub activées. Le plugin se mettra à jour automatiquement.

