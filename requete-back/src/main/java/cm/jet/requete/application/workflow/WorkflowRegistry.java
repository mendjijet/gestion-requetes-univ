package cm.jet.requete.application.workflow;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import static cm.jet.requete.application.workflow.ActionRequete.*;

import java.util.EnumMap;
import java.util.Map;
import java.util.Set;
import org.springframework.stereotype.Component;

@Component
public class WorkflowRegistry {

  private final Map<ActionRequete, TransitionDefinition> transitions =
      new EnumMap<>(ActionRequete.class);

  public WorkflowRegistry() {

    transitions.put(
        VALIDER_SCOLARITE,
        TransitionDefinition.builder()
            .action(VALIDER_SCOLARITE)
            .statutsSources(Set.of("SOUMISE"))
            .statutCible("VALIDEE_SCOLARITE")
            .rolesRequis(Set.of("SCOLARITE"))
            .build());

    transitions.put(
        DEMANDER_DOCUMENTS,
        TransitionDefinition.builder()
            .action(DEMANDER_DOCUMENTS)
            .statutsSources(Set.of("SOUMISE"))
            .statutCible("EN_ATTENTE_DOCUMENTS")
            .rolesRequis(Set.of("SCOLARITE"))
            .exigeDescription(true)
            .build());

    transitions.put(
        REJETER_SCOLARITE,
        TransitionDefinition.builder()
            .action(REJETER_SCOLARITE)
            .statutsSources(Set.of("SOUMISE", "EN_ATTENTE_DOCUMENTS"))
            .statutCible("REJETEE_SCOLARITE")
            .rolesRequis(Set.of("SCOLARITE"))
            .libererQuota(true)
            .build());

    transitions.put(
        FOURNIR_DOCUMENTS,
        TransitionDefinition.builder()
            .action(FOURNIR_DOCUMENTS)
            .statutsSources(Set.of("EN_ATTENTE_DOCUMENTS"))
            .statutCible("SOUMISE")
            .rolesRequis(Set.of("ETUDIANT"))
            .build());

    transitions.put(
        TRANSMETTRE_INFORMATIQUE,
        TransitionDefinition.builder()
            .action(TRANSMETTRE_INFORMATIQUE)
            .statutsSources(Set.of("VALIDEE_SCOLARITE"))
            .statutCible("TRANSMISE_INFORMATIQUE")
            .rolesRequis(Set.of("SCOLARITE"))
            .build());

    transitions.put(
        DEMARRER_TRAITEMENT_INFO,
        TransitionDefinition.builder()
            .action(DEMARRER_TRAITEMENT_INFO)
            .statutsSources(Set.of("TRANSMISE_INFORMATIQUE"))
            .statutCible("EN_TRAITEMENT_INFORMATIQUE")
            .rolesRequis(Set.of("CELLULE_INFO"))
            .build());

    transitions.put(
        TERMINER_TRAITEMENT_INFO,
        TransitionDefinition.builder()
            .action(TERMINER_TRAITEMENT_INFO)
            .statutsSources(Set.of("EN_TRAITEMENT_INFORMATIQUE"))
            .statutCible("TRAITEE_INFORMATIQUE")
            .rolesRequis(Set.of("CELLULE_INFO"))
            .build());

    transitions.put(
        MARQUER_PRETE,
        TransitionDefinition.builder()
            .action(MARQUER_PRETE)
            .statutsSources(Set.of("TRAITEE_INFORMATIQUE"))
            .statutCible("PRETE")
            .rolesRequis(Set.of("SCOLARITE"))
            .build());

    transitions.put(
        CONFIRMER_RETRAIT,
        TransitionDefinition.builder()
            .action(CONFIRMER_RETRAIT)
            .statutsSources(Set.of("PRETE"))
            .statutCible("RETIREE")
            .rolesRequis(Set.of("SCOLARITE"))
            .build());

    transitions.put(
        ANNULER,
        TransitionDefinition.builder()
            .action(ANNULER)
            .statutsSources(Set.of("SOUMISE", "EN_ATTENTE_DOCUMENTS", "VALIDEE_SCOLARITE"))
            .statutCible("ANNULEE")
            .rolesRequis(Set.of("ETUDIANT", "SCOLARITE"))
            .libererQuota(true)
            .build());
  }

  public TransitionDefinition get(ActionRequete action) {
    TransitionDefinition def = transitions.get(action);
    if (def == null) {
      throw new IllegalStateException("Transition non définie pour l'action : " + action);
    }
    return def;
  }
}
