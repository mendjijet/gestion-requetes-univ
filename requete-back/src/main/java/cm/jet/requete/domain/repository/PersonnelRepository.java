package cm.jet.requete.domain.repository;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import cm.jet.requete.domain.model.Personnel;
import java.util.Optional;
import org.springframework.data.jpa.repository.JpaRepository;

public interface PersonnelRepository extends JpaRepository<Personnel, Long> {
  Optional<Personnel> findByUtilisateurId(Long utilisateurId);
}
