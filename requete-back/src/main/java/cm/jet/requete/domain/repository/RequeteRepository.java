package cm.jet.requete.domain.repository;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */


import cm.jet.requete.domain.model.Requete;
import java.time.LocalDateTime;
import java.util.List;
import java.util.Optional;
import org.springframework.data.domain.Page;
import org.springframework.data.domain.Pageable;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.data.repository.query.Param;

public interface RequeteRepository extends JpaRepository<Requete, Long> {

    Optional<Requete> findByReference(String reference);

    boolean existsByQuotaKey(String quotaKey);

    List<Requete> findByEtudiantIdOrderByDateSoumissionDesc(Long etudiantId);

    List<Requete> findByStatutCodeOrderByDateSoumissionDesc(String statutCode);

    @Query("""
        SELECT r FROM Requete r
        WHERE (:statutCode IS NULL OR r.statut.code = :statutCode)
          AND (:formationId IS NULL OR r.formation.id = :formationId)
          AND (:filiereId IS NULL OR r.filiere.id = :filiereId)
          AND (:niveauId IS NULL OR r.niveau.id = :niveauId)
          AND (:anneeId IS NULL OR r.anneeAcademique.id = :anneeId)
          AND (:typeDocId IS NULL OR r.typeDocument.id = :typeDocId)
          AND (:du IS NULL OR r.dateSoumission >= :du)
          AND (:au IS NULL OR r.dateSoumission <= :au)
        ORDER BY r.dateSoumission DESC
    """)
    Page<Requete> rechercher(
            @Param("statutCode") String statutCode,
            @Param("formationId") Long formationId,
            @Param("filiereId") Long filiereId,
            @Param("niveauId") Long niveauId,
            @Param("anneeId") Long anneeId,
            @Param("typeDocId") Long typeDocId,
            @Param("du") LocalDateTime du,
            @Param("au") LocalDateTime au,
            Pageable pageable
    );

    @Query("""
        SELECT r.statut.code, COUNT(r)
        FROM Requete r
        GROUP BY r.statut.code
    """)
    List<Object[]> countByStatut();

    @Query(value = """
        SELECT td.libelle,
               AVG(TIMESTAMPDIFF(HOUR, r.date_soumission, r.date_disponibilite))
        FROM requete r
        JOIN type_document td ON td.id = r.type_document_id
        WHERE r.date_disponibilite IS NOT NULL
        GROUP BY td.id, td.libelle
        ORDER BY td.libelle
        """, nativeQuery = true)
    List<Object[]> avgDelayByTypeDocument();
}