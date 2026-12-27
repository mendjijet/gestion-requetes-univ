package cm.jet.requete.security;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 26/12/2026
 */
import cm.jet.requete.domain.model.Role;
import cm.jet.requete.domain.model.Utilisateur;
import java.util.Collection;
import java.util.List;
import lombok.Getter;
import org.springframework.security.core.GrantedAuthority;
import org.springframework.security.core.authority.SimpleGrantedAuthority;
import org.springframework.security.core.userdetails.UserDetails;

@Getter
public class AppUserDetails implements UserDetails {

  private final Long utilisateurId;
  private final String email;
  private final String password;
  private final boolean actif;
  private final boolean mustChangePassword;
  private final List<String> roles; // ex: ["ETUDIANT", "SCOLARITE"]

  public AppUserDetails(Utilisateur u) {
    this.utilisateurId = u.getId();
    this.email = u.getEmail();
    this.password = u.getPasswordHash();
    this.actif = Boolean.TRUE.equals(u.getActif());
    this.mustChangePassword = Boolean.TRUE.equals(u.getMustChangePassword());
    this.roles = u.getRoles().stream().map(Role::getCode).toList();
  }

  @Override
  public Collection<? extends GrantedAuthority> getAuthorities() {
    // Spring ajoute "ROLE_" devant → hasRole("ETUDIANT") matchera "ROLE_ETUDIANT"
    return roles.stream().map(r -> new SimpleGrantedAuthority("ROLE_" + r)).toList();
  }

  @Override
  public String getUsername() {
    return email;
  }

  @Override
  public String getPassword() {
    return password;
  }

  @Override
  public boolean isAccountNonExpired() {
    return true;
  }

  @Override
  public boolean isAccountNonLocked() {
    return true;
  }

  @Override
  public boolean isCredentialsNonExpired() {
    return true;
  }

  @Override
  public boolean isEnabled() {
    return actif;
  }
}
