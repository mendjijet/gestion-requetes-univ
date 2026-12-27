package cm.jet.requete.domain.model;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import jakarta.persistence.*;
import java.time.LocalDateTime;
import lombok.*;

@Entity
@Table(name = "historique_requete")
@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
@Builder
public class HistoriqueRequete {
  @Id
  @GeneratedValue(strategy = GenerationType.IDENTITY)
  private Long id;

  @ManyToOne(fetch = FetchType.LAZY)
  @JoinColumn(name = "requete_id", nullable = false)
  private Requete requete;

  @ManyToOne(fetch = FetchType.LAZY)
  @JoinColumn(name = "ancien_statut_id")
  private StatutRequete ancienStatut;

  @ManyToOne(fetch = FetchType.LAZY)
  @JoinColumn(name = "nouveau_statut_id", nullable = false)
  private StatutRequete nouveauStatut;

  @Column(columnDefinition = "TEXT")
  private String commentaire;

  @ManyToOne(fetch = FetchType.LAZY)
  @JoinColumn(name = "utilisateur_id", nullable = false)
  private Utilisateur utilisateur;

  @Column(name = "date_changement", nullable = false, updatable = false)
  private LocalDateTime dateChangement;

  @PrePersist
  void onCreate() {
    if (dateChangement == null) dateChangement = LocalDateTime.now();
  }
}
