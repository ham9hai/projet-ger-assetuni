# LabReserve — Système de réservation et de prêt de matériel de laboratoire

Projet universitaire (mini-projet Sécurité des Applications Web — USTHB, 2026–2027).

> **État actuel du dépôt :** seule la **Phase 1 (application monolithique PHP / MySQL)** est présente dans ce dépôt. La **Phase 3 (services REST distribués + JWT)**, la copie volontairement vulnérable (`security/vulnerable-lab/`), les scripts de sauvegarde/restauration et la configuration de déploiement Apache/Nginx + HTTPS sont encore **`[NON IMPLÉMENTÉ]`**.

---

## 1. Problématique et objectif

Les laboratoires universitaires prêtent du matériel partagé (kits Arduino, oscilloscopes, Raspberry Pi, routeurs). La gestion manuelle sur papier ou par messages rend difficile le suivi de la disponibilité réelle, de l'emprunteur actuel, des retards et de l'état physique du matériel.

**LabReserve** centralise les demandes de réservation, les validations/refus, les retraits, les retours et le suivi de l'inventaire avec contrôle d'accès par rôle.

---

## 2. Équipe et répartition des tâches

| Membre | Nom complet | Rôle principal |
| --- | --- | --- |
| 1 | `[À COMPLÉTER]` | Chef d'équipe & intégration |
| 2 | `[À COMPLÉTER]` | Backend Module A (réservations et prêts) |
| 3 | `[À COMPLÉTER]` | Backend Module B (inventaire et disponibilité) |
| 4 | `[À COMPLÉTER]` | Frontend (HTML/CSS/JS) |
| 5 | `[À COMPLÉTER]` | Sécurité & QA |
| 6 | `[À COMPLÉTER]` | Architecture distribuée & déploiement |

*Dépôt Git : aucun dossier `.git` n'est présent dans cet espace de travail. `[À COMPLÉTER : lien du dépôt et historique des commits]`.*

---

## 3. Modules de l'application

Dans le code actuel (monolithe Phase 1), les deux modules sont séparés logiquement dans `includes/` :

- **Module A — Réservations et prêts** (`includes/reservations.php`, `public/index.php`, `public/manage.php`) :
  - Création de demandes (durée max : 7 jours, dates stockées en UTC).
  - Approbation, refus, annulation, retrait (`checkout`) et retour (`return`).
  - Gestion de la table `reservations` et de la table `loans`.
- **Module B — Équipements et inventaire** (`includes/equipment.php`, `public/catalogue.php`, `public/equipment.php`, `public/inventory.php`) :
  - Catalogue filtrable (recherche, catégorie, laboratoire, statut calculé).
  - Ajout / modification du matériel et ajout de laboratoires.
  - Vérification de disponibilité sur un intervalle de dates (source de vérité).

---

## 4. Profils utilisateurs et permissions

Toutes les vérifications d'autorisation sont effectuées côté serveur (`require_login()`, `require_role()`, vérifications de propriété dans `public/index.php` et `includes/reservations.php`).

| Action | Étudiant (`student`) | Gestionnaire (`manager`) | Administrateur (`admin`) |
| --- | :---: | :---: | :---: |
| Se connecter / se déconnecter | Oui | Oui | Oui |
| Parcourir le catalogue | Oui (hors `RETIRED`) | Oui | Oui |
| Voir le détail d'un équipement | Oui (`404` si `RETIRED`) | Oui | Oui |
| Créer une demande de réservation | Oui | Oui | Oui |
| Voir ses propres réservations | Oui | Oui | Oui |
| Annuler sa propre demande `PENDING` | Oui | Oui | Oui |
| Annuler une réservation `APPROVED` | Non | Oui | Oui |
| Voir toutes les demandes et l'historique | Non (`403`) | Oui | Oui |
| Approuver / refuser une demande | Non (`403`) | Oui | Oui |
| Enregistrer un retrait / un retour | Non (`403`) | Oui | Oui |
| Ajouter / modifier matériel et laboratoires | Non (`403`) | Oui | Oui |
| Créer / désactiver comptes, changer rôles | Non (`403`) | Non (`403`) | Oui |
| Consulter les événements de sécurité | Non (`403`) | Non (`403`) | Oui |

---

## 5. Modèle de données et relations

Le schéma SQL se trouve dans `database/monolith-schema.sql` (InnoDB, `utf8mb4_unicode_ci`, 6 tables) :

