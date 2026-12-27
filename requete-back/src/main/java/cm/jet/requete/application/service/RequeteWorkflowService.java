package cm.jet.requete.application.service;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import cm.jet.requete.application.dto.requete.RequeteResponse;
import cm.jet.requete.application.dto.requete.TransitionRequest;
import cm.jet.requete.application.workflow.ActionRequete;
import cm.jet.requete.application.workflow.TransitionDefinition;
import cm.jet.requete.application.workflow.WorkflowRegistry;
import cm.jet.requete.domain.model.*;
import cm.jet.requete.domain.repository.*;
import cm.jet.requete.infrastructure.exception.BusinessException;
import cm.jet.requete.infrastructure.exception.ResourceNotFoundException;
import java.time.LocalDateTime;
import java.util.List;
import lombok.RequiredArgsConstructor;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

@Service
@RequiredArgsConstructor
public class RequeteWorkflowService {

  private final RequeteRepository requeteRepo;
  private final StatutRequeteRepository statutRepo;
  private final HistoriqueRequeteRepository histRepo;
  private final NotificationRepository notifRepo;
  private final DemandeDocumentAdditionnelRepository ddaRepo;
  private final UtilisateurRepository userRepo;
  private final WorkflowRegistry workflow;

  @Transactional
  public RequeteResponse executer(Long requeteId, Long utilisateurId, TransitionRequest req) {

    Requete requete =
        requeteRepo
            .findById(requeteId)
            .orElseThrow(() -> new ResourceNotFoundException("Requête introuvable : " + requeteId));

    Utilisateur acteur =
        userRepo
            .findById(utilisateurId)
            .orElseThrow(
                () -> new ResourceNotFoundException("Utilisateur introuvable : " + utilisateurId));

    TransitionDefinition def = workflow.get(req.getAction());

    // 1) Statut source autorisé ?
    String statutActuel = requete.getStatut().getCode();
    if (!def.getStatutsSources().contains(statutActuel)) {
      throw new BusinessException(
          String.format(
              "Action %s impossible depuis le statut %s.", def.getAction(), statutActuel));
    }

    // 2) Rôle autorisé ?
    if (!aRole(acteur, def.getRolesRequis())) {
      throw new BusinessException("Rôle insuffisant pour l'action " + def.getAction());
    }

    // 3) Description obligatoire ?
    if (def.isExigeDescription()
        && (req.getDescription() == null || req.getDescription().isBlank())) {
      throw new BusinessException("Une description est obligatoire pour " + def.getAction());
    }

    // 4) Effets de bord spécifiques à certaines actions
    if (def.getAction() == ActionRequete.DEMANDER_DOCUMENTS) {
      creerDemandeDocumentAdditionnel(requete, acteur, req.getDescription());
    }
    if (def.getAction() == ActionRequete.FOURNIR_DOCUMENTS) {
      marquerDemandesFournies(requete);
    }

    // 5) Changement de statut + journalisation
    StatutRequete statutCible =
        statutRepo
            .findByCode(def.getStatutCible())
            .orElseThrow(
                () ->
                    new IllegalStateException(
                        "Statut cible introuvable : " + def.getStatutCible()));

    journaliser(requete, requete.getStatut(), statutCible, acteur, req.getCommentaire());
    requete.setStatut(statutCible);

    // 6) Mise à jour des dates selon le statut cible
    majDateSelonStatut(requete, def.getStatutCible(), acteur);

    // 7) Libération du quota si nécessaire
    if (def.isLibererQuota()) {
      requete.setQuotaKey(null);
    }

    // 8) Observations (facultatif mais utile pour le front)
    if (req.getCommentaire() != null && !req.getCommentaire().isBlank()) {
      if ("SCOLARITE".equalsIgnoreCase(def.getRolesRequis().iterator().next())
          && def.getAction() != ActionRequete.REJETER_SCOLARITE) {
        requete.setObservationScolarite(req.getCommentaire());
      }
      if ("CELLULE_INFO".equals(def.getRolesRequis().iterator().next())) {
        requete.setObservationInformatique(req.getCommentaire());
      }
    }

    requete = requeteRepo.save(requete);

    // 9) Notifications
    envoyerNotifications(requete, acteur, def);

    return toResponse(requete);
  }

  // ------------------------------------------------------------------
  // Helpers
  // ------------------------------------------------------------------

  private boolean aRole(Utilisateur u, java.util.Set<String> codesRequis) {
    return u.getRoles().stream().anyMatch(r -> codesRequis.contains(r.getCode()));
  }

  private void journaliser(
      Requete requete,
      StatutRequete ancien,
      StatutRequete nouveau,
      Utilisateur acteur,
      String commentaire) {
    HistoriqueRequete h =
        HistoriqueRequete.builder()
            .requete(requete)
            .ancienStatut(ancien)
            .nouveauStatut(nouveau)
            .commentaire(commentaire)
            .utilisateur(acteur)
            .build();
    histRepo.save(h);
  }

  private void majDateSelonStatut(Requete r, String statutCode, Utilisateur acteur) {
    LocalDateTime now = LocalDateTime.now();
    switch (statutCode) {
      case "VALIDEE_SCOLARITE" -> r.setDateValidationScolarite(now);
      case "TRANSMISE_INFORMATIQUE" -> r.setDateTransmissionInformatique(now);
      case "TRAITEE_INFORMATIQUE" -> r.setDateTraitementInformatique(now);
      case "PRETE" -> r.setDateDisponibilite(now);
      case "RETIREE" -> {
        r.setDateRetrait(now);
        r.setRetraitPar(acteur);
      }
      default -> {
        /* rien à dater */
      }
    }
  }

