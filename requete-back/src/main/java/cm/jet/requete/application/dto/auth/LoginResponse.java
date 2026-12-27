package cm.jet.requete.application.dto.auth;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 26/12/2026
 */
import java.util.List;

public record LoginResponse(
    String token,
    String email,
    String nom,
    String prenom,
    List<String> roles,
    boolean mustChangePassword) {}