| Table | Rôle | Relations principales |
| --- | --- | --- |
| `users` | Comptes utilisateurs, hash de mot de passe, rôle, `is_active` | 1:N vers `reservations` (demandeur et `reviewed_by`), 1:N vers `loans` (`checked_out_by` et `returned_to`), 1:N optionnelle vers `security_events` |
| `laboratories` | Laboratoires physiques hébergeant le matériel | 1:N vers `equipment` |
| `equipment` | Équipements individuels (`asset_code` unique), statut opérationnel (`ACTIVE`, `MAINTENANCE`, `RETIRED`), état physique (`item_condition`: `GOOD`, `FAIR`, `DAMAGED`) | N:1 vers `laboratories`, 1:N vers `reservations` |
| `reservations` | Demandes de réservation (`PENDING`, `APPROVED`, `REJECTED`, `CANCELLED`, `CHECKED_OUT`, `RETURNED`, `OVERDUE`), dates UTC | N:1 vers `users` (demandeur), N:1 optionnelle vers `users` (`reviewed_by`), N:1 vers `equipment`, 1:0..1 vers `loans` |
| `loans` | Enregistrement physique du retrait et du retour | 1:1 unique vers `reservations`, N:1 vers `users` (`checked_out_by`), N:1 optionnelle vers `users` (`returned_to`) |
| `security_events` | Journal d'audit et limitation des tentatives de connexion | N:1 optionnelle vers `users` (`ON DELETE SET NULL`) |

**Choix important :** le statut opérationnel (`equipment.status`) est séparé de la disponibilité par dates (`AVAILABLE`, `RESERVED`, `BORROWED`), qui est calculée dynamiquement à partir de `reservations` via `equipment_display_status_sql()` / `equipment_display_status()`.

---

## 6. Architectures

### Architecture monolithique (implémentée — Phase 1)
Une seule application PHP sert les pages HTML, exécute la logique des Modules A et B et accède à une unique base MySQL `labreserve`.

```text
Navigateur ──► public/*.php ──► includes/app.php (PDO, session, CSRF, headers)
                             ├──► includes/reservations.php (Module A)
                             └──► includes/equipment.php (Module B)
                                        │
                                        ▼
                                 MySQL : labreserve
```

### Architecture distribuée (prévue — Phase 3 : `[NON IMPLÉMENTÉ]`)
Selon le guide du projet (`LabReserve_Complete_Implementation_Guide.pdf`, pp. 6–7), l'application doit être séparée en deux services REST indépendants sans base partagée :
- **Service A (Réservations et prêts)** : base dédiée (`users`, `reservations`, `loans`, `security_events`).
- **Service B (Équipements et inventaire)** : base dédiée (`laboratories`, `equipment`, future table `equipment_holds`, `security_events`).
- Communication par requêtes REST authentifiées avec **JWT** (signature, `exp`, `aud`, `iss`, rôles/scopes) et gestion d'indisponibilité (HTTP `503`, libération compensatoire).

---

## 7. Technologies utilisées

- **Backend :** PHP 8.1+ sans framework (testé en syntaxe avec PHP 8.3.33), extension `pdo_mysql`.
- **Base de données :** MySQL 8 (version locale vérifiée : 8.0.46) ou MariaDB, moteur InnoDB.
- **Frontend :** HTML5, CSS3 (`public/assets/style.css`, thème clair/sombre), JavaScript vanilla (`public/assets/theme.js`).
- **Serveur de développement :** serveur intégré PHP (`php -S`) ou Apache / XAMPP.

---

## 8. Sécurité : principaux risques et protections présentes

| Risque | Protection implémentée dans le code |
| --- | --- |
| Injection SQL | Requêtes préparées PDO (`PDO::ATTR_EMULATE_PREPARES => false`) via `q()` dans `includes/app.php` |
| XSS | Échappement systématique des sorties via `e()` (`htmlspecialchars` avec `ENT_QUOTES \| ENT_SUBSTITUTE`, UTF-8) + en-tête CSP |
| CSRF | Jeton `$_SESSION['csrf']` aléatoire (`random_bytes(32)`) vérifié par `hash_equals()` sur chaque `POST` |
| Contrôle d'accès / IDOR | `require_login()`, `require_role()`, vérification `user_id` sur `public/index.php` et `includes/reservations.php` |
| Mots de passe | `password_hash()` / `password_verify()` uniquement ; hash factice statique dans `public/login.php` pour limiter l'écart temporel |
| Force brute | Limitation dans `public/login.php` : 5 échecs par `(ip, email)` ou 20 échecs par `ip` en 15 min |
| Sessions | `session.use_strict_mode=1`, `HttpOnly`, `SameSite=Lax`, `Secure` en HTTPS, régénération d'ID au login, expiration 30 min inactivité / 8 h absolue |
| En-têtes HTTP | `Content-Security-Policy`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: same-origin`, `Cache-Control: no-store` |
| Erreurs | `display_errors=0`, journalisation serveur via `error_log()`, message générique à l'utilisateur |
| Concurrence | Transactions SQL avec verrouillage `SELECT ... FOR UPDATE` (toujours `equipment` puis `reservations`) |

*Détails complets dans [submission/security-notebook.md](submission/security-notebook.md).*

---

## 9. Installation et lancement (environnement propre)

### Prérequis
- PHP 8.1+ avec l'extension `pdo_mysql`.
- MySQL 8 ou MariaDB.

### Étapes
1. Créer la base et un utilisateur dédié dans MySQL :
   ```sql
   CREATE DATABASE labreserve CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'labreserve'@'localhost' IDENTIFIED BY 'change-me';
   GRANT SELECT, INSERT, UPDATE, DELETE, CREATE, INDEX, REFERENCES ON labreserve.* TO 'labreserve'@'localhost';
   FLUSH PRIVILEGES;
   ```
2. Importer le schéma :
   ```bash
   mysql -u labreserve -p labreserve < database/monolith-schema.sql
   ```
3. Créer le fichier de configuration locale (ignoré par Git via `.gitignore`) :
   ```bash
   cp config.example.php config.php
   ```
   Puis éditer `config.php` avec le vrai mot de passe MySQL (ne jamais commiter `config.php`).
4. Insérer les données fictives de démonstration :
   ```bash
   php database/seed.php
   ```
5. Lancer l'application monolithique :
   ```bash
   php -S localhost:8000 -t public
   ```
   Ouvrir ensuite `http://localhost:8000`.
   Avec Apache/XAMPP, faire pointer le `DocumentRoot` **uniquement** vers le dossier `public/`.
