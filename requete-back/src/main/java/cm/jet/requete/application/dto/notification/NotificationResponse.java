package cm.jet.requete.application.dto.notification;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import java.time.LocalDateTime;
import lombok.*;

@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
@Builder
public class NotificationResponse {
  private Long id;
  private Long requeteId;
  private String requeteReference;
  private String titre;
  private String message;
  private Boolean lue;
  private LocalDateTime dateCreation;
  private LocalDateTime dateLecture;
}
