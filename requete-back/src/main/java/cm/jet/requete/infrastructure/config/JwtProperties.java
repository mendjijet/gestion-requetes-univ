package cm.jet.requete.infrastructure.config;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 26/12/2026
 */
import lombok.Getter;
import lombok.Setter;
import org.springframework.boot.context.properties.ConfigurationProperties;
import org.springframework.stereotype.Component;

@Getter
@Setter
@Component
@ConfigurationProperties(prefix = "app.jwt")
public class JwtProperties {
  private String secret;
  private long expirationMs = 86_400_000L;
}
