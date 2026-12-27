package cm.jet.requete.domain.repository;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import cm.jet.requete.domain.model.AnneeAcademique;
import java.util.List;
import java.util.Optional;
import org.springframework.data.jpa.repository.JpaRepository;

public interface AnneeAcademiqueRepository extends JpaRepository<AnneeAcademique, Long> {
  Optional<AnneeAcademique> findByLibelle(String libelle);

  List<AnneeAcademique> findAllByActiveTrueOrderByDateDebutDesc();
}
