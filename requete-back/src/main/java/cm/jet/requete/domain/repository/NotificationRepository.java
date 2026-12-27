package cm.jet.requete.domain.repository;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import cm.jet.requete.domain.model.Notification;
import java.util.List;
import org.springframework.data.jpa.repository.JpaRepository;

public interface NotificationRepository extends JpaRepository<Notification, Long> {
  List<Notification> findByUtilisateurIdAndLueFalseOrderByDateCreationDesc(Long utilisateurId);

  List<Notification> findByUtilisateurIdOrderByDateCreationDesc(Long utilisateurId);

  long countByUtilisateurIdAndLueFalse(Long utilisateurId);
}
