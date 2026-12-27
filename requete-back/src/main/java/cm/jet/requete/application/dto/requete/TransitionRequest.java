package cm.jet.requete.application.dto.requete;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import cm.jet.requete.application.workflow.ActionRequete;
import jakarta.validation.constraints.NotNull;
import lombok.*;

@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
@Builder
public class TransitionRequest {

  @NotNull private ActionRequete action;

  /** Commentaire libre (observation scolarité, motif d'annulation, etc.). */
  private String commentaire;

  /** Description de la pièce demandée (obligatoire pour DEMANDER_DOCUMENTS). */
  private String description;
}
