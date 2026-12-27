package cm.jet.requete.application.service;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import cm.jet.requete.infrastructure.config.StorageProperties;
import cm.jet.requete.infrastructure.exception.BusinessException;
import java.io.IOException;
import java.nio.file.*;
import java.util.List;
import java.util.UUID;
import lombok.RequiredArgsConstructor;
import lombok.extern.slf4j.Slf4j;
import org.springframework.stereotype.Service;
import org.springframework.web.multipart.MultipartFile;

@Service
@RequiredArgsConstructor
@Slf4j
public class DocumentStorageService {

  private final StorageProperties props;

  /** Sauvegarde le fichier sur disque, retourne le chemin relatif. */
  public String store(MultipartFile file, Long requeteId) {
    if (file.isEmpty()) {
      throw new BusinessException("Fichier vide");
    }

    // Limite 10 Mo
    if (file.getSize() > 10L * 1024 * 1024) {
      throw new BusinessException("Fichier trop volumineux (max 10 Mo)");
    }

    // Extensions autorisées
    String original = file.getOriginalFilename() == null ? "fichier" : file.getOriginalFilename();
    String ext = extension(original).toLowerCase();
    if (!List.of("pdf", "jpg", "jpeg", "png", "doc", "docx").contains(ext)) {
      throw new BusinessException("Type de fichier non autorisé : ." + ext);
    }

    // Dossier par requête : {uploadDir}/{requeteId}/
    Path base = Paths.get(props.getUploadDir()).toAbsolutePath().normalize();
    Path folder = base.resolve(String.valueOf(requeteId)).normalize();

    try {
      Files.createDirectories(folder);

      // Nom unique : UUID + extension
      String storedName = UUID.randomUUID() + "." + ext;
      Path target = folder.resolve(storedName);

      // Vérification anti-traversée
      if (!target.normalize().startsWith(base)) {
        throw new BusinessException("Chemin invalide");
      }

      file.transferTo(target.toFile());

      // Retourne chemin relatif à uploadDir
      return requeteId + "/" + storedName;
    } catch (IOException e) {
      log.error("Erreur stockage fichier", e);
      throw new BusinessException("Impossible de stocker le fichier : " + e.getMessage());
    }
  }

  /** Retourne le Path du fichier stocké. */
  public Path load(String cheminRelatif) {
    Path base = Paths.get(props.getUploadDir()).toAbsolutePath().normalize();
    Path target = base.resolve(cheminRelatif).normalize();
    if (!target.startsWith(base) || !Files.exists(target)) {
      throw new BusinessException("Fichier introuvable : " + cheminRelatif);
    }
    return target;
  }

  private String extension(String filename) {
    int dot = filename.lastIndexOf('.');
    return (dot >= 0 && dot < filename.length() - 1) ? filename.substring(dot + 1) : "";
  }
}
