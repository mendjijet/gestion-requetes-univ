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
@Table(name = "demande_document_additionnel")
@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
@Builder
public class DemandeDocumentAdditionnel {
  @Id
  @GeneratedValue(strategy = GenerationType.IDENTITY)
  private Long id;

  @ManyToOne(fetch = FetchType.LAZY)
  @JoinColumn(name = "requete_id", nullable = false)
  private Requete requete;

  @Column(nullable = false, length = 500)
  private String description;

  @Column(nullable = false, length = 20)
  private String statut = "EN_ATTENTE"; // EN_ATTENTE, FOURNI, ANNULE

  @Column(name = "date_demande", nullable = false, updatable = false)
  private LocalDateTime dateDemande;

  @ManyToOne(fetch = FetchType.LAZY)
  @JoinColumn(name = "demande_par", nullable = false)
  private Utilisateur demandePar;

  @Column(name = "date_fourniture")
  private LocalDateTime dateFourniture;

  @PrePersist
  void onCreate() {
    if (dateDemande == null) dateDemande = LocalDateTime.now();
    if (statut == null) statut = "EN_ATTENTE";
  }
}
