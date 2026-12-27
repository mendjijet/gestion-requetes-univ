package cm.jet.requete.infrastructure.exception;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import java.time.LocalDateTime;
import java.util.Map;
import org.springframework.http.HttpStatus;
import org.springframework.http.ResponseEntity;
import org.springframework.security.authentication.BadCredentialsException;
import org.springframework.security.core.AuthenticationException;
import org.springframework.security.core.userdetails.UsernameNotFoundException;
import org.springframework.web.bind.MethodArgumentNotValidException;
import org.springframework.web.bind.annotation.ExceptionHandler;
import org.springframework.web.bind.annotation.RestControllerAdvice;

@RestControllerAdvice
public class GlobalExceptionHandler {

  @ExceptionHandler(BusinessException.class)
  public ResponseEntity<Map<String, Object>> handleBusiness(BusinessException ex) {
    return ResponseEntity.status(HttpStatus.BAD_REQUEST)
        .body(
            Map.of(
                "error",
                "BUSINESS_ERROR",
                "message",
                ex.getMessage() != null ? ex.getMessage() : "Requête invalide.",
                "timestamp",
                LocalDateTime.now().toString()));
  }

  @ExceptionHandler(ResourceNotFoundException.class)
  public ResponseEntity<Map<String, Object>> handleNotFound(ResourceNotFoundException ex) {
    return ResponseEntity.status(HttpStatus.NOT_FOUND)
        .body(
            Map.of(
                "error",
                "NOT_FOUND",
                "message",
                ex.getMessage() != null ? ex.getMessage() : "Ressource introuvable.",
                "timestamp",
                LocalDateTime.now().toString()));
  }

  @ExceptionHandler(UsernameNotFoundException.class)
  public ResponseEntity<Map<String, Object>> handleUserNotFound(UsernameNotFoundException ex) {
    return ResponseEntity.status(HttpStatus.NOT_FOUND)
        .body(
            Map.of(
                "error", "USER_NOT_FOUND",
                "message",
                    "Utilisateur introuvable : vérifiez votre matricule ou votre adresse email.",
                "timestamp", LocalDateTime.now().toString()));
  }

  @ExceptionHandler(BadCredentialsException.class)
  public ResponseEntity<Map<String, Object>> handleBadCredentials(BadCredentialsException ex) {
    return ResponseEntity.status(HttpStatus.UNAUTHORIZED)
        .body(
            Map.of(
                "error", "BAD_CREDENTIALS",
                "message", "Mot de passe incorrect.",
                "timestamp", LocalDateTime.now().toString()));
  }

  @ExceptionHandler(AuthenticationException.class)
  public ResponseEntity<Map<String, Object>> handleAuth(AuthenticationException ex) {
    return ResponseEntity.status(HttpStatus.UNAUTHORIZED)
        .body(
            Map.of(
                "error", "AUTHENTICATION_FAILED",
                "message", "Échec de l'authentification. Vérifiez vos identifiants.",
                "timestamp", LocalDateTime.now().toString()));
  }

  @ExceptionHandler(MethodArgumentNotValidException.class)
  public ResponseEntity<Map<String, Object>> handleValidation(MethodArgumentNotValidException ex) {
    String msg =
        ex.getBindingResult().getFieldErrors().stream()
            .map(e -> e.getField() + " : " + e.getDefaultMessage())
            .findFirst()
            .orElse("Validation échouée");
    return ResponseEntity.badRequest()
        .body(
            Map.of(
                "error",
                "VALIDATION_ERROR",
                "message",
                msg,
                "timestamp",
                LocalDateTime.now().toString()));
  }

  @ExceptionHandler(Exception.class)
  public ResponseEntity<Map<String, Object>> handleGeneric(Exception ex) {
    ex.printStackTrace();
    return ResponseEntity.status(HttpStatus.INTERNAL_SERVER_ERROR)
        .body(
            Map.of(
                "error", "INTERNAL_ERROR",
                "message", "Une erreur interne est survenue. Veuillez réessayer.",
                "timestamp", LocalDateTime.now().toString()));
  }
}
