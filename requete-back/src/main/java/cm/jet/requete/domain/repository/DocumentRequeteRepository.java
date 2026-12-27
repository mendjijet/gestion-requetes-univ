package cm.jet.requete.domain.repository;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import cm.jet.requete.domain.model.DocumentRequete;
import java.util.List;
import org.springframework.data.jpa.repository.JpaRepository;

public interface DocumentRequeteRepository extends JpaRepository<DocumentRequete, Long> {
  List<DocumentRequete> findByRequeteId(Long requeteId);
}
