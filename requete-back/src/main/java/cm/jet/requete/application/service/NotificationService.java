package cm.jet.requete.application.service;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import cm.jet.requete.application.dto.notification.NotificationResponse;
import cm.jet.requete.domain.model.Notification;
import cm.jet.requete.domain.repository.NotificationRepository;
import cm.jet.requete.infrastructure.exception.ResourceNotFoundException;
import java.time.LocalDateTime;
import java.util.List;
import lombok.RequiredArgsConstructor;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

@Service
@RequiredArgsConstructor
public class NotificationService {

  private final NotificationRepository notifRepo;

  @Transactional(readOnly = true)
  public List<NotificationResponse> lister(Long utilisateurId, boolean nonLuesSeulement) {
    List<Notification> list =
        nonLuesSeulement
            ? notifRepo.findByUtilisateurIdAndLueFalseOrderByDateCreationDesc(utilisateurId)
            : notifRepo.findByUtilisateurIdOrderByDateCreationDesc(utilisateurId);
    return list.stream().map(this::toResponse).toList();
  }

  @Transactional(readOnly = true)
  public long compteurNonLues(Long utilisateurId) {
    return notifRepo.countByUtilisateurIdAndLueFalse(utilisateurId);
  }

  @Transactional
  public void marquerLue(Long notificationId, Long utilisateurId) {
    Notification n =
        notifRepo
            .findById(notificationId)
            .orElseThrow(() -> new ResourceNotFoundException("Notification introuvable"));
    if (!n.getUtilisateur().getId().equals(utilisateurId)) {
      throw new ResourceNotFoundException("Notification introuvable");
    }
    if (!Boolean.TRUE.equals(n.getLue())) {
      n.setLue(true);
      n.setDateLecture(LocalDateTime.now());
      notifRepo.save(n);
    }
  }

  @Transactional
  public void marquerToutesLues(Long utilisateurId) {
    List<Notification> nonLues =
        notifRepo.findByUtilisateurIdAndLueFalseOrderByDateCreationDesc(utilisateurId);
    LocalDateTime now = LocalDateTime.now();
    nonLues.forEach(
        n -> {
          n.setLue(true);
          n.setDateLecture(now);
        });
    notifRepo.saveAll(nonLues);
  }

  private NotificationResponse toResponse(Notification n) {
    return NotificationResponse.builder()
        .id(n.getId())
        .requeteId(n.getRequete() != null ? n.getRequete().getId() : null)
        .requeteReference(n.getRequete() != null ? n.getRequete().getReference() : null)
        .titre(n.getTitre())
        .message(n.getMessage())
        .lue(n.getLue())
        .dateCreation(n.getDateCreation())
        .dateLecture(n.getDateLecture())
        .build();
  }
}
