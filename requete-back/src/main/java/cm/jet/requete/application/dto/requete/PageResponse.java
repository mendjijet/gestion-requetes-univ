package cm.jet.requete.application.dto.requete;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import java.util.List;
import lombok.*;
import org.springframework.data.domain.Page;

@Getter
@Setter
@NoArgsConstructor
@AllArgsConstructor
@Builder
public class PageResponse<T> {
  private List<T> content;
  private int page;
  private int size;
  private long totalElements;
  private int totalPages;

  public static <T> PageResponse<T> of(Page<T> p) {
    return PageResponse.<T>builder()
        .content(p.getContent())
        .page(p.getNumber())
        .size(p.getSize())
        .totalElements(p.getTotalElements())
        .totalPages(p.getTotalPages())
        .build();
  }
}
