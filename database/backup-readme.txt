Sauvegarde et restauration
==========================

Sauvegarde depuis l'administration
----------------------------------
Administration > Maintenance > « Télécharger la sauvegarde SQL ».
Le fichier généré contient la structure et les données, réimportable tel quel.
Il est également écrit dans storage/backups/ (si le dossier est accessible
en écriture).

Sauvegarde en ligne de commande (SSH o2switch)
----------------------------------------------
mysqldump --single-transaction --default-character-set=utf8mb4 \
  -u moncompte_kanban -p moncompte_kanban > sauvegarde-$(date +%F).sql

Restauration en ligne de commande
---------------------------------
mysql -u moncompte_kanban -p moncompte_kanban < sauvegarde-2026-11-20.sql

Restauration depuis l'administration
------------------------------------
Administration > Maintenance > « Restaurer une sauvegarde (.sql) ».
Attention : la restauration remplace les données existantes.

Restauration via phpMyAdmin (cPanel o2switch)
---------------------------------------------
1. cPanel > phpMyAdmin > sélectionner la base
2. Onglet « Importer » > choisir le fichier .sql > Exécuter

Fréquence conseillée
--------------------
cPanel > Sauvegardes (Backup Wizard) pour une sauvegarde automatique
hebdomadaire, complétée par un export manuel avant chaque mise à jour.
