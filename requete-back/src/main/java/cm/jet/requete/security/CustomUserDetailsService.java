package cm.jet.requete.security;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 26/12/2026
 */
import cm.jet.requete.domain.model.Etudiant;
import cm.jet.requete.domain.model.Utilisateur;
import cm.jet.requete.domain.repository.EtudiantRepository;
import cm.jet.requete.domain.repository.UtilisateurRepository;
import lombok.RequiredArgsConstructor;
import org.springframework.security.core.userdetails.UserDetails;
import org.springframework.security.core.userdetails.UserDetailsService;
import org.springframework.security.core.userdetails.UsernameNotFoundException;
import org.springframework.stereotype.Service;
import org.springframework.transaction.annotation.Transactional;

@Service
@RequiredArgsConstructor
public class CustomUserDetailsService implements UserDetailsService {

  private final UtilisateurRepository userRepo;
  private final EtudiantRepository etudiantRepo;

  @Override
  @Transactional(readOnly = true)
  public UserDetails loadUserByUsername(String identifier) throws UsernameNotFoundException {
    // 1) Par email
    Utilisateur u =
        userRepo
            .findByEmail(identifier.toLowerCase())
            // 2) Sinon par matricule
            .orElseGet(
                () ->
                    etudiantRepo
                        .findByMatricule(identifier)
                        .map(Etudiant::getUtilisateur)
                        .orElseThrow(
                            () ->
                                new UsernameNotFoundException(
                                    "Utilisateur introuvable : " + identifier)));

    return new AppUserDetails(u);
  }

  /** Variante utilisée par le filtre JWT (charge par email, sans ambiguïté). */
  @Transactional(readOnly = true)
  public AppUserDetails loadByEmail(String email) {
    Utilisateur u =
        userRepo
            .findByEmail(email.toLowerCase())
            .orElseThrow(() -> new UsernameNotFoundException("Utilisateur introuvable : " + email));
    return new AppUserDetails(u);
  }
}
