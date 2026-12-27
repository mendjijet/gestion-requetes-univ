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
@Table(name = "statut_requete")
@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
@Builder
public class StatutRequete {
  @Id
  @GeneratedValue(strategy = GenerationType.IDENTITY)
  private Long id;

  @Column(nullable = false, unique = true, length = 50)
  private String code;

  @Column(nullable = false, length = 150)
  private String libelle;

  @Column(nullable = false)
  private Integer ordre;

  @Column(length = 20)
  private String couleur;

  @Column(name = "est_final", nullable = false)
  private Boolean estFinal = false;
}
