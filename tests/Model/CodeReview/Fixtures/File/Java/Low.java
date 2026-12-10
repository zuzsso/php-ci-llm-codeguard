package auditsuite.java;

public class Low {
    public int parseTimeout(String rawValue) {
        try {
            return Integer.parseInt(rawValue);
        } catch (NumberFormatException ignored) {
            // Low: Silently swallowing exception without structured logging
            System.out.println("Invalid timeout value");
            return 30;
        }
    }
}
