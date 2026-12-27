package cm.jet.requete.domain.model;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import jakarta.persistence.*;
import lombok.*;
import java.time.LocalDateTime;
import java.util.ArrayList;
import java.util.List;

@Entity
@Table(name = "requete")
@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
@Builder
public class Requete {

  @Id
  @GeneratedValue(strategy = GenerationType.IDENTITY)
  private Long id;

  @Column(nullable = false, unique = true, length = 50)
  private String reference;

  @ManyToOne(fetch = FetchType.LAZY)
  @JoinColumn(name = "etudiant_id", nullable = false)
  private Etudiant etudiant;

  @ManyToOne(fetch = FetchType.LAZY)
  @JoinColumn(name = "type_document_id", nullable = false)
  private TypeDocument typeDocument;

  @ManyToOne(fetch = FetchType.LAZY)
  @JoinColumn(name = "statut_id", nullable = false)
  private StatutRequete statut;

  // Contexte choisi par l'étudiant
  @ManyToOne(fetch = FetchType.LAZY)
  @JoinColumn(name = "annee_academique_id", nullable = false)
  private AnneeAcademique anneeAcademique;

  @ManyToOne(fetch = FetchType.LAZY)
  @JoinColumn(name = "formation_id", nullable = false)
  private Formation formation;

  @ManyToOne(fetch = FetchType.LAZY)
  @JoinColumn(name = "filiere_id", nullable = false)
  private Filiere filiere;

  @ManyToOne(fetch = FetchType.LAZY)
  @JoinColumn(name = "niveau_id", nullable = false)
  private Niveau niveau;

  @ManyToOne(fetch = FetchType.LAZY)
  @JoinColumn(name = "semestre_id")
  private Semestre semestre;

  @Column(name = "quota_key", unique = true, length = 120)
  private String quotaKey;

  @Column(columnDefinition = "TEXT")
  private String motif;

  @Column(name = "commentaire_etudiant", columnDefinition = "TEXT")
  private String commentaireEtudiant;

  @Column(name = "observation_scolarite", columnDefinition = "TEXT")
  private String observationScolarite;

  @Column(name = "observation_informatique", columnDefinition = "TEXT")
  private String observationInformatique;

  @Column(name = "date_soumission", nullable = false, updatable = false)
  private LocalDateTime dateSoumission;

  @Column(name = "date_validation_scolarite")
  private LocalDateTime dateValidationScolarite;

  @Column(name = "date_transmission_informatique")
  private LocalDateTime dateTransmissionInformatique;

  @Column(name = "date_traitement_informatique")
  private LocalDateTime dateTraitementInformatique;

  @Column(name = "date_disponibilite")
  private LocalDateTime dateDisponibilite;

  @Column(name = "date_retrait")
  private LocalDateTime dateRetrait;

  @ManyToOne(fetch = FetchType.LAZY)
  @JoinColumn(name = "retrait_par")
  private Utilisateur retraitPar;

  @OneToMany(mappedBy = "requete", cascade = CascadeType.ALL, orphanRemoval = true)
  @Builder.Default
  private List<DocumentRequete> documents = new ArrayList<>();

  @PrePersist
  void onCreate() {
    if (dateSoumission == null) dateSoumission = LocalDateTime.now();
  }
}
