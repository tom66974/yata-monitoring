# Yata ! Monitoring

**Période du projet :** Du 16/11/2026 au 10/12/2023

## 📋 Description du projet

**Yata ! Monitoring** est un plugin WordPress conçu pour centraliser et simplifier la gestion de votre parc de sites web. Il permet de regrouper en un seul endroit les imports de sites, ainsi que le suivi des mises à jour du cœur de WordPress et des plugins pour chaque installation présente sur vos différents serveurs configurés.

---

## 🚀 Fonctionnement général

1. **Configuration des serveurs :** Rendez-vous dans l'onglet **« Config »** du plugin.
2. **Ajout d'un serveur :** Renseignez les deux informations requises pour chaque serveur à monitorer :
   * Le **lien du serveur**
   * La **clé API**
3. **Consultation :** Une fois les serveurs enregistrés, accédez à la page **« Liste des sites »** pour visualiser l'ensemble des sites hébergés sur tous vos serveurs configurés.

---

## ⚙️ Guide de configuration d'un serveur (Plesk)

Pour connecter un serveur Plesk au plugin, vous devez récupérer son URL et générer une clé API permettant d'accéder aux endpoints.

### 1. Récupérer le lien du serveur

Le lien du serveur correspond à l'URL de base de votre interface Plesk (port `8443` inclus).

* **Exemple :** `https://vigorous-hugle.92-222-102-44.plesk.page:8443` *(voir Annexe 1)*

### 2. Générer la clé API (via Bruno ou Postman)

Suivez les étapes ci-dessous à l'aide d'un client API comme **Bruno** ou **Postman** :

1. **Créer une requête :** Ouvrez votre logiciel et créez une nouvelle requête de type **`POST`**.
2. **Définir l'URL :** Renseignez l'URL de votre serveur suivie de l'endpoint de génération de clés :

   ```text
   https://<votre-serveur-plesk>:8443/api/v2/auth/keys
   ```

   *(Exemple : `https://vigorous-hugle.92-222-102-44.plesk.page:8443/api/v2/auth/keys`)*
3. **Configurer le Body *(Annexe 2)* :**
   * Sélectionnez le format **`JSON`**.
   * Ajoutez un objet JSON vide dans le corps de la requête :

     ```json
     {}
     ```
4. **Configurer les Headers *(Annexe 3)* :**
   * Ajoutez l'en-tête suivant :
     * **Name :** `Content-Type`
     * **Value :** `application/json`
5. **Configurer l'authentification (Auth) :**
   * Sélectionnez le type **`Basic Auth`**.
   * Renseignez vos identifiants de connexion Plesk (`username` / `admin` et votre mot de passe).
6. **Exécuter et récupérer la clé *(Annexe 4)* :**
   * Cliquez sur **`Send`**.
   * Si la requête réussit (statut `201 Created`), vous obtiendrez une réponse JSON contenant votre clé API :

     ```json
     {
       "key": "votre-cle-api-generee"
     }
     ```
   * Copiez cette clé et collez-la dans la page **« Config »** du plugin WordPress.

---

## 🖼️ Annexes

> *Note : Pensez à placer vos captures d'écran dans un dossier `assets/` ou `images/` de votre dépôt Git pour qu'elles s'affichent correctement ci-dessous.*

* **Annexe 1 :** Récupération de l'URL du serveur depuis la barre d'adresse Plesk (![Annexe 1](assets/annexe-1.png)).
* **Annexe 2 :** Configuration du `Body` au format JSON avec `{}` dans Bruno (![Annexe 2](assets/annexe-2.png)).
* **Annexe 3 :** Ajout du header `Content-Type: application/json` (![Annexe 3](assets/annexe-3.png)).
* **Annexe 4 :** Réponse `201 Created` contenant la clé API générée (![Annexe 4](assets/annexe-4.png)).
