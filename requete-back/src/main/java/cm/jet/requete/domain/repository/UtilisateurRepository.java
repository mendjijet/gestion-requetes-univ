package cm.jet.requete.domain.repository;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */

import cm.jet.requete.domain.model.Utilisateur;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.data.repository.query.Param;

import java.util.List;
import java.util.Optional;

public interface UtilisateurRepository extends JpaRepository<Utilisateur, Long> {
    Optional<Utilisateur> findByEmail(String email);
    boolean existsByEmail(String email);
    @Query("""
                SELECT DISTINCT u FROM Utilisateur u
                JOIN u.roles r
                WHERE r.code = :code AND u.actif = true
            """)
    List<Utilisateur> findByRoleCode(@Param("code") String code);
}