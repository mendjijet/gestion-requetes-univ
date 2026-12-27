package cm.jet.requete.application.service;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import cm.jet.requete.domain.model.DocumentRequete;
import cm.jet.requete.domain.model.Requete;
import cm.jet.requete.domain.model.Utilisateur;
import cm.jet.requete.domain.repository.DocumentRequeteRepository;
import cm.jet.requete.domain.repository.RequeteRepository;
import cm.jet.requete.domain.repository.UtilisateurRepository;
import cm.jet.requete.infrastructure.exception.BusinessException;
import cm.jet.requete.infrastructure.exception.ResourceNotFoundException;
import java.nio.file.Path;
import java.util.List;
import lombok.RequiredArgsConstructor;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;
import org.springframework.web.multipart.MultipartFile;

@Service
@RequiredArgsConstructor
public class DocumentService {

  private final DocumentRequeteRepository docRepo;
  private final RequeteRepository requeteRepo;
  private final UtilisateurRepository userRepo;
  private final DocumentStorageService storage;

  /**
   * Upload d'un document lié à une requête.
   *
   * @param estAdditionnel true si c'est une pièce demandée par la scolarité
   */
  @Transactional
  public DocumentRequete upload(
      Long requeteId, Long utilisateurId, MultipartFile file, boolean estAdditionnel) {

    Requete requete =
        requeteRepo
            .findById(requeteId)
            .orElseThrow(() -> new ResourceNotFoundException("Requête introuvable : " + requeteId));

    Utilisateur auteur =
        userRepo
            .findById(utilisateurId)
            .orElseThrow(
                () -> new ResourceNotFoundException("Utilisateur introuvable : " + utilisateurId));

    // Garde-fou : l'étudiant ne peut uploader que sur SA requête
    if (!requete.getEtudiant().getUtilisateur().getId().equals(utilisateurId)) {
      throw new BusinessException("Vous n'êtes pas le propriétaire de cette requête");
    }

    // Garde-fou : statut autorisé pour un nouvel upload
    String statut = requete.getStatut().getCode();
    if (!List.of("SOUMISE", "EN_ATTENTE_DOCUMENTS").contains(statut)) {
      throw new BusinessException("Impossible d'ajouter un document dans le statut " + statut);
    }

    String chemin = storage.store(file, requeteId);

    DocumentRequete doc =
        DocumentRequete.builder()
            .requete(requete)
            .nomFichier(file.getOriginalFilename() != null ? file.getOriginalFilename() : "fichier")
            .cheminStockage(chemin)
            .typeMime(file.getContentType())
            .tailleOctets(file.getSize())
            .estAdditionnel(estAdditionnel)
            .deposePar(auteur)
            .build();

    return docRepo.save(doc);
  }

  public Path loadFile(Long documentId) {
    DocumentRequete doc =
        docRepo
            .findById(documentId)
            .orElseThrow(
                () -> new ResourceNotFoundException("Document introuvable : " + documentId));
    return storage.load(doc.getCheminStockage());
  }

  public DocumentRequete find(Long documentId) {
    return docRepo
        .findById(documentId)
        .orElseThrow(() -> new ResourceNotFoundException("Document introuvable : " + documentId));
  }
}
