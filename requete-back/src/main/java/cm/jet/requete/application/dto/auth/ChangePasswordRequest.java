package cm.jet.requete.application.dto.auth;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 26/12/2026
 */
import jakarta.validation.constraints.NotBlank;
import jakarta.validation.constraints.Size;

public record ChangePasswordRequest(
    @NotBlank String currentPassword, @NotBlank @Size(min = 6, max = 100) String newPassword) {}
