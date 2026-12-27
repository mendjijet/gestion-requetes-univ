package cm.jet.requete.security;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 26/12/2026
 */
import cm.jet.requete.infrastructure.config.JwtProperties;
import io.jsonwebtoken.Claims;
import io.jsonwebtoken.Jwts;
import io.jsonwebtoken.security.Keys;
import java.nio.charset.StandardCharsets;
import java.util.Date;
import java.util.Map;
import javax.crypto.SecretKey;
import lombok.RequiredArgsConstructor;
import org.springframework.stereotype.Service;

@Service
@RequiredArgsConstructor
public class JwtService {

  private final JwtProperties props;

  private SecretKey key() {
    return Keys.hmacShaKeyFor(props.getSecret().getBytes(StandardCharsets.UTF_8));
  }

  public String generateToken(AppUserDetails principal) {
    Map<String, Object> claims =
        Map.of(
            "uid", principal.getUtilisateurId(),
            "roles", principal.getRoles());
    Date now = new Date();
    Date exp = new Date(now.getTime() + props.getExpirationMs());

    return Jwts.builder()
        .claims(claims)
        .subject(principal.getUsername()) // email
        .issuedAt(now)
        .expiration(exp)
        .signWith(key())
        .compact();
  }

  public Claims parse(String token) {
    return Jwts.parser().verifyWith(key()).build().parseSignedClaims(token).getPayload();
  }

  public String extractEmail(String token) {
    return parse(token).getSubject();
  }

  public boolean isValid(String token) {
    try {
      parse(token);
      return true;
    } catch (Exception e) {
      return false;
    }
  }
}
