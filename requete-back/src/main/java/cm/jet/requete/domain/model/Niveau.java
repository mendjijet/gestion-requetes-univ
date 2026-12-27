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
@Table(name = "niveau")
@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
@Builder
public class Niveau {
  @Id
  @GeneratedValue(strategy = GenerationType.IDENTITY)
  private Long id;

  @Column(nullable = false, unique = true, length = 20)
  private String code; // L1..M2..D3

  @Column(nullable = false, length = 100)
  private String libelle;

  @Column(nullable = false)
  private Integer ordre;

  @Column(nullable = false)
  private Boolean actif = true;
}
