package cm.jet.requete.infrastructure.web;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import cm.jet.requete.application.dto.requete.RequeteResponse;
import cm.jet.requete.application.dto.requete.TransitionRequest;
import cm.jet.requete.application.service.RequeteWorkflowService;
import cm.jet.requete.security.AppUserDetails;
import jakarta.validation.Valid;
import lombok.RequiredArgsConstructor;
import org.springframework.http.ResponseEntity;
import org.springframework.security.core.annotation.AuthenticationPrincipal;
import org.springframework.web.bind.annotation.*;

@RestController
@RequestMapping("/api/requetes")
@RequiredArgsConstructor
public class WorkflowController {

  private final RequeteWorkflowService workflowService;

  /**
   * POST /api/requetes/{id}/actions?utilisateurId=7 Body : { "action": "VALIDER_SCOLARITE",
   * "commentaire": "Dossier complet" }
   */
  @PostMapping("/{id}/actions")
  public ResponseEntity<RequeteResponse> executer(
      @PathVariable Long id,
      @AuthenticationPrincipal AppUserDetails principal,
      @Valid @RequestBody TransitionRequest req) {
    return ResponseEntity.ok(workflowService.executer(id, principal.getUtilisateurId(), req));
  }
}
