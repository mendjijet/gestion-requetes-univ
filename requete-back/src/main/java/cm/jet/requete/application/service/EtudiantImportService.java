package cm.jet.requete.application.service;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import cm.jet.requete.application.dto.etudiant.EtudiantRow;
import cm.jet.requete.application.dto.etudiant.ImportReport;
import cm.jet.requete.application.dto.etudiant.RowError;
import cm.jet.requete.domain.model.Etudiant;
import cm.jet.requete.domain.model.Role;
import cm.jet.requete.domain.model.Utilisateur;
import cm.jet.requete.domain.repository.EtudiantRepository;
import cm.jet.requete.domain.repository.RoleRepository;
import cm.jet.requete.domain.repository.UtilisateurRepository;
import com.opencsv.CSVParserBuilder;
import com.opencsv.CSVReader;
import com.opencsv.CSVReaderBuilder;
import java.io.BufferedReader;
import java.io.InputStreamReader;
import java.io.Reader;
import java.nio.charset.StandardCharsets;
import java.time.LocalDate;
import java.util.ArrayList;
import java.util.List;
import java.util.Set;
import lombok.RequiredArgsConstructor;
import org.springframework.security.crypto.password.PasswordEncoder;
import org.springframework.stereotype.Service;
import org.springframework.transaction.support.TransactionTemplate;
import org.springframework.web.multipart.MultipartFile;

@Service
@RequiredArgsConstructor
public class EtudiantImportService {

  private static final String DEFAULT_PASSWORD = "12345";

  private final UtilisateurRepository userRepo;
  private final EtudiantRepository etudiantRepo;
  private final RoleRepository roleRepo;
  private final PasswordEncoder passwordEncoder;
  private final TransactionTemplate txTemplate;

  public ImportReport importCsv(MultipartFile file) {

    // 1) Parsing du CSV
    List<EtudiantRow> rows = parseCsv(file);

    // 2) Préparation
    Role roleEtudiant =
        roleRepo
            .findByCode("ETUDIANT")
            .orElseThrow(() -> new IllegalStateException("Rôle ETUDIANT manquant en base"));

    // ⚡ BCrypt est lent (~100ms / hash). On hash "12345" UNE SEULE FOIS
    //    et on réutilise le même hash pour tous les étudiants importés.
    //    Acceptable car must_change_password=1 force le changement à la 1ère connexion.
    String defaultHash = passwordEncoder.encode(DEFAULT_PASSWORD);

    List<RowError> errors = new ArrayList<>();
    int success = 0;

    // 3) Traitement ligne par ligne (chaque ligne = sa propre transaction)
    for (EtudiantRow row : rows) {
      try {
        txTemplate.executeWithoutResult(
            status -> {
              processRow(row, roleEtudiant, defaultHash);
            });
        success++;
      } catch (Exception ex) {
        errors.add(
            new RowError(
                row.lineNumber(),
                row.matricule() != null ? row.matricule() : "",
                extraireMessage(ex)));
      }
    }

    return new ImportReport(rows.size(), success, errors.size(), errors);
  }

  // ------------------------------------------------------------------
  // Traitement d'une ligne
  // ------------------------------------------------------------------

