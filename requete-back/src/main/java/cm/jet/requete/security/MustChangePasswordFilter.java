package cm.jet.requete.security;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 26/12/2026
 */
import jakarta.servlet.FilterChain;
import jakarta.servlet.ServletException;
import jakarta.servlet.http.HttpServletRequest;
import jakarta.servlet.http.HttpServletResponse;
import java.io.IOException;
import org.springframework.security.core.Authentication;
import org.springframework.security.core.context.SecurityContextHolder;
import org.springframework.stereotype.Component;
import org.springframework.web.filter.OncePerRequestFilter;

@Component
public class MustChangePasswordFilter extends OncePerRequestFilter {

  private static final String[] ALLOWED = {
    "/api/auth/change-password", "/api/auth/me", "/api/auth/login", "/api/auth/logout"
  };

  @Override
  protected void doFilterInternal(
      HttpServletRequest req, HttpServletResponse res, FilterChain chain)
      throws ServletException, IOException {

    Authentication auth = SecurityContextHolder.getContext().getAuthentication();
    if (auth != null
        && auth.getPrincipal() instanceof AppUserDetails principal
        && principal.isMustChangePassword()) {

      String path = req.getRequestURI();
      boolean allowed = false;
      for (String a : ALLOWED) {
        if (path.startsWith(a)) {
          allowed = true;
          break;
        }
      }

      if (!allowed) {
        res.setStatus(HttpServletResponse.SC_FORBIDDEN);
        res.setContentType("application/json");
        res.getWriter()
            .write(
                "{\"error\":\"MUST_CHANGE_PASSWORD\",\"message\":\"Vous devez changer votre mot de passe avant de continuer.\"}");
        return;
      }
    }

    chain.doFilter(req, res);
  }
}
