package cm.jet.requete.infrastructure.web;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 27/12/2026
 */
import cm.jet.requete.domain.model.*;
import cm.jet.requete.domain.repository.*;
import java.util.List;
import java.util.Map;
import lombok.RequiredArgsConstructor;
import org.springframework.http.ResponseEntity;
import org.springframework.web.bind.annotation.*;

@RestController
@RequestMapping("/api/referentiels")
@RequiredArgsConstructor
public class ReferentielController {

  private final AnneeAcademiqueRepository anneeRepo;
  private final FormationRepository formationRepo;
  private final FiliereRepository filiereRepo;
  private final NiveauRepository niveauRepo;
  private final SemestreRepository semestreRepo;
  private final TypeDocumentRepository typeDocRepo;
  private final StatutRequeteRepository statutRepo;

  @GetMapping("/annees")
  public ResponseEntity<List<Map<String, Object>>> annees() {
    return ResponseEntity.ok(
        anneeRepo.findAllByActiveTrueOrderByDateDebutDesc().stream()
            .map(a -> Map.<String, Object>of("id", a.getId(), "libelle", a.getLibelle()))
            .toList());
  }

  @GetMapping("/formations")
  public ResponseEntity<List<Map<String, Object>>> formations() {
    return ResponseEntity.ok(
        formationRepo.findAll().stream()
            .filter(f -> Boolean.TRUE.equals(f.getActif()))
            .map(
                f ->
                    Map.<String, Object>of(
                        "id", f.getId(), "code", f.getCode(), "libelle", f.getLibelle()))
            .toList());
  }

  @GetMapping("/filieres")
  public ResponseEntity<List<Map<String, Object>>> filieres() {
    return ResponseEntity.ok(
        filiereRepo.findAll().stream()
            .filter(f -> Boolean.TRUE.equals(f.getActif()))
            .map(
                f ->
                    Map.<String, Object>of(
                        "id", f.getId(), "code", f.getCode(), "libelle", f.getLibelle()))
            .toList());
  }

  @GetMapping("/niveaux")
  public ResponseEntity<List<Map<String, Object>>> niveaux() {
    return ResponseEntity.ok(
        niveauRepo.findAllByActifTrueOrderByOrdre().stream()
            .map(
                n ->
                    Map.<String, Object>of(
                        "id", n.getId(), "code", n.getCode(), "libelle", n.getLibelle()))
            .toList());
  }

  @GetMapping("/semestres")
  public ResponseEntity<List<Map<String, Object>>> semestres() {
    return ResponseEntity.ok(
        semestreRepo.findAll().stream()
            .sorted((a, b) -> a.getOrdre().compareTo(b.getOrdre()))
            .map(
                s ->
                    Map.<String, Object>of(
                        "id", s.getId(), "code", s.getCode(), "libelle", s.getLibelle()))
            .toList());
  }

  @GetMapping("/types-documents")
  public ResponseEntity<List<Map<String, Object>>> typesDocuments(
      @RequestParam(required = false) Long niveauId) {
    List<TypeDocument> types =
        (niveauId != null)
            ? typeDocRepo.findTypesAutorisesPourNiveau(niveauId)
            : typeDocRepo.findAll();
    return ResponseEntity.ok(
        types.stream()
            .filter(t -> Boolean.TRUE.equals(t.getActif()))
            .map(
                t ->
                    Map.<String, Object>of(
                        "id", t.getId(),
                        "code", t.getCode(),
                        "libelle", t.getLibelle(),
                        "besoinSemestre", Boolean.TRUE.equals(t.getBesoinSemestre())))
            .toList());
  }

  @GetMapping("/statuts")
  public ResponseEntity<List<Map<String, Object>>> statuts() {
    return ResponseEntity.ok(
        statutRepo.findAll().stream()
            .sorted((a, b) -> a.getOrdre().compareTo(b.getOrdre()))
            .map(
                s ->
                    Map.<String, Object>of(
                        "id", s.getId(),
                        "code", s.getCode(),
                        "libelle", s.getLibelle(),
                        "ordre", s.getOrdre(),
                        "couleur", s.getCouleur() != null ? s.getCouleur() : "#64748B",
                        "estFinal", Boolean.TRUE.equals(s.getEstFinal())))
            .toList());
  }
}
