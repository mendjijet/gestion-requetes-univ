package cm.jet.requete.application.workflow;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import java.util.Set;
import lombok.Builder;
import lombok.Getter;

@Getter
@Builder
public class TransitionDefinition {
  private ActionRequete action;
  private Set<String> statutsSources; // codes de statut autorisés en entrée
  private String statutCible; // code de statut en sortie
  private Set<String> rolesRequis; // au moins un de ces rôles doit être porté par l'utilisateur
  private boolean libererQuota; // true => mettre quotaKey à null
  private boolean exigeDescription; // true => un texte libre est obligatoire (DEMANDER_DOCUMENTS)
}