6. *Moindre privilège après installation :* réduire le compte SQL de l'application à `SELECT, INSERT, UPDATE, DELETE`.

### Lancer l'architecture distribuée (Phase 3)
`[NON IMPLÉMENTÉ]` — aucun service REST séparé n'existe encore dans ce dépôt.

---

## 10. Comptes de test fictifs

Créés par `database/seed.php` (mot de passe commun de démonstration : `Demo#Pass2026`, **données fictives uniquement**) :

| Email | Nom | Rôle |
| --- | --- | --- |
| `amina@demo.test` | Amina Student | `student` |
| `yacine@demo.test` | Yacine Student | `student` |
| `meriem@demo.test` | Meriem Manager | `manager` |
| `adel@demo.test` | Adel Admin | `admin` |

---

## 11. Règles métier retenues

- Durée maximale d'un prêt : **7 jours**.
- Dates stockées en **UTC**, affichées en **`Africa/Algiers`**.
- Seules les réservations `APPROVED`, `CHECKED_OUT` et `OVERDUE` bloquent des dates.
- Un équipement actuellement emprunté (`BORROWED`) n'accepte pas de nouvelles demandes.
- Les étudiants peuvent annuler uniquement leurs demandes `PENDING` ; le staff peut aussi annuler une réservation `APPROVED`.
- Le retrait est autorisé à partir de 15 minutes avant `start_at` jusqu'à `end_at`.
- Un retour déclaré `DAMAGED` passe automatiquement l'équipement à `status='MAINTENANCE'` et `item_condition='DAMAGED'`.
- Le statut `OVERDUE` est mis à jour lors du chargement d'une page (`includes/app.php:76`).

---

## 12. Tests

Aucun test automatisé n'est présent dans le dépôt (`[NON IMPLÉMENTÉ]`).

### Vérifications effectuées lors de l'audit
- Syntaxe PHP vérifiée avec `php -l` sur les 14 fichiers `.php` (aucune erreur).

### Tests manuels à exécuter `[À TESTER]`
- Import propre de `database/monolith-schema.sql` et exécution de `php database/seed.php`.
- Parcours complet : demande étudiante → approbation manager → retrait → retour (`GOOD` puis `DAMAGED`).
- Refus d'une demande qui chevauche une réservation `APPROVED` / `CHECKED_OUT`.
- Accès d'un étudiant à `manage.php`, `inventory.php` et `users.php` (`403`).
- Tentative d'annulation d'une réservation d'un autre étudiant (`404`/`403`).
- 6 mauvais mots de passe consécutifs (blocage temporaire).
- Requête `POST` sans jeton CSRF ou avec jeton invalide (`403`).

---

## 13. Sauvegarde et restauration

Aucun script automatisé n'est présent et aucune restauration n'a encore été testée (`[À TESTER]`).

Commandes de base avec MySQL :
```bash
# Sauvegarde logique (à stocker hors de la racine web)
mysqldump -u labreserve -p --single-transaction --routines --triggers labreserve > backup_labreserve.sql

# Restauration dans une base de test
mysql -u labreserve -p -e "CREATE DATABASE labreserve_restore CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u labreserve -p labreserve_restore < backup_labreserve.sql
```

---

## 14. Documentation de soumission

- [submission/rapport.md](submission/rapport.md) — Rapport technique (format ≤ 8 pages).
- [submission/security-notebook.md](submission/security-notebook.md) — Carnet de sécurité.
- [submission/development-log.md](submission/development-log.md) — Journal de développement.
- [submission/demo-plan.md](submission/demo-plan.md) — Plan de vidéo (≤ 5 min) et checklist de soutenance.
