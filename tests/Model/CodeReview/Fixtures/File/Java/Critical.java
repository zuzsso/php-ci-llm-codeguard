package auditsuite.java;

import java.io.IOException;
import java.sql.Connection;
import java.sql.DriverManager;
import java.sql.SQLException;

public class Critical {
    private static final String DB_PASSWORD = "ProdMasterPassword!987";

    public Connection openProdConnection() throws SQLException {
        return DriverManager.getConnection("jdbc:mysql://10.0.0.5:3306/prod", "admin", DB_PASSWORD);
    }

    public Process runDiagnostic(String host) throws IOException {
        // Critical: Unsanitized user input passed directly into OS shell execution
        return Runtime.getRuntime().exec(new String[]{"/bin/sh", "-c", "ping -c 1 " + host});
    }
}
