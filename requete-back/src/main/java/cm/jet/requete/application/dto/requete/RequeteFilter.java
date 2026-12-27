package cm.jet.requete.application.dto.requete;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import java.time.LocalDate;
import lombok.*;
import org.springframework.format.annotation.DateTimeFormat;

@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
@Builder
public class RequeteFilter {
  private String statutCode;
  private Long formationId;
  private Long filiereId;
  private Long niveauId;
  private Long anneeId;
  private Long typeDocId;
  private Long semestreId;

  @DateTimeFormat(iso = DateTimeFormat.ISO.DATE)
  private LocalDate du;

  @DateTimeFormat(iso = DateTimeFormat.ISO.DATE)
  private LocalDate au;
}
