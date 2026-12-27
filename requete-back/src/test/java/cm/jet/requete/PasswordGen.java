package cm.jet.requete;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 26/12/2026
 */

import org.springframework.security.crypto.bcrypt.BCryptPasswordEncoder;

public class PasswordGen {

    public static void main(String[] args) {
        var encoder = new BCryptPasswordEncoder();

        String password = "agent123";   // ⚠️ change si tu veux
        String hash = encoder.encode(password);

        System.out.println("=========================================");
        System.out.println("Mot de passe : " + password);
        System.out.println("Hash BCrypt  : " + hash);
        System.out.println("=========================================");
    }
}