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
@Table(name = "document_requete")
@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
@Builder
public class DocumentRequete {
  @Id
  @GeneratedValue(strategy = GenerationType.IDENTITY)
  private Long id;

  @ManyToOne(fetch = FetchType.LAZY)
  @JoinColumn(name = "requete_id", nullable = false)
  private Requete requete;

  @Column(name = "nom_fichier", nullable = false, length = 255)
  private String nomFichier;

  @Column(name = "chemin_stockage", nullable = false, length = 500)
  private String cheminStockage;

  @Column(name = "type_mime", length = 100)
  private String typeMime;

  @Column(name = "taille_octets")
  private Long tailleOctets;

  @Column(name = "est_additionnel", nullable = false)
  private Boolean estAdditionnel = false;

  @Column(name = "date_depot", nullable = false, updatable = false)
  private LocalDateTime dateDepot;

  @ManyToOne(fetch = FetchType.LAZY)
  @JoinColumn(name = "depose_par", nullable = false)
  private Utilisateur deposePar;

  @PrePersist
  void onCreate() {
    if (dateDepot == null) dateDepot = LocalDateTime.now();
    if (estAdditionnel == null) estAdditionnel = false;
  }
}
