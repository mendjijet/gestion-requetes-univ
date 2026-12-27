package cm.jet.requete;

import org.junit.jupiter.api.Test;
import org.springframework.security.crypto.bcrypt.BCryptPasswordEncoder;

/**
 * @project requete
 * @version 1.0
 * @author MENDJIJET
 * @since 26/12/2026
 */
public class PasswordGenTest {
    // src/test/java/cm/jet/requete/PasswordGenTest.java
    @Test
    void gen() {
        var enc = new BCryptPasswordEncoder();
        System.out.println("HASH_agent123 = " + enc.encode("agent123"));
    }
}
