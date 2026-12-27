# Gestion des Requêtes — Université de Douala (ENSPD)

Application web de gestion des demandes de documents académiques
(relevés de notes, certificats de scolarité, diplômes) pour les étudiants de l'ENSPD.

## 🏗️ Architecture

- **Backend** : Spring Boot 4.2.1 (Java 21) + MySQL 8 + JWT
- **Frontend** : PHP 8.x + vanilla JS + Bootstrap 5 (thème bleu ciel)
- **Déploiement** : Apache (XAMPP) + JAR Java

## 👥 Rôles

| Rôle | Accès |
|---|---|
| **Étudiant** | Déposer des requêtes, suivre leur traitement, télécharger les documents |
| **Scolarité** | Valider les requêtes, transmettre à la cellule info, marquer prêtes |
| **Cellule informatique** | Traiter les requêtes, générer les documents |
| **Admin** | Import CSV des étudiants, gestion complète |

## 🔄 Workflow

SOUMISE → VALIDEE_SCOLARITE → TRANSMISE_INFORMATIQUE → EN_TRAITEMENT_INFORMATIQUE → TRAITEE_INFORMATIQUE → PRETE → RETIREE

## 📦 Installation

### Prérequis
- JDK 21+
- MySQL 8.0+
- PHP 8.1+ / XAMPP

### Backend
```bash
cd backend
cp src/main/resources/application.yml.example src/main/resources/application.yml
# Remplir DB_USERNAME, DB_PASSWORD, JWT_SECRET
mvn clean package -DskipTests
java -jar target/requete-0.0.1-SNAPSHOT.jar