package cm.jet.requete.domain.model;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import jakarta.persistence.*;
import java.util.HashSet;
import java.util.Set;
import lombok.*;

@Entity
@Table(name = "type_document")
@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
@Builder
public class TypeDocument {
  @Id
  @GeneratedValue(strategy = GenerationType.IDENTITY)
  private Long id;

  @Column(nullable = false, unique = true, length = 50)
  private String code; // RELEVE_NOTES, CERTIFICAT_SCOLARITE, DIPLOME

  @Column(nullable = false, length = 150)
  private String libelle;

  @Column(columnDefinition = "TEXT")
  private String description;

  @Column(name = "delai_traitement_jours")
  private Integer delaiTraitementJours;

  @Column(name = "besoin_semestre", nullable = false)
  private Boolean besoinSemestre = false;

  @Column(nullable = false)
  private Boolean actif = true;

  // 🔗 Table de correspondance type_document_niveau (pas d'entité dédiée)
  @ManyToMany(fetch = FetchType.LAZY)
  @JoinTable(
      name = "type_document_niveau",
      joinColumns = @JoinColumn(name = "type_document_id"),
      inverseJoinColumns = @JoinColumn(name = "niveau_id"))
  private Set<Niveau> niveaux = new HashSet<>();
}
