package cm.jet.requete.infrastructure.web;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import cm.jet.requete.application.dto.etudiant.ImportReport;
import cm.jet.requete.application.service.EtudiantImportService;
import lombok.RequiredArgsConstructor;
import org.springframework.http.MediaType;
import org.springframework.http.ResponseEntity;
import org.springframework.security.access.prepost.PreAuthorize;
import org.springframework.web.bind.annotation.*;
import org.springframework.web.multipart.MultipartFile;

@RestController
@RequestMapping("/api/admin/etudiants")
@RequiredArgsConstructor
public class AdminImportController {

  private final EtudiantImportService importService;

  /** POST /api/admin/etudiants/import multipart/form-data avec un champ "file" (CSV). */
  @PostMapping(value = "/import", consumes = MediaType.MULTIPART_FORM_DATA_VALUE)
  @PreAuthorize("hasRole('ADMIN')")
  public ResponseEntity<ImportReport> importCsv(@RequestParam("file") MultipartFile file) {

    if (file.isEmpty()) {
      return ResponseEntity.badRequest().build();
    }

    String filename = file.getOriginalFilename();
    if (filename == null || !filename.toLowerCase().endsWith(".csv")) {
      return ResponseEntity.badRequest().build();
    }

    return ResponseEntity.ok(importService.importCsv(file));
  }
}
