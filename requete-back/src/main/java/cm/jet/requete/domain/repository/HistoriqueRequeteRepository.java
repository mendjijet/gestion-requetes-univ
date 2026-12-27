package cm.jet.requete.domain.repository;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import cm.jet.requete.domain.model.HistoriqueRequete;
import java.util.List;
import org.springframework.data.jpa.repository.JpaRepository;

public interface HistoriqueRequeteRepository extends JpaRepository<HistoriqueRequete, Long> {
  List<HistoriqueRequete> findByRequeteIdOrderByDateChangementAsc(Long requeteId);
}
