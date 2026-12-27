package cm.jet.requete.application.dto.requete;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import java.time.LocalDate;
import java.time.LocalDateTime;
import java.util.List;
import lombok.*;

@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
@Builder
public class RequeteDetailResponse {
  private Long id;
  private String reference;

  private Long etudiantId;
  private String matricule;
  private String etudiantNom;
  private String etudiantPrenom;
  private String etudiantEmail;
  private String etudiantTelephone;
  private LocalDate etudiantDateNaissance;
  private String etudiantLieuNaissance;
  private String etudiantSexe;
  private String etudiantNin;

  private String typeDocumentCode;
  private String typeDocumentLibelle;

  private String statutCode;
  private String statutLibelle;
  private String statutCouleur;

  private String anneeAcademique;
  private String formation;
  private String filiere;
  private String niveau;
  private String semestre;

  private String motif;
  private String commentaireEtudiant;
  private String observationScolarite;
  private String observationInformatique;

  private LocalDateTime dateSoumission;
  private LocalDateTime dateValidationScolarite;
  private LocalDateTime dateTransmissionInformatique;
  private LocalDateTime dateTraitementInformatique;
  private LocalDateTime dateDisponibilite;
  private LocalDateTime dateRetrait;

  private List<DocumentInfo> documents;

  @Getter
  @Setter
  @NoArgsConstructor
  @AllArgsConstructor
  @Builder
  public static class DocumentInfo {
    private Long id;
    private String nomFichier;
    private String typeMime;
    private Long tailleOctets;
    private Boolean estAdditionnel;
    private LocalDateTime dateDepot;
  }
}
