package cm.jet.requete.domain.repository;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import cm.jet.requete.domain.model.DemandeDocumentAdditionnel;
import java.util.List;
import org.springframework.data.jpa.repository.JpaRepository;

public interface DemandeDocumentAdditionnelRepository
    extends JpaRepository<DemandeDocumentAdditionnel, Long> {
  List<DemandeDocumentAdditionnel> findByRequeteId(Long requeteId);

  List<DemandeDocumentAdditionnel> findByRequeteIdAndStatut(Long requeteId, String statut);
}
