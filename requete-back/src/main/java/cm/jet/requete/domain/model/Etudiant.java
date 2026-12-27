package cm.jet.requete.domain.model;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import cm.jet.requete.domain.model.Utilisateur;
import jakarta.persistence.*;
import java.time.LocalDate;
import lombok.*;

@Entity
@Table(name = "etudiant")
@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
@Builder
public class Etudiant {

  @Id
  @GeneratedValue(strategy = GenerationType.IDENTITY)
  private Long id;

  @OneToOne(fetch = FetchType.LAZY)
  @JoinColumn(name = "utilisateur_id", nullable = false, unique = true)
  private Utilisateur utilisateur;

  @Column(nullable = false, unique = true, length = 30)
  private String matricule;

  @Column(name = "date_naissance")
  private LocalDate dateNaissance;

  @Column(name = "lieu_naissance", length = 100)
  private String lieuNaissance;

  @Column(length = 1)
  private String sexe; // "M" ou "F"

  @Column(length = 50)
  private String nin;
}