  private void creerDemandeDocumentAdditionnel(
      Requete requete, Utilisateur acteur, String description) {
    DemandeDocumentAdditionnel d =
        DemandeDocumentAdditionnel.builder()
            .requete(requete)
            .description(description)
            .statut("EN_ATTENTE")
            .demandePar(acteur)
            .build();
    ddaRepo.save(d);
  }

  private void marquerDemandesFournies(Requete requete) {
    List<DemandeDocumentAdditionnel> enAttente =
        ddaRepo.findByRequeteIdAndStatut(requete.getId(), "EN_ATTENTE");
    LocalDateTime now = LocalDateTime.now();
    for (DemandeDocumentAdditionnel d : enAttente) {
      d.setStatut("FOURNI");
      d.setDateFourniture(now);
    }
    ddaRepo.saveAll(enAttente);
  }

  private void envoyerNotifications(Requete requete, Utilisateur acteur, TransitionDefinition def) {
    String titre = "Mise à jour de votre requête " + requete.getReference();
    String message = construireMessage(def);

    switch (def.getAction()) {
      case VALIDER_SCOLARITE,
          DEMANDER_DOCUMENTS,
          REJETER_SCOLARITE,
          MARQUER_PRETE,
          CONFIRMER_RETRAIT -> {
        notifier(requete.getEtudiant().getUtilisateur(), requete, titre, message);
      }
      case FOURNIR_DOCUMENTS -> {
        // prévenir la scolarité
        notifierParRole(
            "SCOLARITE",
            requete,
            "Documents fournis",
            "L'étudiant "
                + requete.getEtudiant().getMatricule()
                + " a déposé les documents complémentaires pour "
                + requete.getReference());
      }
      case TRANSMETTRE_INFORMATIQUE -> {
        notifierParRole(
            "CELLULE_INFO",
            requete,
            "Nouvelle requête à traiter",
            "La requête " + requete.getReference() + " attend une production.");
      }
      case TERMINER_TRAITEMENT_INFO -> {
        notifierParRole(
            "SCOLARITE",
            requete,
            "Document prêt à être remis",
            "La cellule informatique a terminé le traitement de " + requete.getReference());
      }
      case ANNULER -> {
        // notifier l'autre partie
        if ("ETUDIANT".equals(roleLePlusFort(acteur))) {
          notifierParRole(
              "SCOLARITE",
              requete,
              "Requête annulée",
              "L'étudiant a annulé sa requête " + requete.getReference());
        } else {
          notifier(
              requete.getEtudiant().getUtilisateur(),
              requete,
              titre,
              "Votre requête a été annulée par la scolarité.");
        }
      }
      default -> {
        /* DEMARRER_TRAITEMENT_INFO : pas de notif */
      }
    }
  }

  private String construireMessage(TransitionDefinition def) {
    return switch (def.getAction()) {
      case VALIDER_SCOLARITE -> "Votre demande a été validée par la scolarité.";
      case DEMANDER_DOCUMENTS -> "Des documents complémentaires sont requis pour poursuivre.";
      case REJETER_SCOLARITE -> "Votre demande a été rejetée par la scolarité.";
      case FOURNIR_DOCUMENTS -> "Vos documents ont bien été enregistrés.";
      case TRANSMETTRE_INFORMATIQUE -> "Votre demande a été transmise à la cellule informatique.";
      case TERMINER_TRAITEMENT_INFO ->
          "Le traitement est terminé, votre document sera bientôt disponible.";
      case MARQUER_PRETE -> "Votre document est prêt. Vous pouvez venir le retirer à la scolarité.";
      case CONFIRMER_RETRAIT -> "Document retiré. Merci !";
      case ANNULER -> "La demande a été annulée.";
      default -> "Statut de la requête mis à jour.";
    };
  }

  private String roleLePlusFort(Utilisateur u) {
    return u.getRoles().stream()
        .map(Role::getCode)
        .filter(c -> c.equals("SCOLARITE") || c.equals("ETUDIANT"))
        .findFirst()
        .orElse("");
  }

  private void notifier(Utilisateur destinataire, Requete requete, String titre, String message) {
    Notification n =
        Notification.builder()
            .utilisateur(destinataire)
            .requete(requete)
            .titre(titre)
            .message(message)
            .lue(false)
            .build();
    notifRepo.save(n);
  }

  private void notifierParRole(String roleCode, Requete requete, String titre, String message) {
    List<Utilisateur> destinataires = userRepo.findByRoleCode(roleCode);
    for (Utilisateur u : destinataires) {
      notifier(u, requete, titre, message);
    }
  }

  private RequeteResponse toResponse(Requete r) {
    return RequeteResponse.builder()
        .id(r.getId())
        .reference(r.getReference())
        .typeDocumentCode(r.getTypeDocument().getCode())
        .typeDocumentLibelle(r.getTypeDocument().getLibelle())
        .statutCode(r.getStatut().getCode())
        .statutLibelle(r.getStatut().getLibelle())
        .statutCouleur(r.getStatut().getCouleur())
        .dateSoumission(r.getDateSoumission())
        .dateDisponibilite(r.getDateDisponibilite())
        .observationScolarite(r.getObservationScolarite())
        .observationInformatique(r.getObservationInformatique())
        .build();
  }
}
