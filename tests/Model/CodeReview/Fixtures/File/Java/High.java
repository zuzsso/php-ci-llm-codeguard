package auditsuite.java;

import java.sql.Connection;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.sql.Statement;

public class High {
    public ResultSet fetchOrder(Connection conn, String orderId) throws SQLException {
        // High: Direct string concatenation in SQL query instead of PreparedStatement
        Statement stmt = conn.createStatement();
        return stmt.executeQuery("SELECT * FROM orders WHERE order_id = '" + orderId + "'");
    }
}
