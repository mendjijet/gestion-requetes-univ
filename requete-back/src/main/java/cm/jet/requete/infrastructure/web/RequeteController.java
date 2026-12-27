package cm.jet.requete.infrastructure.web;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import cm.jet.requete.application.dto.requete.*;
import cm.jet.requete.application.mapper.RequeteMapper;
import cm.jet.requete.application.service.RequeteService;
import cm.jet.requete.domain.model.Etudiant;
import cm.jet.requete.domain.model.Requete;
import cm.jet.requete.domain.repository.EtudiantRepository;
import cm.jet.requete.domain.repository.RequeteRepository;
import cm.jet.requete.infrastructure.exception.BusinessException;
import cm.jet.requete.infrastructure.exception.ResourceNotFoundException;
import cm.jet.requete.security.AppUserDetails;
import jakarta.validation.Valid;
import java.time.LocalDateTime;
import java.time.LocalTime;
import java.util.List;
import lombok.RequiredArgsConstructor;
import org.springframework.data.domain.Page;
import org.springframework.data.domain.PageRequest;
import org.springframework.data.domain.Pageable;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.security.core.annotation.AuthenticationPrincipal;
import org.springframework.web.bind.annotation.*;

@RestController
@RequestMapping("/api/requetes")
@RequiredArgsConstructor
public class RequeteController {

  private final RequeteService requeteService;
  private final RequeteRepository requeteRepo;
  private final RequeteMapper mapper;
  private final EtudiantRepository etudiantRepo;

  @PostMapping
  public ResponseEntity<RequeteResponse> creer(
      @AuthenticationPrincipal AppUserDetails principal,
      @Valid @RequestBody RequeteCreateRequest req) {

    Etudiant etudiant =
        etudiantRepo
            .findByUtilisateurId(principal.getUtilisateurId())
            .orElseThrow(
                () -> new BusinessException("Vous n'êtes pas inscrit en tant qu'étudiant"));

    return ResponseEntity.status(HttpStatus.CREATED)
        .body(requeteService.creerRequete(etudiant.getId(), req));
  }

  @GetMapping("/etudiant/{etudiantId}")
  public ResponseEntity<List<RequeteResponse>> listerParEtudiant(
      @PathVariable Long etudiantId, @AuthenticationPrincipal AppUserDetails principal) {

    boolean isStaff =
        principal.getRoles().contains("SCOLARITE")
            || principal.getRoles().contains("ADMIN")
            || principal.getRoles().contains("CELLULE_INFO");
    if (!isStaff) {
      Etudiant me =
          etudiantRepo
              .findByUtilisateurId(principal.getUtilisateurId())
              .orElseThrow(() -> new BusinessException("Profil étudiant introuvable"));
      if (!me.getId().equals(etudiantId)) {
        throw new BusinessException("Accès interdit");
      }
    }
    return ResponseEntity.ok(requeteService.listerParEtudiant(etudiantId));
  }

  @GetMapping("/mes-requetes")
  public ResponseEntity<List<RequeteResponse>> mesRequetes(
      @AuthenticationPrincipal AppUserDetails principal) {

    Etudiant etudiant =
        etudiantRepo
            .findByUtilisateurId(principal.getUtilisateurId())
            .orElseThrow(() -> new BusinessException("Profil étudiant introuvable"));

    List<RequeteResponse> list =
        requeteRepo.findByEtudiantIdOrderByDateSoumissionDesc(etudiant.getId()).stream()
            .map(mapper::toSummary)
            .toList();

    return ResponseEntity.ok(list);
  }

  @GetMapping("/{id}")
  public ResponseEntity<RequeteDetailResponse> detail(@PathVariable Long id) {
    Requete r =
        requeteRepo
            .findById(id)
            .orElseThrow(() -> new ResourceNotFoundException("Requête introuvable : " + id));
    return ResponseEntity.ok(mapper.toDetail(r));
  }

  @GetMapping("/dashboard")
  public ResponseEntity<PageResponse<RequeteResponse>> dashboard(
      @ModelAttribute RequeteFilter filter,
      @RequestParam(defaultValue = "0") int page,
      @RequestParam(defaultValue = "20") int size) {

    LocalDateTime du = filter.getDu() != null ? filter.getDu().atStartOfDay() : null;
    LocalDateTime au = filter.getAu() != null ? filter.getAu().atTime(LocalTime.MAX) : null;

    Pageable pageable = PageRequest.of(page, Math.min(size, 100));
    Page<Requete> result =
        requeteRepo.rechercher(
            filter.getStatutCode(),
            filter.getFormationId(),
            filter.getFiliereId(),
            filter.getNiveauId(),
            filter.getAnneeId(),
            filter.getTypeDocId(),
            du,
            au,
            pageable);

    return ResponseEntity.ok(PageResponse.of(result.map(mapper::toSummary)));
  }

  @GetMapping("/stats")
  public ResponseEntity<StatsResponse> stats() {
    List<Object[]> rows = requeteRepo.countByStatut();
    long total = rows.stream().mapToLong(o -> (Long) o[1]).sum();

    List<StatsResponse.StatutCount> parStatut =
        rows.stream().map(o -> new StatsResponse.StatutCount((String) o[0], (Long) o[1])).toList();

    List<StatsResponse.DelaiMoyen> delais =
        requeteRepo.avgDelayByTypeDocument().stream()
            .map(
                o ->
                    new StatsResponse.DelaiMoyen(
                        (String) o[0], o[1] != null ? ((Number) o[1]).doubleValue() : 0.0))
            .toList();

    return ResponseEntity.ok(new StatsResponse(total, parStatut, delais));
  }
}
