package cm.jet.requete.application.dto.requete;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import java.time.LocalDateTime;
import java.util.List;
import lombok.*;

@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
@Builder
public class RequeteResponse {
  private Long id;
  private String reference;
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
  private LocalDateTime dateSoumission;
  private LocalDateTime dateDisponibilite;
  private String observationScolarite;
  private String observationInformatique;
  private List<String> documents;
  private Long etudiantId;
  private String matricule;
  private String etudiantNom;
  private String etudiantPrenom;
}
