# ExpenseCloud

Application web de gestion des dépenses d'une entreprise.

## Technologies
- Frontend : HTML5, CSS3, Bootstrap 5, JavaScript
- Backend : PHP (PDO), SQLite
- Environnement : serveur intégré PHP (local), Microsoft Azure (cloud)

## Lancer le projet (sans XAMPP)
1. Installer PHP 8+ avec les extensions `pdo_sqlite` et `sqlite3` activées.
2. Cloner le dépôt puis, depuis le dossier du projet :
   ```
   php -S localhost:8000
   ```
3. Ouvrir http://localhost:8000/

La base `expensecloud.sqlite` est à la racine du projet.

## Règles de travail
- Ne jamais pousser directement sur `main` : une branche par fonctionnalité (`feature/nom`)
- `git pull` avant de commencer à travailler
- Ne jamais committer d'informations sensibles

## Équipe
- EL BAKAL Noura
- GUENNAOUI Oumayma
- CHRIGUI Mariam