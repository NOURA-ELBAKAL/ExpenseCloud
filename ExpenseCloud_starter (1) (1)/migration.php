<?php
require 'config/db.php';

$pdo->beginTransaction();
$pdo->exec("CREATE TABLE budgets_new (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    categorie_id INTEGER NOT NULL,
    montant_max REAL NOT NULL,
    mois INTEGER NULL,
    annee INTEGER NOT NULL,
    periode TEXT NOT NULL DEFAULT 'mensuel',
    FOREIGN KEY (categorie_id) REFERENCES categories(id)
)");
$pdo->exec("INSERT INTO budgets_new (id, categorie_id, montant_max, mois, annee)
            SELECT id, categorie_id, montant_max, mois, annee FROM budgets");
$pdo->exec("DROP TABLE budgets");
$pdo->exec("ALTER TABLE budgets_new RENAME TO budgets");
$pdo->commit();
echo "Migration OK\n";