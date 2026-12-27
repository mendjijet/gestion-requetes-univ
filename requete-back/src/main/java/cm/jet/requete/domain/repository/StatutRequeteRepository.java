package cm.jet.requete.domain.repository;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */

import cm.jet.requete.domain.model.StatutRequete;
import org.springframework.data.jpa.repository.JpaRepository;
import java.util.Optional;

public interface StatutRequeteRepository extends JpaRepository<StatutRequete, Long> {
    Optional<StatutRequete> findByCode(String code);
}