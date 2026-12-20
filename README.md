# Magixstripe - Passerelle de paiement Stripe pour Magix CMS 4

[![Release](https://img.shields.io/github/release/magix-cms/Magixstripe.svg)](https://github.com/magix-cms/Magixstripe/releases/latest) [![License](https://img.shields.io/github/license/magix-cms/Magixstripe.svg)](LICENSE) [![PHP Version](https://img.shields.io/badge/php-%3E%3D%208.2-blue.svg)](https://php.net/) [![Magix CMS](https://img.shields.io/badge/Magix%20CMS-4.x-success.svg)](https://www.magix-cms.com/)

Magixstripe est le module de paiement officiel par Carte Bancaire pour Magix CMS 4. Basé sur l'API moderne et ultra-sécurisée **Stripe Checkout** (`stripe/stripe-php`), il délègue la saisie des coordonnées bancaires aux serveurs de Stripe (conformité PCI/DSP2/3D-Secure).

Conçu comme un `addon`, il s'intègre automatiquement au moteur e-commerce `Magixcartpay`, mais peut également être utilisé de manière totalement autonome pour des paiements directs sécurisés par signature HMAC.

## 🚀 Fonctionnalités principales

* **Intégration Addon Native & Désactivable** : S'injecte automatiquement dans la page de commande de `Magixcartpay` (Hooks dynamiques) avec un interrupteur en admin (`mc_plugins_module`) permettant d'activer ou de détacher complètement Stripe du panier.
* **Séparation Live / Test & Accès Admin** : Gestion distincte des clés API et Webhook pour les modes **Test (Sandbox)** et **Production (Live)**, avec option `test_admin_only` pour réserver le mode Test aux administrateurs connectés.
* **Synchronisation Webhook & Idempotence** : Valide automatiquement les commandes en arrière-plan (`checkout.session.completed`, `checkout.session.expired`, `checkout.session.async_payment_failed`) et réveille les addons liés à `Magixcartpay` (ex. `MagixInvoice`).
* **Mode "Paiement Impulsif" sécurisé (HMAC)** : Encaissez des paiements directs depuis n'importe quelle page du site via un formulaire HTML signé (`impulsive_sig` / helper Smarty `{stripe_direct_signature}`).
* **Stripe Checkout Session moderne** : Compatible `stripe/stripe-php` v22+ — les moyens de paiement (Carte, Apple Pay, Google Pay, Bancontact, etc.) se pilotent directement depuis votre Dashboard Stripe.
* **Test rapide intégré** : Bouton de test à **1,00 €** dans l'administration (hors panier) pour vérifier la connexion avec Stripe avant l'ouverture au public.

## 📦 Installation

1. Placez le dossier `Magixstripe` dans le répertoire `plugins/` de votre CMS.
2. **Étape cruciale :** Ce plugin requiert le SDK officiel de Stripe. Ouvrez un terminal dans le dossier `plugins/Magixstripe` et exécutez la commande suivante :

   ```bash
   composer require stripe/stripe-php
   ```
3. Rendez-vous dans l'administration de Magix CMS (Menu *Extensions & Plugins*), repérez l'Addon **Magixstripe** et cliquez sur **Installer**.
4. Allez dans la configuration du plugin et renseignez vos clés API (section **Mode Test** et/ou **Production (Live)**).

## ⚙️ Configuration (Live / Test & Liaison Magixcartpay)

Dans l'administration de **Magixstripe**, deux options vous permettent de tester sans aucun risque pour vos clients :

| Option | Rôle |
| :--- | :--- |
| **Mode actif (`test` / `live`)** | Sélectionne le jeu de clés utilisé (`pk_test_`/`sk_test_`/`whsec_` ou `pk_live_`/`sk_live_`/`whsec_`). |
| **Activer la liaison avec Magixcartpay** | Modifie l'entrée `('Magixstripe', 'magixcartpay')` dans `mc_plugins_module`. Décochée (`0`), Stripe est totalement détaché du panier clients. |
| **Mode test réservé aux admins** | En mode **Test**, masque l'option Stripe aux visiteurs et bloque la création de session côté serveur (`HTTP 403`) si l'utilisateur n'est pas connecté à l'admin. |

> **Recommandation en local (MAMP) :** Renseignez uniquement les 3 champs de la section **Mode Test** et laissez les 3 champs **Production (Live)** vides afin d'éviter tout appel réel par erreur.

## 🎨 Utilisation et Intégration (Frontend)

### 1. Avec Magixcartpay (Automatique)

Vous n'avez **rien à coder**. Une fois l'option **Activer la liaison avec Magixcartpay** cochée, le choix « Carte Bancaire (Sécurisé par Stripe) » apparaît automatiquement dans le tunnel de commande. L'instruction de paiement est également ajoutée à l'e-mail de confirmation client.

### 2. Mode "Paiement Impulsif" (Autonome, sécurisé par HMAC)

Pour vendre un e-book, encaisser un acompte ou recevoir un paiement direct sans passer par `Magixcartpay`, utilisez le helper Smarty `{stripe_direct_signature}` afin de signer le montant et le libellé côté serveur (obligatoire pour éviter toute falsification du prix) :

```smarty
{stripe_direct_signature amount="15.00" name="Guide PDF Exclusif" assign="stripe_sig"}
<form action="/{$current_lang.iso_lang|default:'fr'}/magixstripe?action=pay" method="post">
    <!-- Montant exact à encaisser (format numérique avec point) -->
    <input type="hidden" name="impulsive_amount" value="15.00">
    <!-- Nom du produit affiché sur Stripe Checkout -->
    <input type="hidden" name="impulsive_product_name" value="Guide PDF Exclusif">
    <!-- Signature HMAC SHA-256 générée côté serveur -->
    <input type="hidden" name="impulsive_sig" value="{$stripe_sig|escape}">

    <button type="submit" class="btn btn-success">Acheter ce PDF pour 15,00 €</button>
</form>
```

*Note : L'URL du plugin utilise une route en minuscule (`/fr/magixstripe`). Adaptez `/fr/` si nécessaire (ou utilisez `{$current_lang.iso_lang|default:'fr'}` comme ci-dessus).*

## 🔔 Configuration du Webhook

### En ligne (Dashboard Stripe)

Pour que les commandes soient marquées comme **Payées** automatiquement :

1. Allez sur [dashboard.stripe.com](https://dashboard.stripe.com) et sélectionnez le mode souhaité (**Test** ou **Live**).
2. Allez dans **Développeurs** > **Webhooks** > **Ajouter une destination**.
3. Renseignez l'URL fournie dans l'administration de Magixstripe :

   ```text
   https://votre-site.com/fr/magixstripe?action=webhook
   ```
4. Sélectionnez les **3 événements** suivants (catégorie *Checkout*) :
   * `checkout.session.completed` *(obligatoire — valide le paiement)*
   * `checkout.session.expired` *(recommandé — passe la transaction en `canceled`)*
   * `checkout.session.async_payment_failed` *(recommandé — passe la transaction en `failed`)*
5. Révélez la **Clé secrète de signature** (`whsec_...`) et collez-la dans le champ Webhook correspondant (**Test** ou **Live**) de l'admin Magixstripe.

### En local (macOS / MAMP avec Stripe CLI)

Stripe ne pouvant pas joindre directement un domaine local (`.test`), utilisez [Stripe CLI](https://docs.stripe.com/stripe-cli) pour relayer les webhooks :

1. Installez et connectez Stripe CLI (une seule fois) :

   ```bash
   brew install stripe/stripe-cli/stripe
   stripe login
   ```
2. Lancez l'écoute en entourant **toujours** l'URL de guillemets (requis sous Zsh) :

   ```bash
   stripe listen --events checkout.session.completed,checkout.session.expired,checkout.session.async_payment_failed --forward-to "http://votre-site.test/fr/magixstripe?action=webhook"
   ```
3. Copiez la clé `whsec_...` affichée dans le terminal et collez-la dans **Clé Secrète du Webhook Test** de l'admin Magixstripe. Laissez le terminal ouvert pendant vos tests.

*(Un guide détaillé pas-à-pas est également inclus dans `plugins/Magixstripe/STRIPE_SETUP_GUIDE.txt`.)*

## 📄 Licence

Ce projet est sous licence **GPLv3**. Voir le fichier [LICENSE](LICENSE) pour plus de détails. Copyright (C) 2008 - 2026 Gerits Aurelien (Magix CMS)