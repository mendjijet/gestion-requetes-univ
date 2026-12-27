package cm.jet.requete.domain.repository;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import cm.jet.requete.domain.model.TypeDocument;
import java.util.List;
import java.util.Optional;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.data.jpa.repository.Query;
import org.springframework.data.repository.query.Param;

public interface TypeDocumentRepository extends JpaRepository<TypeDocument, Long> {

  Optional<TypeDocument> findByCode(String code);

  // 🔒 Garde-fou : le type est-il autorisé pour ce niveau ?
  @Query(
      """
        SELECT COUNT(td) > 0
        FROM TypeDocument td
        JOIN td.niveaux n
        WHERE td.id = :typeDocId AND n.id = :niveauId
    """)
  boolean existsByTypeDocumentIdAndNiveauId(
      @Param("typeDocId") Long typeDocId, @Param("niveauId") Long niveauId);

  // 🎯 Types autorisés pour un niveau donné (pour alimenter le dropdown côté front)
  @Query(
      """
        SELECT td FROM TypeDocument td
        JOIN td.niveaux n
        WHERE n.id = :niveauId AND td.actif = true
        ORDER BY td.libelle
    """)
  List<TypeDocument> findTypesAutorisesPourNiveau(@Param("niveauId") Long niveauId);
}
