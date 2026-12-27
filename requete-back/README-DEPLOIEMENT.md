# Application de gestion des requêtes — UD/ENSPD

## Prérequis serveur
- Windows 10+ / Windows Server 2019+
- JDK 21 (E:\tools\jdk-21.0.2)
- MySQL 8.0+ (port 3306)
- XAMPP avec Apache 2.4+ (port 80)

## Démarrage
1. Démarrer Apache depuis XAMPP Control Panel (MySQL XAMPP laissé arrêté)
2. Lancer `E:\deploy\backend\start-backend.bat`
3. Ouvrir http://requete.local

## Comptes par défaut
- Scolarité : scolarite@univ-douala.cm / agent123
- Cellule info : info@univ-douala.cm / agent123
- Admin : admin@univ-douala.cm / agent123
- Étudiant exemple : TEST001 (changement mdp obligatoire au 1er login)

## Sauvegarde
Backup MySQL quotidien à 23h00 → `E:\deploy\backups\`

## Logs
- Backend : `E:\deploy\backend\logs\requete-backend.log`
- Apache : `C:\xampp\apache\logs\requete_error.log`