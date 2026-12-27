package cm.jet.requete.infrastructure.web;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import cm.jet.requete.application.dto.notification.NotificationResponse;
import cm.jet.requete.application.service.NotificationService;
import cm.jet.requete.security.AppUserDetails;
import java.util.List;
import java.util.Map;
import lombok.RequiredArgsConstructor;
import org.springframework.http.ResponseEntity;
import org.springframework.security.core.annotation.AuthenticationPrincipal;
import org.springframework.web.bind.annotation.*;

@RestController
@RequestMapping("/api/notifications")
@RequiredArgsConstructor
public class NotificationController {

  private final NotificationService service;

  @GetMapping
  public ResponseEntity<List<NotificationResponse>> lister(
      @RequestParam(defaultValue = "false") boolean nonLuesSeulement,
      @AuthenticationPrincipal AppUserDetails principal) {
    return ResponseEntity.ok(service.lister(principal.getUtilisateurId(), nonLuesSeulement));
  }

  @GetMapping("/count")
  public ResponseEntity<Map<String, Long>> count(
      @AuthenticationPrincipal AppUserDetails principal) {
    return ResponseEntity.ok(
        Map.of("nonLues", service.compteurNonLues(principal.getUtilisateurId())));
  }

  @PostMapping("/{id}/lue")
  public ResponseEntity<Void> marquerLue(
      @PathVariable Long id, @AuthenticationPrincipal AppUserDetails principal) {
    service.marquerLue(id, principal.getUtilisateurId());
    return ResponseEntity.noContent().build();
  }

  @PostMapping("/lues")
  public ResponseEntity<Void> marquerToutesLues(@AuthenticationPrincipal AppUserDetails principal) {
    service.marquerToutesLues(principal.getUtilisateurId());
    return ResponseEntity.noContent().build();
  }
}
