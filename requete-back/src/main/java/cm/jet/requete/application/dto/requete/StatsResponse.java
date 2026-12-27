package cm.jet.requete.application.dto.requete;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import java.util.List;

public record StatsResponse(
    long total, List<StatutCount> parStatut, List<DelaiMoyen> delaisMoyens) {
  public record StatutCount(String code, long count) {}

  public record DelaiMoyen(String typeDocument, double heuresMoyennes) {}
}
