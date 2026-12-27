package cm.jet.requete.application.dto.etudiant;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import java.time.LocalDate;

public record EtudiantRow(
    int lineNumber,
    String matricule,
    String nom,
    String prenom,
    String email,
    String telephone,
    LocalDate dateNaissance,
    String sexe) {}
