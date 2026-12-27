package cm.jet.requete.infrastructure.exception;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 24/12/2026
 */
public class BusinessException extends RuntimeException {
  public BusinessException(String message) {
    super(message);
  }
}
