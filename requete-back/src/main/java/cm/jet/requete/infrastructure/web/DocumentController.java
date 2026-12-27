package cm.jet.requete.infrastructure.web;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import cm.jet.requete.application.service.DocumentService;
import cm.jet.requete.domain.model.DocumentRequete;
import cm.jet.requete.security.AppUserDetails;
import java.net.URLEncoder;
import java.nio.charset.StandardCharsets;
import java.nio.file.Path;
import java.util.Map;
import lombok.RequiredArgsConstructor;
import org.springframework.core.io.FileSystemResource;
import org.springframework.core.io.Resource;
import org.springframework.http.HttpHeaders;
import org.springframework.http.MediaType;
import org.springframework.http.ResponseEntity;
import org.springframework.security.core.annotation.AuthenticationPrincipal;
import org.springframework.web.bind.annotation.*;
import org.springframework.web.multipart.MultipartFile;

@RestController
@RequestMapping("/api/documents")
@RequiredArgsConstructor
public class DocumentController {

  private final DocumentService documentService;

  /**
   * POST /api/documents/upload?requeteId=42&utilisateurId=5&additionnel=false multipart/form-data
   * avec un champ "file".
   */
  @PostMapping(value = "/upload", consumes = MediaType.MULTIPART_FORM_DATA_VALUE)
  public ResponseEntity<Map<String, Object>> upload(
      @RequestParam Long requeteId,
      @RequestParam(defaultValue = "false") boolean additionnel,
      @RequestParam("file") MultipartFile file,
      @AuthenticationPrincipal AppUserDetails principal) {

    DocumentRequete doc =
        documentService.upload(requeteId, principal.getUtilisateurId(), file, additionnel);

    return ResponseEntity.ok(
        Map.of(
            "id", doc.getId(),
            "nomFichier", doc.getNomFichier(),
            "tailleOctets", doc.getTailleOctets(),
            "typeMime", doc.getTypeMime() != null ? doc.getTypeMime() : "application/octet-stream",
            "estAdditionnel", doc.getEstAdditionnel()));
  }

  /** GET /api/documents/{id}/download */
  @GetMapping("/{id}/download")
  public ResponseEntity<Resource> download(@PathVariable Long id) {

    DocumentRequete doc = documentService.find(id);
    Path path = documentService.loadFile(id);

    Resource resource = new FileSystemResource(path);
    String encoded =
        URLEncoder.encode(doc.getNomFichier(), StandardCharsets.UTF_8).replace("+", "%20");

    return ResponseEntity.ok()
        .contentType(
            MediaType.parseMediaType(
                doc.getTypeMime() != null ? doc.getTypeMime() : "application/octet-stream"))
        .header(HttpHeaders.CONTENT_DISPOSITION, "attachment; filename*=UTF-8''" + encoded)
        .body(resource);
  }
}
