package cm.jet.requete.application.dto.etudiant;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
import java.util.List;

public record ImportReport(
    int totalLignes, int successCount, int skippedCount, List<RowError> errors) {}
