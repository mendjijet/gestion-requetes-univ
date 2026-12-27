package cm.jet.requete.application.dto.auth;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 26/12/2026
 */
import jakarta.validation.constraints.NotBlank;

public record LoginRequest(
    @NotBlank String username, // matricule OU email
    @NotBlank String password) {}
