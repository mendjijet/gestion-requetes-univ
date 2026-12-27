package cm.jet.requete.domain.repository;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import cm.jet.requete.domain.model.Filiere;
import java.util.Optional;
import org.springframework.data.jpa.repository.JpaRepository;

public interface FiliereRepository extends JpaRepository<Filiere, Long> {
  Optional<Filiere> findByCode(String code);
}