  private void processRow(EtudiantRow row, Role roleEtudiant, String passwordHash) {

    // --- 1. Validation des champs obligatoires ---
    if (isBlank(row.matricule()) || isBlank(row.nom()) || isBlank(row.prenom())) {
      throw new IllegalArgumentException("Champs obligatoires manquants (matricule, nom, prenom)");
    }

    String matricule = row.matricule().trim();

    // --- 2. Vérifier que le matricule n'existe pas déjà ---
    if (etudiantRepo.existsByMatricule(matricule)) {
      throw new IllegalArgumentException("Matricule déjà existant : " + matricule);
    }

    // --- 3. Déterminer l'email (fourni ou généré) ---
    String email =
        (row.email() != null && !row.email().isBlank())
            ? row.email().trim().toLowerCase()
            : matricule.toLowerCase() + "@univ-douala.cm";

    if (userRepo.existsByEmail(email)) {
      throw new IllegalArgumentException("Email déjà utilisé : " + email);
    }

    // --- 4. Créer l'utilisateur ---
    Utilisateur u = new Utilisateur();
    u.setEmail(email);
    u.setPasswordHash(passwordHash);
    u.setNom(row.nom().trim().toUpperCase());
    u.setPrenom(capitalize(row.prenom().trim()));
    u.setTelephone(emptyToNull(row.telephone()));
    u.setActif(true);
    u.setMustChangePassword(true); // 🔑 force le changement à la 1ère connexion
    u.setRoles(Set.of(roleEtudiant)); // ManyToMany → attache le rôle ETUDIANT
    userRepo.save(u);

    // --- 5. Créer le profil étudiant ---
    Etudiant e = new Etudiant();
    e.setUtilisateur(u);
    e.setMatricule(matricule);
    e.setDateNaissance(row.dateNaissance());
    e.setSexe(row.sexe());
    etudiantRepo.save(e);
  }

  // ------------------------------------------------------------------
  // Parsing CSV
  // ------------------------------------------------------------------

  private List<EtudiantRow> parseCsv(MultipartFile file) {
    try (Reader reader =
        new BufferedReader(new InputStreamReader(file.getInputStream(), StandardCharsets.UTF_8))) {

      CSVParserBuilder parserBuilder =
          new CSVParserBuilder().withSeparator(';').withIgnoreLeadingWhiteSpace(true);

      CSVReaderBuilder readerBuilder =
          new CSVReaderBuilder(reader)
              .withCSVParser(parserBuilder.build())
              .withSkipLines(1); // saute la ligne d'en-tête

      List<EtudiantRow> rows = new ArrayList<>();
      try (CSVReader csv = readerBuilder.build()) {
        String[] line;
        int lineNumber = 1;
        while ((line = csv.readNext()) != null) {
          lineNumber++;
          rows.add(
              new EtudiantRow(
                  lineNumber,
                  get(line, 0), // matricule
                  get(line, 1), // nom
                  get(line, 2), // prenom
                  get(line, 3), // email
                  get(line, 4), // telephone
                  parseDate(get(line, 5)), // date_naissance
                  parseSexe(get(line, 6)) // sexe
                  ));
        }
      }
      return rows;
    } catch (Exception e) {
      throw new RuntimeException("Fichier CSV invalide : " + e.getMessage(), e);
    }
  }

  // ------------------------------------------------------------------
  // Utilitaires
  // ------------------------------------------------------------------

  private String get(String[] arr, int i) {
    return (arr != null && i < arr.length && !arr[i].isBlank()) ? arr[i].trim() : null;
  }

  private boolean isBlank(String s) {
    return s == null || s.isBlank();
  }

  private LocalDate parseDate(String s) {
    if (s == null) return null;
    try {
      return LocalDate.parse(s);
    } catch (Exception ex) {
      return null;
    }
  }

  private String parseSexe(String s) {
    if (s == null) return null;
    String v = s.trim().toUpperCase();
    return (v.equals("M") || v.equals("F")) ? v : null;
  }

  private String emptyToNull(String s) {
    return (s == null || s.isBlank()) ? null : s;
  }

  private String capitalize(String s) {
    if (s == null || s.isEmpty()) return s;
    return Character.toUpperCase(s.charAt(0)) + s.substring(1).toLowerCase();
  }

  private String extraireMessage(Throwable t) {
    Throwable cause = t;
    while (cause.getCause() != null && cause.getCause() != cause) {
      cause = cause.getCause();
    }
    String msg = cause.getMessage();
    if (msg == null) return t.getClass().getSimpleName();
    // Message plus lisible pour les erreurs de contrainte
    if (msg.contains("uk_etudiant_matricule")) return "Matricule déjà existant";
    if (msg.contains("uk_utilisateur_email")) return "Email déjà utilisé";
    return msg.length() > 200 ? msg.substring(0, 200) + "…" : msg;
  }
}
