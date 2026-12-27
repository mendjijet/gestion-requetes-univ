package cm.jet.requete.application.dto.requete;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import jakarta.validation.constraints.*;
import lombok.*;

@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
@Builder
public class RequeteCreateRequest {

  @NotNull private Long typeDocumentId;
  @NotNull private Long anneeAcademiqueId;
  @NotNull private Long formationId;
  @NotNull private Long filiereId;
  @NotNull private Long niveauId;
  private Long semestreId;

  private String motif;
  private String commentaireEtudiant;
}
