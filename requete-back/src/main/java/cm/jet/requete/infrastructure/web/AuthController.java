package cm.jet.requete.infrastructure.web;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 26/12/2026
 */
import cm.jet.requete.application.dto.auth.*;
import cm.jet.requete.domain.model.Etudiant;
import cm.jet.requete.domain.model.Utilisateur;
import cm.jet.requete.domain.repository.EtudiantRepository;
import cm.jet.requete.domain.repository.UtilisateurRepository;
import cm.jet.requete.infrastructure.exception.BusinessException;
import cm.jet.requete.security.AppUserDetails;
import cm.jet.requete.security.JwtService;
import jakarta.validation.Valid;
import java.util.Map;
import lombok.RequiredArgsConstructor;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.security.authentication.AuthenticationManager;
import org.springframework.security.authentication.BadCredentialsException;
import org.springframework.security.authentication.DisabledException;
import org.springframework.security.authentication.UsernamePasswordAuthenticationToken;
import org.springframework.security.core.Authentication;
import org.springframework.security.core.AuthenticationException;
import org.springframework.security.core.annotation.AuthenticationPrincipal;
import org.springframework.security.crypto.password.PasswordEncoder;
import org.springframework.web.bind.annotation.*;

@RestController
@RequestMapping("/api/auth")
@RequiredArgsConstructor
public class AuthController {

  private final AuthenticationManager authManager;
  private final JwtService jwtService;
  private final UtilisateurRepository userRepo;
  private final EtudiantRepository etudiantRepo;
  private final PasswordEncoder passwordEncoder;

  /** POST /api/auth/login */
  @PostMapping("/login")
  public ResponseEntity<?> login(@Valid @RequestBody LoginRequest req) {

    String identifier = req.username() == null ? "" : req.username().trim();

    // 1) Vérifier si l'utilisateur existe (par email OU matricule)
    Utilisateur u =
        userRepo
            .findByEmail(identifier.toLowerCase())
            .orElseGet(
                () ->
                    etudiantRepo
                        .findByMatricule(identifier)
                        .map(Etudiant::getUtilisateur)
                        .orElse(null));

    if (u == null) {
      return ResponseEntity.status(HttpStatus.NOT_FOUND)
          .body(
              Map.of(
                  "error", "USER_NOT_FOUND",
                  "message",
                      "Utilisateur introuvable : vérifiez votre matricule ou votre adresse email."));
    }

    // 2) Vérifier si le compte est actif
    if (!Boolean.TRUE.equals(u.getActif())) {
      return ResponseEntity.status(HttpStatus.FORBIDDEN)
          .body(
              Map.of(
                  "error", "ACCOUNT_DISABLED",
                  "message", "Votre compte est désactivé. Contactez l'administration."));
    }

    // 3) Authentifier (mot de passe)
    try {
      Authentication auth =
          authManager.authenticate(
              new UsernamePasswordAuthenticationToken(req.username(), req.password()));

      AppUserDetails principal = (AppUserDetails) auth.getPrincipal();
      String token = jwtService.generateToken(principal);

      return ResponseEntity.ok(
          new LoginResponse(
              token,
              u.getEmail(),
              u.getNom(),
              u.getPrenom(),
              principal.getRoles(),
              principal.isMustChangePassword()));

    } catch (DisabledException e) {
      return ResponseEntity.status(HttpStatus.FORBIDDEN)
          .body(
              Map.of(
                  "error", "ACCOUNT_DISABLED",
                  "message", "Votre compte est désactivé."));
    } catch (BadCredentialsException e) {
      return ResponseEntity.status(HttpStatus.UNAUTHORIZED)
          .body(
              Map.of(
                  "error", "BAD_CREDENTIALS",
                  "message", "Mot de passe incorrect."));
    } catch (AuthenticationException e) {
      return ResponseEntity.status(HttpStatus.UNAUTHORIZED)
          .body(
              Map.of(
                  "error", "AUTHENTICATION_FAILED",
                  "message", "Échec de l'authentification. Vérifiez vos identifiants."));
    }
  }

  /** GET /api/auth/me */
  @GetMapping("/me")
  public ResponseEntity<MeResponse> me(@AuthenticationPrincipal AppUserDetails p) {
    Utilisateur u = userRepo.findById(p.getUtilisateurId()).orElseThrow();
    return ResponseEntity.ok(
        new MeResponse(
            u.getId(),
            u.getEmail(),
            u.getNom(),
            u.getPrenom(),
            p.getRoles(),
            p.isMustChangePassword()));
  }

  /** POST /api/auth/change-password */
  @PostMapping("/change-password")
  public ResponseEntity<?> changePassword(
      @AuthenticationPrincipal AppUserDetails principal,
      @Valid @RequestBody ChangePasswordRequest req) {

    Utilisateur u = userRepo.findById(principal.getUtilisateurId()).orElseThrow();

    if (!passwordEncoder.matches(req.currentPassword(), u.getPasswordHash())) {
      throw new BusinessException("Mot de passe actuel incorrect");
    }
    if (req.newPassword().equals(req.currentPassword())) {
      throw new BusinessException("Le nouveau mot de passe doit être différent de l'actuel");
    }
    if (req.newPassword().equals("12345")) {
      throw new BusinessException("Le mot de passe par défaut n'est pas autorisé");
    }

    u.setPasswordHash(passwordEncoder.encode(req.newPassword()));
    u.setMustChangePassword(false);
    userRepo.save(u);

    return ResponseEntity.ok(
        Map.of("message", "Mot de passe modifié. Reconnectez-vous pour obtenir un nouveau token."));
  }
}
