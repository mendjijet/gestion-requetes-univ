package cm.jet.requete.domain.model;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import jakarta.persistence.*;
import lombok.*;

@Entity
@Table(name = "personnel")
@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
@Builder
public class Personnel {
  @Id
  @GeneratedValue(strategy = GenerationType.IDENTITY)
  private Long id;

  @OneToOne(fetch = FetchType.LAZY)
  @JoinColumn(name = "utilisateur_id", nullable = false, unique = true)
  private Utilisateur utilisateur;

  @Column(name = "matricule_pro", unique = true, length = 30)
  private String matriculePro;

  @Column(length = 100)
  private String fonction;

  @Column(length = 100)
  private String service; // SCOLARITE, CELLULE_INFORMATIQUE, ADMINISTRATION
}
